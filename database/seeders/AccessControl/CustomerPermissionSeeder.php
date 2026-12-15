<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class CustomerPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'customer_registration' => [
                ['code' => 'customer_registration_create', 'name' => 'Cadastrar clientes'],
            ],

            'customer_management' => [
                ['code' => 'customer_management_view', 'name' => 'Visualizar clientes'],
                ['code' => 'customer_management_list', 'name' => 'Listar clientes'],
                ['code' => 'customer_management_update', 'name' => 'Editar clientes'],
                ['code' => 'customer_management_delete', 'name' => 'Excluir clientes'],
            ],

            'customer_contacts' => [
                ['code' => 'customer_contacts_view', 'name' => 'Visualizar contatos'],
                ['code' => 'customer_contacts_create', 'name' => 'Cadastrar contatos'],
                ['code' => 'customer_contacts_update', 'name' => 'Editar contatos'],
                ['code' => 'customer_contacts_delete', 'name' => 'Excluir contatos'],
            ],

            'customer_addresses' => [
                ['code' => 'customer_addresses_view', 'name' => 'Visualizar endereços'],
                ['code' => 'customer_addresses_create', 'name' => 'Cadastrar endereços'],
                ['code' => 'customer_addresses_update', 'name' => 'Editar endereços'],
                ['code' => 'customer_addresses_delete', 'name' => 'Excluir endereços'],
            ],

            'customer_history' => [
                ['code' => 'customer_history_view', 'name' => 'Consultar histórico'],
                ['code' => 'customer_history_create', 'name' => 'Registrar atendimento'],
            ],

            'customer_documents' => [
                ['code' => 'customer_documents_view', 'name' => 'Visualizar documentos'],
                ['code' => 'customer_documents_upload', 'name' => 'Enviar documentos'],
                ['code' => 'customer_documents_download', 'name' => 'Baixar documentos'],
                ['code' => 'customer_documents_delete', 'name' => 'Excluir documentos'],
            ],
        ];

        foreach ($permissions as $featureCode => $items) {
            $feature = Feature::where('code', $featureCode)->firstOrFail();

            foreach ($items as $index => $permission) {
                Permission::updateOrCreate(
                    ['code' => $permission['code']],
                    [
                        'feature_id' => $feature->id,
                        'name' => $permission['name'],
                        'description' => null,
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
