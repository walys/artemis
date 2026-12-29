<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class LaboratoryPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'laboratory_registration' => [
                ['code' => 'laboratory_registration_create', 'name' => 'Cadastrar laboratório'],
            ],

            'laboratory_management' => [
                ['code' => 'laboratory_management_view', 'name' => 'Visualizar laboratório'],
                ['code' => 'laboratory_management_update', 'name' => 'Editar dados do laboratório'],
                ['code' => 'laboratory_management_block', 'name' => 'Solicitar bloqueio do laboratório'],
            ],

            'laboratory_profile' => [
                ['code' => 'laboratory_profile_view', 'name' => 'Visualizar perfil institucional'],
                ['code' => 'laboratory_profile_update', 'name' => 'Editar perfil institucional'],
            ],

            'laboratory_branding' => [
                ['code' => 'laboratory_branding_view', 'name' => 'Visualizar identidade visual'],
                ['code' => 'laboratory_branding_update', 'name' => 'Configurar identidade visual'],
            ],

            'laboratory_contacts' => [
                ['code' => 'laboratory_contacts_view', 'name' => 'Visualizar contatos'],
                ['code' => 'laboratory_contacts_update', 'name' => 'Editar contatos'],
            ],

            'laboratory_documents' => [
                ['code' => 'laboratory_documents_view', 'name' => 'Visualizar documentos'],
                ['code' => 'laboratory_documents_upload', 'name' => 'Enviar documentos'],
                ['code' => 'laboratory_documents_download', 'name' => 'Baixar documentos'],
                ['code' => 'laboratory_documents_delete', 'name' => 'Excluir documentos'],
            ],

           'laboratory_subscription' => [
                ['code' => 'laboratory_subscription_view', 'name' => 'Visualizar plano e assinatura'],
                ['code' => 'laboratory_subscription_manage', 'name' => 'Gerenciar assinatura'],
                ['code' => 'laboratory_subscription_payment_history', 'name' => 'Consultar histórico de pagamentos'],
                ['code' => 'laboratory_subscription_upgrade', 'name' => 'Solicitar upgrade de plano'],
                ['code' => 'laboratory_subscription_downgrade', 'name' => 'Solicitar downgrade de plano'],
                ['code' => 'laboratory_subscription_cancel', 'name' => 'Cancelar assinatura'],
                ['code' => 'laboratory_subscription_reactivate', 'name' => 'Reativar assinatura'],
                ['code' => 'laboratory_subscription_payment_methods_manage', 'name' => 'Gerenciar formas de pagamento'],
            ],

            'laboratory_usage' => [
                ['code' => 'laboratory_usage_view', 'name' => 'Visualizar consumo de recursos'],
                ['code' => 'laboratory_usage_history', 'name' => 'Consultar histórico de consumo'],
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
