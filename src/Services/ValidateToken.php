<?php

namespace Src\Services;

use Illuminate\Http\JsonResponse;
use Laravel\Sanctum\PersonalAccessToken;

final Class ValidateToken {

    public static function validate($request) : JsonResponse{
        $token = $request->header('Authorization');

        if (!$token || !str_starts_with($token, 'Bearer ')) {
            return response()->json(['error' => 'No valid token provided'], 401);
        }

        $plainToken = str_replace('Bearer ', '', $token);
        [$tokenId, $tokenValue] = explode('|', $plainToken);

        $accessToken = PersonalAccessToken::query()->find($tokenId);

        if (!$accessToken) {
            return response()->json(['error' => 'Token not found'], 404);
        }

        if (!hash_equals($accessToken->token, hash('sha256', $tokenValue))) {
            return response()->json(['error' => 'Token mismatch'], 403);
        }

        return response()->json([
            'valid'         => true,
            'token_id'      => $accessToken->id,
            'name'          => $accessToken->name,
            'abilities'     => $accessToken->abilities,
            'created_at'    => $accessToken->created_at,
        ]);
    }

}
