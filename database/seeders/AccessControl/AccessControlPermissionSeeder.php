<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class AccessControlPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'role_registration' => [
                [
                    'code' => 'role_registration_create',
                    'name' => 'Cadastrar papéis',
                ],
            ],

            'role_management' => [
                [
                    'code' => 'role_management_view',
                    'name' => 'Visualizar papéis',
                ],
                [
                    'code' => 'role_management_list',
                    'name' => 'Listar papéis',
                ],
                [
                    'code' => 'role_management_update',
                    'name' => 'Editar papéis',
                ],
                [
                    'code' => 'role_management_delete',
                    'name' => 'Excluir papéis',
                ],
            ],

            'role_permissions' => [
                [
                    'code' => 'role_permissions_view',
                    'name' => 'Visualizar permissões dos papéis',
                ],
                [
                    'code' => 'role_permissions_assign',
                    'name' => 'Associar permissões aos papéis',
                ],
                [
                    'code' => 'role_permissions_remove',
                    'name' => 'Remover permissões dos papéis',
                ],
            ],

            'user_roles' => [
                [
                    'code' => 'user_roles_view',
                    'name' => 'Visualizar papéis dos usuários',
                ],
                [
                    'code' => 'user_roles_assign',
                    'name' => 'Atribuir papéis aos usuários',
                ],
                [
                    'code' => 'user_roles_remove',
                    'name' => 'Remover papéis dos usuários',
                ],
            ],

            'user_permissions' => [
                [
                    'code' => 'user_permissions_view',
                    'name' => 'Visualizar permissões individuais',
                ],
                [
                    'code' => 'user_permissions_allow',
                    'name' => 'Conceder permissões individuais',
                ],
                [
                    'code' => 'user_permissions_deny',
                    'name' => 'Negar permissões individuais',
                ],
                [
                    'code' => 'user_permissions_remove',
                    'name' => 'Remover configurações individuais',
                ],
            ],

            'permission_management' => [
                [
                    'code' => 'permission_management_view',
                    'name' => 'Visualizar catálogo de permissões',
                ],
                [
                    'code' => 'permission_management_list',
                    'name' => 'Listar permissões disponíveis',
                ],
            ],

            'branch_access_control' => [
                [
                    'code' => 'branch_access_control_view',
                    'name' => 'Visualizar restrições de acesso por filial',
                ],
                [
                    'code' => 'branch_access_control_manage',
                    'name' => 'Gerenciar acesso dos usuários às filiais',
                ],
            ],

            'access_audit' => [
                [
                    'code' => 'access_audit_view',
                    'name' => 'Consultar auditoria de acesso',
                ],
                [
                    'code' => 'access_audit_list',
                    'name' => 'Listar registros de auditoria',
                ],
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
