<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class SettingsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'company_settings' => [
                [
                    'code' => 'company_settings_view',
                    'name' => 'Visualizar configurações da empresa',
                ],
                [
                    'code' => 'company_settings_update',
                    'name' => 'Editar configurações da empresa',
                ],
            ],

            'system_preferences' => [
                [
                    'code' => 'system_preferences_view',
                    'name' => 'Visualizar preferências do sistema',
                ],
                [
                    'code' => 'system_preferences_update',
                    'name' => 'Alterar preferências do sistema',
                ],
            ],

            'language_settings' => [
                [
                    'code' => 'language_settings_view',
                    'name' => 'Visualizar configurações de idioma',
                ],
                [
                    'code' => 'language_settings_update',
                    'name' => 'Alterar idioma',
                ],
            ],

            'notification_settings' => [
                [
                    'code' => 'notification_settings_view',
                    'name' => 'Visualizar configurações de notificações',
                ],
                [
                    'code' => 'notification_settings_update',
                    'name' => 'Alterar configurações de notificações',
                ],
            ],

            'email_settings' => [
                [
                    'code' => 'email_settings_view',
                    'name' => 'Visualizar configurações de e-mail',
                ],
                [
                    'code' => 'email_settings_update',
                    'name' => 'Alterar configurações de e-mail',
                ],
            ],

            'security_settings' => [
                [
                    'code' => 'security_settings_view',
                    'name' => 'Visualizar configurações de segurança',
                ],
                [
                    'code' => 'security_settings_update',
                    'name' => 'Alterar configurações de segurança',
                ],
            ],

            'document_settings' => [
                [
                    'code' => 'document_settings_view',
                    'name' => 'Visualizar configurações de documentos',
                ],
                [
                    'code' => 'document_settings_update',
                    'name' => 'Alterar configurações de documentos',
                ],
            ],

            'integration_settings' => [
                [
                    'code' => 'integration_settings_view',
                    'name' => 'Visualizar integrações externas',
                ],
                [
                    'code' => 'integration_settings_manage',
                    'name' => 'Gerenciar integrações externas',
                ],
            ],

            'billing_settings' => [
                [
                    'code' => 'billing_settings_view',
                    'name' => 'Visualizar configurações de cobrança',
                ],
                [
                    'code' => 'billing_settings_update',
                    'name' => 'Alterar configurações de cobrança',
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
