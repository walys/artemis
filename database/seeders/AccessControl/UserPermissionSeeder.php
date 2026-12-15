<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class UserPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'user_registration' => [
                [
                    'code' => 'user_registration_create',
                    'name' => 'Cadastrar usuários',
                ],
            ],

            'user_management' => [
                [
                    'code' => 'user_management_view',
                    'name' => 'Visualizar usuários',
                ],
                [
                    'code' => 'user_management_list',
                    'name' => 'Listar usuários',
                ],
                [
                    'code' => 'user_management_update',
                    'name' => 'Editar usuários',
                ],
                [
                    'code' => 'user_management_delete',
                    'name' => 'Excluir usuários',
                ],
            ],

            'user_profile' => [
                [
                    'code' => 'user_profile_view',
                    'name' => 'Visualizar perfil',
                ],
                [
                    'code' => 'user_profile_update',
                    'name' => 'Editar perfil',
                ],
            ],

            'user_status' => [
                [
                    'code' => 'user_status_view',
                    'name' => 'Visualizar situação',
                ],
                [
                    'code' => 'user_status_activate',
                    'name' => 'Ativar usuários',
                ],
                [
                    'code' => 'user_status_deactivate',
                    'name' => 'Desativar usuários',
                ],
            ],

            'user_invitations' => [
                [
                    'code' => 'user_invitations_view',
                    'name' => 'Visualizar convites',
                ],
                [
                    'code' => 'user_invitations_create',
                    'name' => 'Enviar convites',
                ],
                [
                    'code' => 'user_invitations_cancel',
                    'name' => 'Cancelar convites',
                ],
                [
                    'code' => 'user_invitations_resend',
                    'name' => 'Reenviar convites',
                ],
            ],

            'user_password_management' => [
                [
                    'code' => 'user_password_management_reset',
                    'name' => 'Redefinir senha de usuários',
                ],
                [
                    'code' => 'user_password_management_force_reset',
                    'name' => 'Exigir redefinição de senha',
                ],
            ],

            'user_activity_history' => [
                [
                    'code' => 'user_activity_history_view',
                    'name' => 'Consultar histórico de atividades',
                ],
            ],

            'user_branch_assignment' => [
                [
                    'code' => 'user_branch_assignment_view',
                    'name' => 'Visualizar filiais vinculadas',
                ],
                [
                    'code' => 'user_branch_assignment_assign',
                    'name' => 'Vincular usuários a filiais',
                ],
                [
                    'code' => 'user_branch_assignment_remove',
                    'name' => 'Remover usuários de filiais',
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
