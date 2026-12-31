<?php

namespace App\Services\Admin\Registration;

use App\Models\Users\User;
use App\Models\Companies\Company;
use Illuminate\Validation\ValidationException;

class DocumentValidationService
{
    /**
     * Normaliza e valida o documento informado.
     */
    public function validateAndNormalize(
        string $documentType,
        string $document
    ): string {
        $document = $documentType === 'cpf'
            ? preg_replace('/\D/', '', $document)
            : preg_replace('/[^A-Z0-9]/', '', strtoupper($document));

        if ($documentType === 'cpf') {
            if (!$this->isValidCpf($document)) {
                throw ValidationException::withMessages([
                    'document' => ['O CPF informado é inválido.'],
                ]);
            }

            if (User::where('cpf', $document)->exists()) {
                throw ValidationException::withMessages([
                    'document' => ['Este CPF já possui um cadastro.'],
                ]);
            }
        } else {
            if (!$this->isValidCnpj($document)) {
                throw ValidationException::withMessages([
                    'document' => ['O CNPJ informado é inválido.'],
                ]);
            }

            if (Company::where('cnpj', $document)->exists()) {
                throw ValidationException::withMessages([
                    'document' => ['Este CNPJ já possui um cadastro.'],
                ]);
            }
        }

        return $document;
    }

    public function isValidCpf(string $cpf): bool
    {
        if (
            strlen($cpf) !== 11 ||
            preg_match('/^(\d)\1{10}$/', $cpf)
        ) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;

            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }

            $digit = ((10 * $sum) % 11) % 10;

            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public function isValidCnpj(string $cnpj): bool
    {
        if (
            !preg_match('/^[A-Z0-9]{12}\d{2}$/', $cnpj) ||
            preg_match('/^([A-Z0-9])\1{13}$/', $cnpj)
        ) {
            return false;
        }

        $characters = str_split(substr($cnpj, 0, 12));

        $values = array_map(
            fn ($character) => ord($character) - 48,
            $characters
        );

        $weights = [
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        ];

        for ($t = 0; $t < 2; $t++) {
            $numbers = $values;

            if ($t === 1) {
                $numbers[] = (int) $cnpj[12];
            }

            $sum = 0;

            foreach ($weights[$t] as $index => $weight) {
                $sum += $numbers[$index] * $weight;
            }

            $remainder = $sum % 11;

            $digit = $remainder < 2
                ? 0
                : 11 - $remainder;

            if ((int) $cnpj[12 + $t] !== $digit) {
                return false;
            }
        }

        return true;
    }
}
