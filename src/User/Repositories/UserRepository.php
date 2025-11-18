<?php

namespace Src\User\Repositories;

use App\Models\User;
use App\Models\UserMeta;
use Illuminate\Http\Response;
use Src\User\Contracts\UserContract;
use Src\User\Dtos\UserAddressDto;
use Src\User\Dtos\UserCreateDto;

class UserRepository implements UserContract
{
    public function userExist(string $username): array
    {
        $user = User::query()->where('username', $username)
            ->first();
        if (!$user) {
            return [];
        }
        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token
        ];

    }

    public function createMetas(array $metas, $user = null): bool
    {
        $user_id = $user ? $user->id : auth()->id();

        if (isset($metas['meta_key'], $metas['meta_value'])) {
            $metaValue = $metas['meta_value'];
            if (is_array($metaValue)) {
                $metaValue = json_encode($metaValue);
            }
            UserMeta::updateOrCreate(
                [
                    'user_id' => $user_id,
                    'meta_key' => $metas['meta_key'],
                ],
                [
                    'meta_value' => $metaValue,
                ]
            );
            return true;
        }

        foreach ($metas as $key => $item) {
            $metaValue = $item;
            if (is_array($metaValue)) {
                $metaValue = json_encode($metaValue);
            }
            UserMeta::updateOrCreate(
                [
                    'user_id' => $user_id,
                    'meta_key' => $key,
                ],
                [
                    'meta_value' => $metaValue,
                ]
            );
        }

        return true;
    }

    public function create(UserCreateDto $createDto): array|Response
    {

        $data = $createDto->toArray();

        $service = $data['service'];
        unset($data['service']);

        $user = User::query()->where('username', $data['username'])->first();

        if ($user) {
            $user->fill($data);
            $user->save();
            $user->services()->attach($service);
        }

        return [
            'user' => $user
        ];
    }
}
