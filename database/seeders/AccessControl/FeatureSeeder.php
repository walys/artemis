<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Module;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            'dashboard' => [
                ['name' => 'Visão geral', 'code' => 'dashboard_overview'],
                ['name' => 'Estatísticas de exames', 'code' => 'dashboard_exam_statistics'],
                ['name' => 'Estatísticas de pacientes', 'code' => 'dashboard_patient_statistics'],
                ['name' => 'Resumo financeiro', 'code' => 'dashboard_financial_summary'],
                ['name' => 'Exames pendentes', 'code' => 'dashboard_pending_exams'],
                ['name' => 'Atividades recentes', 'code' => 'dashboard_recent_activities'],
                ['name' => 'Comparativo entre filiais', 'code' => 'dashboard_branch_comparison'],
                ['name' => 'Notificações e alertas', 'code' => 'dashboard_notifications'],
            ],

            'customers' => [
                ['name' => 'Cadastro de clientes', 'code' => 'customer_registration'],
                ['name' => 'Gerenciamento de clientes', 'code' => 'customer_management'],
                ['name' => 'Contatos dos clientes', 'code' => 'customer_contacts'],
                ['name' => 'Endereços dos clientes', 'code' => 'customer_addresses'],
                ['name' => 'Histórico de atendimento', 'code' => 'customer_history'],
                ['name' => 'Documentos e anexos', 'code' => 'customer_documents'],
            ],

            'patients' => [
                ['name' => 'Cadastro de pacientes', 'code' => 'patient_registration'],
                ['name' => 'Gerenciamento de pacientes', 'code' => 'patient_management'],
                ['name' => 'Histórico clínico', 'code' => 'patient_medical_history'],
                ['name' => 'Espécies e raças', 'code' => 'patient_species_breeds'],
                ['name' => 'Vínculo com proprietários', 'code' => 'patient_owners'],
                ['name' => 'Documentos e anexos', 'code' => 'patient_documents'],
                ['name' => 'Histórico de exames', 'code' => 'patient_exam_history'],
                ['name' => 'Observações clínicas', 'code' => 'patient_observations'],
            ],

            'exams' => [
                ['name' => 'Cadastro de exames', 'code' => 'exam_registration'],
                ['name' => 'Gerenciamento de exames', 'code' => 'exam_management'],
                ['name' => 'Agendamento de exames', 'code' => 'exam_scheduling'],
                ['name' => 'Processamento de exames', 'code' => 'exam_processing'],
                ['name' => 'Resultados dos exames', 'code' => 'exam_results'],
                ['name' => 'Histórico de exames', 'code' => 'exam_history'],
                ['name' => 'Acompanhamento de status', 'code' => 'exam_status_tracking'],
                ['name' => 'Documentos e anexos', 'code' => 'exam_documents'],
            ],

            'laboratories' => [
                ['name' => 'Cadastro de laboratórios', 'code' => 'laboratory_registration'],
                ['name' => 'Gerenciamento de laboratórios', 'code' => 'laboratory_management'],
                ['name' => 'Perfil e dados institucionais', 'code' => 'laboratory_profile'],
                ['name' => 'Identidade visual', 'code' => 'laboratory_branding'],
                ['name' => 'Contatos do laboratório', 'code' => 'laboratory_contacts'],
                ['name' => 'Documentos institucionais', 'code' => 'laboratory_documents'],
                ['name' => 'Plano e assinatura', 'code' => 'laboratory_subscription'],
                ['name' => 'Consumo de limites e recursos', 'code' => 'laboratory_usage'],
            ],

            'branches' => [
                ['name' => 'Cadastro de filiais', 'code' => 'branch_registration'],
                ['name' => 'Gerenciamento de filiais', 'code' => 'branch_management'],
                ['name' => 'Dados cadastrais da filial', 'code' => 'branch_profile'],
                ['name' => 'Contatos da filial', 'code' => 'branch_contacts'],
                ['name' => 'Endereços e localização', 'code' => 'branch_addresses'],
                ['name' => 'Colaboradores vinculados à filial', 'code' => 'branch_users'],
                ['name' => 'Gestão de exames por filial', 'code' => 'branch_exam_management'],
                ['name' => 'Relatórios da filial', 'code' => 'branch_reports'],
            ],

            'users' => [
                ['name' => 'Cadastro de usuários', 'code' => 'user_registration'],
                ['name' => 'Gerenciamento de usuários', 'code' => 'user_management'],
                ['name' => 'Perfil do usuário', 'code' => 'user_profile'],
                ['name' => 'Ativação e desativação', 'code' => 'user_status'],
                ['name' => 'Convites para colaboradores', 'code' => 'user_invitations'],
                ['name' => 'Gerenciamento de senha', 'code' => 'user_password_management'],
                ['name' => 'Histórico de atividades', 'code' => 'user_activity_history'],
                ['name' => 'Atribuição de filiais', 'code' => 'user_branch_assignment'],
            ],

            'access_control' => [
                ['name' => 'Cadastro de papéis', 'code' => 'role_registration'],
                ['name' => 'Gerenciamento de papéis', 'code' => 'role_management'],
                ['name' => 'Associação de permissões aos papéis', 'code' => 'role_permissions'],
                ['name' => 'Atribuição de papéis aos usuários', 'code' => 'user_roles'],
                ['name' => 'Permissões individuais', 'code' => 'user_permissions'],
                ['name' => 'Gerenciamento de permissões', 'code' => 'permission_management'],
                ['name' => 'Controle de acesso por filial', 'code' => 'branch_access_control'],
                ['name' => 'Auditoria de alterações de acesso', 'code' => 'access_audit'],
            ],

            'reports' => [
                ['name' => 'Relatórios de exames', 'code' => 'exam_reports'],
                ['name' => 'Relatórios de pacientes', 'code' => 'patient_reports'],
                ['name' => 'Relatórios de clientes', 'code' => 'customer_reports'],
                ['name' => 'Relatórios do laboratório', 'code' => 'laboratory_reports'],
                ['name' => 'Relatórios consolidados por filial', 'code' => 'reports_by_branch'],
                ['name' => 'Relatórios financeiros consolidados', 'code' => 'reports_financial'],
                ['name' => 'Relatórios de atividades dos usuários', 'code' => 'user_activity_reports'],
                ['name' => 'Relatórios personalizados', 'code' => 'custom_reports'],
                ['name' => 'Exportação de relatórios', 'code' => 'report_export'],
            ],

            'financial' => [
                ['name' => 'Painel financeiro', 'code' => 'financial_dashboard'],
                ['name' => 'Contas a receber', 'code' => 'accounts_receivable'],
                ['name' => 'Contas a pagar', 'code' => 'accounts_payable'],
                ['name' => 'Movimentações financeiras', 'code' => 'financial_transactions'],
                ['name' => 'Categorias financeiras', 'code' => 'financial_categories'],
                ['name' => 'Fluxo de caixa', 'code' => 'financial_cash_flow'],
                ['name' => 'Formas de pagamento', 'code' => 'financial_payment_methods'],
                ['name' => 'Conciliação financeira', 'code' => 'financial_reconciliation'],
                ['name' => 'Relatórios financeiros do módulo', 'code' => 'financial_reports'],
            ],

            'inventory' => [
                ['name' => 'Cadastro de produtos', 'code' => 'product_registration'],
                ['name' => 'Gerenciamento de produtos', 'code' => 'product_management'],
                ['name' => 'Categorias de produtos', 'code' => 'inventory_categories'],
                ['name' => 'Entrada de produtos', 'code' => 'inventory_entries'],
                ['name' => 'Saída de produtos', 'code' => 'inventory_exits'],
                ['name' => 'Movimentações de estoque', 'code' => 'inventory_movements'],
                ['name' => 'Saldo de estoque', 'code' => 'inventory_balance'],
                ['name' => 'Custos e valores', 'code' => 'inventory_costs'],
                ['name' => 'Fornecedores', 'code' => 'inventory_suppliers'],
                ['name' => 'Relatórios de estoque', 'code' => 'inventory_reports'],
            ],

            'settings' => [
                ['name' => 'Configurações da empresa', 'code' => 'company_settings'],
                ['name' => 'Preferências do sistema', 'code' => 'system_preferences'],
                ['name' => 'Idioma', 'code' => 'language_settings'],
                ['name' => 'Configurações de notificações', 'code' => 'notification_settings'],
                ['name' => 'Configurações de e-mail', 'code' => 'email_settings'],
                ['name' => 'Configurações de segurança', 'code' => 'security_settings'],
                ['name' => 'Configurações de documentos', 'code' => 'document_settings'],
                ['name' => 'Integrações externas', 'code' => 'integration_settings'],
                ['name' => 'Configurações de cobrança', 'code' => 'billing_settings'],
            ],
        ];

        foreach ($features as $moduleCode => $moduleFeatures) {
            $module = Module::where('code', $moduleCode)->first();

            if (!$module) {
                continue;
            }

            foreach ($moduleFeatures as $index => $feature) {
                Feature::updateOrCreate(
                    ['code' => $feature['code']],
                    [
                        'module_id' => $module->id,
                        'name' => $feature['name'],
                        'description' => null,
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
