<?php

namespace Src\User\Contracts;

use Illuminate\Http\Response;
use Src\User\Dtos\UserCreateDto;

interface UserContract
{
    public function create(UserCreateDto $createDto): array|Response;

    public function createMetas(array $metas, $user = null): bool;

    public function userExist(string $username): array;

}
