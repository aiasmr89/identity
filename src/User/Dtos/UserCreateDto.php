<?php

namespace Src\User\Dtos;

final readonly class UserCreateDto
{

    public function __construct(
        public string $username,
        public string $display_name,
        public string $email,
        public string $service,
    )
    {
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getDisplayName(): string
    {
        return $this->display_name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function toArray(): array
    {
        return [
            'username' => $this->username,
            'display_name' => $this->display_name,
            'email' => $this->email,
            'service' => $this->service,
        ];
    }

    public function deserialize(array $data): self
    {
        return new self(
            $data['username'],
            $data['display_name'],
            $data['email'],
            $data['service'],
        );
    }

}
