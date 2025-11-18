<?php

namespace App\Http\Controllers\api\v1\Verification;

use App\Http\Controllers\Controller;
use App\Services\CleanInputService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Src\Verification\Contracts\VerificationContract;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class VerificationController extends Controller
{

    public function __construct(
        public VerificationContract $verificationContract,
        protected CleanInputService $cleaner,
    )
    {
    }

    public function create(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'phone' => ['required', 'regex:/^(?:09|9)[0-9]{9}$/', 'digits:11']
        ]);

        if ($validated->fails()) {
            return response()->json([
                'errors' => $validated->errors(),
            ], ResponseAlias::HTTP_PRECONDITION_FAILED);
        }

        $validated = $this->cleaner->clean($validated->validated());

        $phone = $validated['phone'];

        $verification = $this->verificationContract->create($phone);

        if ($verification['status'] === 'error') {
            return response()->json($verification, ResponseAlias::HTTP_PRECONDITION_FAILED);
        }

        return response()->json([
            'verification' => $verification,
        ], ResponseAlias::HTTP_CREATED);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'phone' => ['required', 'digits:11'],
            'code' => ['required', 'integer', 'digits:6'],
            'service' => ['required', 'string', 'exists:services,name', 'min:3', 'max:10']
        ]);

        if ($validated->fails()) {
            return response()->json([
                'errors' => $validated->errors(),
            ], ResponseAlias::HTTP_PRECONDITION_FAILED);
        }
        $validated = $this->cleaner->clean($validated->validated());

        $phone = $validated['phone'];
        $code = $validated['code'];
        $service = $validated['service'];

        $result = $this->verificationContract->verify($code, $phone, $service);

        if ($result['status'] !== 'success') {
            return response()->json($result, ResponseAlias::HTTP_PRECONDITION_FAILED);
        }


        return response()->json($result, ResponseAlias::HTTP_OK);
    }
}
