<?php

namespace Src\Verification\Contracts;

interface VerificationContract
{

    public function create(string $phone): array;

    public function verify(string $code, string $phone, string $service): array;
}
