<?php

namespace App\Services\Admin\Registration;

class MockRegistrationDataService
{
    /**
     * Retorna os dados provisórios do responsável.
     */
    public function user(): array
    {
        return [
            'name' => 'Responsável pelo laboratório',
        ];
    }

    /**
     * Retorna os dados provisórios da empresa.
     */
    public function company(): array
    {
        return [
            'name' => 'Laboratório em cadastro',
            'website' => null,
            'description' => null,
            'street' => null,
            'number' => null,
            'district' => null,
            'city' => null,
            'state' => null,
            'details' => null,
            'cep' => null,
            'phone' => null,
        ];
    }

    /**
     * Retorna os dados provisórios da filial principal.
     */
    public function filial(): array
    {
        return [
            'name' => 'Unidade principal',
            'website' => null,
            'description' => null,
            'street' => null,
            'number' => null,
            'district' => null,
            'city' => null,
            'state' => null,
            'details' => null,
            'cep' => null,
            'phone' => null,
        ];
    }
}
