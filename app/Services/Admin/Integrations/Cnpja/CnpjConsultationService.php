<?php

namespace App\Services\Admin\Integrations\Cnpja;

use Illuminate\Http\Client\Factory;

class CnpjConsultationService
{
    public function __construct(
        private Factory $httpClient
    ) {}

    public function consult(string $cnpj): ?array
    {
        $cnpj = preg_replace('/[^A-Z0-9]/', '', strtoupper($cnpj));

        try {
            $response = $this->httpClient
                ->timeout(10)
                ->connectTimeout(5)
                ->acceptJson()
                ->get("https://open.cnpja.com/office/{$cnpj}");

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();

            if (
                !is_array($data) ||
                !is_array($data['company'] ?? null) ||
                empty($data['company']['name'])
            ) {
                return null;
            }

            return $data;
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
