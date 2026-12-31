<?php

namespace App\Services\Address;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class CepService
{
    /**
     * Consulta o CEP no ViaCEP e retorna os dados normalizados.
     * Lança ValidationException se o CEP for inválido ou não encontrado.
     */
    public function lookup(string $cep): array
    {
        $cep = preg_replace('/\D/', '', $cep);

        if (strlen($cep) !== 8) {
            throw ValidationException::withMessages([
                'cep' => [__('CEP inválido. Informe 8 dígitos.')],
            ]);
        }

        $response = Http::timeout(10)
            ->get("https://viacep.com.br/ws/{$cep}/json/");

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'cep' => [__('Não foi possível consultar o CEP. Tente novamente.')],
            ]);
        }

        $data = $response->json();

        if (($data['erro'] ?? false) === true) {
            throw ValidationException::withMessages([
                'cep' => [__('CEP não encontrado.')],
            ]);
        }

        return [
            'cep' => $data['cep'] ?? $cep,
            'street' => $data['logradouro'] ?? null,
            'district' => $data['bairro'] ?? null,
            'city' => $data['localidade'] ?? null,
            'state' => $data['uf'] ?? null,
            'complement' => $data['complemento'] ?? null,
        ];
    }
}