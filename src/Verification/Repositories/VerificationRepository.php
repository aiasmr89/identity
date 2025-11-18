<?php

namespace Src\Verification\Repositories;

use App\Models\Service;
use App\Models\User;
use App\Models\Verification;
use App\Services\SmsService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Src\Verification\Contracts\VerificationContract;

class VerificationRepository implements VerificationContract
{
    public function __construct(protected SmsService $sms)
    {
    }

    public function create(string $phone): array
    {
        $maxRetry = config('verification.max_otp_retry_count', 3);
        $blockSeconds = config('verification.block_seconds', 120);
        $codeExpireSeconds = config('verification.code_expire_seconds', 180);

        $verification = Verification::query()->where('phone', $phone)->first();

        if ($verification) {
            if ($verification->otp_retry_count >= $maxRetry) {
                if (now()->lessThan($verification->expire_at)) {
                    return [
                        'message' => 'شما بیش از حد مجاز درخواست کد کرده‌اید. لطفاً بعد از مدتی دوباره تلاش کنید.',
                        'status' => 'error',
                    ];
                }
                $verification->delete();
                $verification = null;
            } else if ($verification->expire_at > now()) {
                return [
                    'phone' => $verification['phone'],
                    'sms_ttl' => round(abs($verification->expire_at->diffInSeconds(now()))),
                    'status' => 'exist',
                ];
            }
        }

        $verifyCode = helper()->generateVerifyCode();
        $hashedCode = Hash::make($verifyCode);
        logger()->info("OTP Code: " . $verifyCode . " | " . $hashedCode);

        $smsResult = $this->sms->send($phone, $verifyCode);

        if (!$smsResult || (isset($smsResult['return']['status']) && (int)$smsResult['return']['status'] !== 200)) {
            return [
                'status' => 'error',
                'message' => 'به دلیل خطای فنی پیامک ارسال نشد!'
            ];
        }

        if ($verification) {
            $verification['code'] = $hashedCode;
            ++$verification->otp_retry_count;
            $verification->expire_at = now()->addSeconds($codeExpireSeconds);

            if ($verification->otp_retry_count >= $maxRetry) {
                $verification->expire_at = now()->addSeconds($blockSeconds);
            }

            $verification->update();

            return [
                'phone' => $verification['phone'],
                'status' => 'UpdatedVerify',
                'code' => $verifyCode,
                'sms_ttl' => round(abs($verification->expire_at->diffInSeconds(now())))
            ];
        }

        $verification = Verification::query()->create([
            'phone' => $phone,
            'code' => $hashedCode,
            'status' => false,
            'user_agent' => $this->getAgentHeader(),
            'otp_attempts' => 0,
            'otp_retry_count' => 1,
            'expire_at' => now()->addSeconds($codeExpireSeconds),
        ]);

        return [
            'message' => 'کد تایید ارسال گردید.',
            'phone' => $verification['phone'],
            'status' => 'Created',
            'code' => $verifyCode,
            'sms_ttl' => $codeExpireSeconds
        ];
    }

    private function getAgentHeader(): array|string|null
    {
        return request()->headers->get('User-Agent');
    }

    public function verify(string $code, string $phone, $service): array
    {
        $verification = Verification::query()->where('phone', $phone)->first();

        if (!$verification) {
            return [
                'message' => "درخواستی برای این شماره ثبت نشده است.",
                'status' => 'notFound',
            ];
        }

        if (now()->greaterThan($verification->expire_at)) {
            $verification->delete();
            return [
                'message' => "کد منقضی شده است. لطفاً دوباره درخواست ارسال کد کنید.",
                'status' => 'expired'
            ];
        }

        if ($verification->otp_attempts >= config('verification.max_otp_attempts', 3)) {
            return [
                'message' => "تعداد تلاش‌های ناموفق شما به حد مجاز رسیده است.",
                'status' => 'maxAttempts'
            ];
        }

        if (!Hash::check($code, $verification['code'])) {
            $verification->increment('otp_attempts');

            return [
                'message' => "کد وارد شده نادرست است.",
                "status" => 'wrong',
            ];
        }

        $verification->delete();

        $user = User::query()->firstOrCreate(['username' => $phone], [
            'username' => $phone,
            'status' => 'newRegister'
        ]);

        try {
            $serviceModel = Service::where('name', $service)->firstOrFail();
        } catch (ModelNotFoundException $e) {
            return [
                'status' => 'error',
                'message' => 'سرویس مورد نظر پیدا نشد'
            ];
        }

        $serviceUserId = DB::table('service_user')->insertGetId([
            'user_id' => $user->id,
            'service_id' => $serviceModel->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $user->createToken('auth_token');

        $token->accessToken->forceFill([
            'service_user_id' => $serviceUserId,
            'agent' => $this->getAgentHeader(),
        ])->save();

        return [
            'message' => 'ورود با موفقیت انجام شد.',
            'token' => $token->plainTextToken,
            'status' => 'success'
        ];
    }
}
