<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class FinancialPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'financial_dashboard' => [
                [
                    'code' => 'financial_dashboard_view',
                    'name' => 'Visualizar painel financeiro',
                ],
            ],

            'accounts_receivable' => [
                [
                    'code' => 'accounts_receivable_view',
                    'name' => 'Visualizar contas a receber',
                ],
                [
                    'code' => 'accounts_receivable_create',
                    'name' => 'Cadastrar contas a receber',
                ],
                [
                    'code' => 'accounts_receivable_update',
                    'name' => 'Editar contas a receber',
                ],
                [
                    'code' => 'accounts_receivable_delete',
                    'name' => 'Excluir contas a receber',
                ],
                [
                    'code' => 'accounts_receivable_receive',
                    'name' => 'Registrar recebimentos',
                ],
            ],

            'accounts_payable' => [
                [
                    'code' => 'accounts_payable_view',
                    'name' => 'Visualizar contas a pagar',
                ],
                [
                    'code' => 'accounts_payable_create',
                    'name' => 'Cadastrar contas a pagar',
                ],
                [
                    'code' => 'accounts_payable_update',
                    'name' => 'Editar contas a pagar',
                ],
                [
                    'code' => 'accounts_payable_delete',
                    'name' => 'Excluir contas a pagar',
                ],
                [
                    'code' => 'accounts_payable_pay',
                    'name' => 'Registrar pagamentos',
                ],
            ],

            'financial_transactions' => [
                [
                    'code' => 'financial_transactions_view',
                    'name' => 'Visualizar movimentações',
                ],
                [
                    'code' => 'financial_transactions_create',
                    'name' => 'Registrar movimentações',
                ],
                [
                    'code' => 'financial_transactions_update',
                    'name' => 'Editar movimentações',
                ],
                [
                    'code' => 'financial_transactions_delete',
                    'name' => 'Excluir movimentações',
                ],
            ],

            'financial_categories' => [
                [
                    'code' => 'financial_categories_view',
                    'name' => 'Visualizar categorias',
                ],
                [
                    'code' => 'financial_categories_manage',
                    'name' => 'Gerenciar categorias',
                ],
            ],

            'financial_cash_flow' => [
                [
                    'code' => 'financial_cash_flow_view',
                    'name' => 'Visualizar fluxo de caixa',
                ],
            ],

            'financial_payment_methods' => [
                [
                    'code' => 'financial_payment_methods_view',
                    'name' => 'Visualizar formas de pagamento',
                ],
                [
                    'code' => 'financial_payment_methods_manage',
                    'name' => 'Gerenciar formas de pagamento',
                ],
            ],

            'financial_reconciliation' => [
                [
                    'code' => 'financial_reconciliation_view',
                    'name' => 'Visualizar conciliação',
                ],
                [
                    'code' => 'financial_reconciliation_execute',
                    'name' => 'Executar conciliação',
                ],
            ],

            'financial_reports' => [
                [
                    'code' => 'financial_reports_view',
                    'name' => 'Visualizar relatórios financeiros',
                ],
                [
                    'code' => 'financial_reports_export',
                    'name' => 'Exportar relatórios financeiros',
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
