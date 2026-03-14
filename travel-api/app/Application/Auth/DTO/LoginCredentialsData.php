<?php

namespace App\Application\Auth\DTO;

readonly class LoginCredentialsData
{
    public function __construct(
        public string $email,
        public string $password,
    ) {
    }

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            email: (string) $validated['email'],
            password: (string) $validated['password'],
        );
    }

    /**
     * @return array<string, string>
     */
    public function toCredentials(): array
    {
        return [
            'email' => $this->email,
            'password' => $this->password,
        ];
    }
}
