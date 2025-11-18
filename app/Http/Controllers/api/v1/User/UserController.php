<?php

namespace App\Http\Controllers\api\v1\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\GetUserDetailsResource;
use App\Models\User;
use App\Services\CleanInputService;
use App\Services\SmsService;
use App\Services\ZohalService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Src\User\Contracts\UserContract;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class UserController extends Controller
{
    public function __construct(
        public UserContract         $userRepository,
        protected CleanInputService $cleaner,
        protected SmsService        $sms
    )
    {
    }

    public function createMeta(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'meta_key' => ['string', 'nullable', 'max:255'],
            'meta_value' => ['string', 'nullable'],
            'metas' => ['array', 'nullable'],
            'user_id' => ['integer', 'nullable', 'exists:users,id'],
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validated->errors(),
            ], ResponseAlias::HTTP_PRECONDITION_FAILED);
        }

        $requestData = $this->cleaner->clean($validated->validate());

        if (isset($requestData['meta_key'])) {
            $metas = [
                'meta_key' => $requestData['meta_key'],
                'meta_value' => $requestData['meta_value']
            ];
        } else {
            $metas = $requestData['metas'];
        }

        if (empty($metas)) {
            return response()->json([
                'status' => 'error',
                'message' => 'متا نمیتواند خالی باشد!'
            ], ResponseAlias::HTTP_PRECONDITION_FAILED);
        }

        $status = $this->userRepository->createMetas($metas, auth()->user());

        if (!$status) {
            return response()->json(['status' => 'error', 'message' => 'خطایی در ذخیره سازی متا وجود دارد!'], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'ذخیره سازی متاها با موفقیت انجام شد.',
        ], ResponseAlias::HTTP_CREATED);
    }

    public function show(int $id)
    {
        $userID = $this->cleaner->clean($id);

        $user = User::where('id', $userID)->with('metas')->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'کاربر یافت نشد',
            ], 404);
        }

        $result = new GetUserDetailsResource($user);

        return response()->json($result);

    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validate = Validator::make($request->all(), [
            'identity.first_name' => 'sometimes|string',
            'identity.last_name' => 'sometimes|string',
            'identity.birthdate' => 'sometimes|string',
            'identity.gender' => 'sometimes|nullable|string',
            'identity.role_code' => 'sometimes|nullable|string',
            'identity.email' => 'sometimes|nullable|email',
        ]);

        if ($validate->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validate->errors(),
            ], ResponseAlias::HTTP_PRECONDITION_FAILED);
        }

        $validated = $this->cleaner->clean($validate->validated());

        $user = User::find($id);

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'شناسه کاربری معتبر نمی باشد.'], ResponseAlias::HTTP_BAD_REQUEST);
        }

        try {
            DB::beginTransaction();

            if (isset($validated['identity'])) {
                $identityData = $validated['identity'];

                if (isset($identityData['email'])) {
                    $user->update(['email' => $identityData['email']]);
                }

                if ($user->username !== $identityData['username']) {
                    $checkPhoneNational = $this->zohal->checkPhoneWithNationalCode($identityData['username'], $user->national_id);

                    if ($checkPhoneNational['status'] !== 'success') {
                        return response()->json($checkPhoneNational, ResponseAlias::HTTP_UNPROCESSABLE_ENTITY);
                    }

                    $user->update(['username' => $identityData['username']]);
                }

                $metaFields = [
                    'first_name',
                    'last_name',
                    'birthdate',
                    'gender',
                    'role_code'
                ];

                foreach ($metaFields as $field) {
                    if (isset($identityData[$field])) {
                        $user->metas()->updateOrCreate(
                            ['meta_key' => $field],
                            ['meta_value' => $identityData[$field]]
                        );
                    }
                }

                if (!empty($identityData['first_name']) || !empty($identityData['last_name'])) {
                    $firstName = $identityData['first_name'] ?? $user->metas->where('meta_key', 'first_name')->first()->meta_value ?? '';
                    $lastName = $identityData['last_name'] ?? $user->metas->where('meta_key', 'last_name')->first()->meta_value ?? '';
                    $user->update(['display_name' => trim($firstName . ' ' . $lastName)]);
                }
            }

            if (isset($validated['user_type'])) {
                $user->update(['user_type' => $validated['user_type']]);
            }

            if (isset($validated['company'])) {
                $companyData = $validated['company'];

                $metaFields = [
                    'company_name',
                    'national_id',
                    'role_code',
                    'registration_number',
                    'registration_phone',
                    'registration_date',
                    'fullAddress',
                    'province',
                    'city',
                    'postal_code'
                ];

                foreach ($metaFields as $field) {
                    if (isset($companyData[$field])) {

                        $user->metas()->updateOrCreate(
                            ['meta_key' => $field],
                            ['meta_value' => $companyData[$field]]
                        );
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'اطلاعات با موفقیت به‌روزرسانی شد',
            ], ResponseAlias::HTTP_OK);

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'خطا در به‌روزرسانی اطلاعات',
                'error' => $e->getMessage()
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }

    }

    public function get(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:50',
            'per_page' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), ResponseAlias::HTTP_BAD_REQUEST);
        }

        $validated = $this->cleaner->clean($validator->validated());

        $perPage = $validated['per_page'] ?? 10;
        $page = $validated['page'] ?? 1;
        $search = $validated['search'] ?? null;

        $users = User::query()
            ->select('id', 'username', 'display_name', 'created_at')
            ->with([
                'metas' => function ($q) {
                    $q->select('meta_key', 'meta_value')->where('meta_key', 'company_name');
                }
            ])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('username', 'like', "%$search%")
                        ->orWhere('email', 'like', "%$search%")
                        ->orWhere('display_name', 'like', "%$search%");
                });
            })
            ->paginate($perPage, ['*'], 'page', $page);

        /*
        $userIds = $users->pluck('id')->toArray();

        $response = Http::get(config('app.appsApi.b2b') . '/orders/count/bulk', [
            'user_ids' => $userIds,
        ]);

        $orderCounts = $response->successful() ? $response->json() : [];

        $users->getCollection()->transform(function ($user) use ($orderCounts) {
            $user->orders_count = $orderCounts[$user->id] ?? 0;
            return $user;
        });
*/

        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

}
