<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class InventoryPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'product_registration' => [
                [
                    'code' => 'product_registration_create',
                    'name' => 'Cadastrar produtos',
                ],
            ],

            'product_management' => [
                [
                    'code' => 'product_management_view',
                    'name' => 'Visualizar produtos',
                ],
                [
                    'code' => 'product_management_list',
                    'name' => 'Listar produtos',
                ],
                [
                    'code' => 'product_management_update',
                    'name' => 'Editar produtos',
                ],
                [
                    'code' => 'product_management_delete',
                    'name' => 'Excluir produtos',
                ],
            ],

            'inventory_categories' => [
                [
                    'code' => 'inventory_categories_view',
                    'name' => 'Visualizar categorias',
                ],
                [
                    'code' => 'inventory_categories_manage',
                    'name' => 'Gerenciar categorias',
                ],
            ],

            'inventory_entries' => [
                [
                    'code' => 'inventory_entries_view',
                    'name' => 'Visualizar entradas',
                ],
                [
                    'code' => 'inventory_entries_create',
                    'name' => 'Registrar entradas',
                ],
                [
                    'code' => 'inventory_entries_update',
                    'name' => 'Editar entradas',
                ],
                [
                    'code' => 'inventory_entries_delete',
                    'name' => 'Excluir entradas',
                ],
            ],

            'inventory_exits' => [
                [
                    'code' => 'inventory_exits_view',
                    'name' => 'Visualizar saídas',
                ],
                [
                    'code' => 'inventory_exits_create',
                    'name' => 'Registrar saídas',
                ],
                [
                    'code' => 'inventory_exits_update',
                    'name' => 'Editar saídas',
                ],
                [
                    'code' => 'inventory_exits_delete',
                    'name' => 'Excluir saídas',
                ],
            ],

            'inventory_movements' => [
                [
                    'code' => 'inventory_movements_view',
                    'name' => 'Visualizar movimentações',
                ],
                [
                    'code' => 'inventory_movements_history',
                    'name' => 'Consultar histórico de movimentações',
                ],
            ],

            'inventory_balance' => [
                [
                    'code' => 'inventory_balance_view',
                    'name' => 'Visualizar saldo de estoque',
                ],
            ],

            'inventory_costs' => [
                [
                    'code' => 'inventory_costs_view',
                    'name' => 'Visualizar custos e valores',
                ],
                [
                    'code' => 'inventory_costs_manage',
                    'name' => 'Gerenciar custos e valores',
                ],
            ],

            'inventory_suppliers' => [
                [
                    'code' => 'inventory_suppliers_view',
                    'name' => 'Visualizar fornecedores',
                ],
                [
                    'code' => 'inventory_suppliers_create',
                    'name' => 'Cadastrar fornecedores',
                ],
                [
                    'code' => 'inventory_suppliers_update',
                    'name' => 'Editar fornecedores',
                ],
                [
                    'code' => 'inventory_suppliers_delete',
                    'name' => 'Excluir fornecedores',
                ],
            ],

            'inventory_reports' => [
                [
                    'code' => 'inventory_reports_view',
                    'name' => 'Visualizar relatórios de estoque',
                ],
                [
                    'code' => 'inventory_reports_export',
                    'name' => 'Exportar relatórios de estoque',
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
