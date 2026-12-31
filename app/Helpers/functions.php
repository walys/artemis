<?php

use Illuminate\Validation\ValidationException;

if (! function_exists('only_digits')) {
    /**
     * Remove tudo que não for dígito.
     */
    function only_digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }
}

if (! function_exists('is_valid_cnpj')) {
    /**
     * Valida o CNPJ pelo algoritmo dos dígitos verificadores.
     * Espera a string já normalizada (só dígitos, 14 caracteres).
     */
    function is_valid_cnpj(string $cnpj): bool
    {
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $cnpj[$i] * $weights1[$i];
        }
        $firstCheck = $sum % 11 < 2 ? 0 : 11 - ($sum % 11);

        if ((int) $cnpj[12] !== $firstCheck) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += (int) $cnpj[$i] * $weights2[$i];
        }
        $secondCheck = $sum % 11 < 2 ? 0 : 11 - ($sum % 11);

        return (int) $cnpj[13] === $secondCheck;
    }
}

if (! function_exists('normalize_cnpj_or_fail')) {
    /**
     * Normaliza e valida o CNPJ; lança ValidationException com a chave 'cnpj' se inválido.
     */
    function normalize_cnpj_or_fail(?string $cnpj): string
    {
        $normalized = only_digits($cnpj);

        if (strlen($normalized) !== 14) {
            throw ValidationException::withMessages([
                'cnpj' => [__('CNPJ inválido. Informe 14 dígitos.')],
            ]);
        }

        if (! is_valid_cnpj($normalized)) {
            throw ValidationException::withMessages([
                'cnpj' => [__('CNPJ inválido.')],
            ]);
        }

        return $normalized;
    }
}

if (! function_exists('is_valid_cpf')) {
    /**
     * Valida o CPF pelo algoritmo dos dígitos verificadores.
     * Espera a string já normalizada (só dígitos, 11 caracteres).
     */
    function is_valid_cpf(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $cpf[$i] * (10 - $i);
        }
        $firstCheck = ($sum * 10) % 11;
        $firstCheck = $firstCheck === 10 ? 0 : $firstCheck;

        if ((int) $cpf[9] !== $firstCheck) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (int) $cpf[$i] * (11 - $i);
        }
        $secondCheck = ($sum * 10) % 11;
        $secondCheck = $secondCheck === 10 ? 0 : $secondCheck;

        return (int) $cpf[10] === $secondCheck;
    }
}

if (! function_exists('normalize_cpf_or_fail')) {
    /**
     * Normaliza e valida o CPF; lança ValidationException com a chave 'cpf' se inválido.
     */
    function normalize_cpf_or_fail(?string $cpf): string
    {
        $normalized = only_digits($cpf);

        if (strlen($normalized) !== 11) {
            throw ValidationException::withMessages([
                'cpf' => [__('CPF inválido. Informe 11 dígitos.')],
            ]);
        }

        if (! is_valid_cpf($normalized)) {
            throw ValidationException::withMessages([
                'cpf' => [__('CPF inválido.')],
            ]);
        }

        return $normalized;
    }
}