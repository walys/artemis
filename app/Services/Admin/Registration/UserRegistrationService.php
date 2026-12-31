<?php

namespace App\Services\Admin\Registration;

use App\Models\Users\User;

class UserRegistrationService
{
    public function __construct(
        private MockRegistrationDataService $mockData
    ) {}

    public function create(
        array $validated,
        string $document,
        string $documentType
    ): User {
        $data = $this->mockData->user();

        return User::create([
            'name' => $data['name'],
            'cpf' => $documentType === 'cpf' ? $document : null,
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
    }
}
