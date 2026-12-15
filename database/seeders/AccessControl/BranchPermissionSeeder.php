<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class BranchPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'branch_registration' => [
                ['code' => 'branch_registration_create', 'name' => 'Cadastrar filiais'],
            ],

            'branch_management' => [
                ['code' => 'branch_management_view', 'name' => 'Visualizar filiais'],
                ['code' => 'branch_management_list', 'name' => 'Listar filiais'],
                ['code' => 'branch_management_update', 'name' => 'Editar filiais'],
                ['code' => 'branch_management_delete', 'name' => 'Excluir filiais'],
            ],

            'branch_profile' => [
                ['code' => 'branch_profile_view', 'name' => 'Visualizar dados cadastrais'],
                ['code' => 'branch_profile_update', 'name' => 'Editar dados cadastrais'],
            ],

            'branch_contacts' => [
                ['code' => 'branch_contacts_view', 'name' => 'Visualizar contatos'],
                ['code' => 'branch_contacts_create', 'name' => 'Cadastrar contatos'],
                ['code' => 'branch_contacts_update', 'name' => 'Editar contatos'],
                ['code' => 'branch_contacts_delete', 'name' => 'Excluir contatos'],
            ],

            'branch_addresses' => [
                ['code' => 'branch_addresses_view', 'name' => 'Visualizar endereços'],
                ['code' => 'branch_addresses_create', 'name' => 'Cadastrar endereços'],
                ['code' => 'branch_addresses_update', 'name' => 'Editar endereços'],
                ['code' => 'branch_addresses_delete', 'name' => 'Excluir endereços'],
            ],

            'branch_users' => [
                ['code' => 'branch_users_view', 'name' => 'Visualizar colaboradores da filial'],
                ['code' => 'branch_users_assign', 'name' => 'Vincular colaboradores à filial'],
                ['code' => 'branch_users_remove', 'name' => 'Remover colaboradores da filial'],
            ],

            'branch_exam_management' => [
                ['code' => 'branch_exam_management_view', 'name' => 'Visualizar exames da filial'],
                ['code' => 'branch_exam_management_manage', 'name' => 'Gerenciar exames da filial'],
            ],

            'branch_reports' => [
                ['code' => 'branch_reports_view', 'name' => 'Visualizar relatórios da filial'],
                ['code' => 'branch_reports_export', 'name' => 'Exportar relatórios da filial'],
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
