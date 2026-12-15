<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class ReportPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'exam_reports' => [
                [
                    'code' => 'exam_reports_view',
                    'name' => 'Visualizar relatórios de exames',
                ],
            ],

            'patient_reports' => [
                [
                    'code' => 'patient_reports_view',
                    'name' => 'Visualizar relatórios de pacientes',
                ],
            ],

            'customer_reports' => [
                [
                    'code' => 'customer_reports_view',
                    'name' => 'Visualizar relatórios de clientes',
                ],
            ],

            'laboratory_reports' => [
                [
                    'code' => 'laboratory_reports_view',
                    'name' => 'Visualizar relatórios do laboratório',
                ],
            ],

            'reports_by_branch' => [
                [
                    'code' => 'reports_by_branch_view',
                    'name' => 'Visualizar relatórios por filial',
                ],
            ],

            'reports_financial' => [
                [
                    'code' => 'reports_financial_view',
                    'name' => 'Visualizar relatórios financeiros consolidados',
                ],
            ],

            'user_activity_reports' => [
                [
                    'code' => 'user_activity_reports_view',
                    'name' => 'Visualizar relatórios de atividades',
                ],
            ],

            'custom_reports' => [
                [
                    'code' => 'custom_reports_view',
                    'name' => 'Visualizar relatórios personalizados',
                ],
                [
                    'code' => 'custom_reports_create',
                    'name' => 'Criar relatórios personalizados',
                ],
                [
                    'code' => 'custom_reports_update',
                    'name' => 'Editar relatórios personalizados',
                ],
                [
                    'code' => 'custom_reports_delete',
                    'name' => 'Excluir relatórios personalizados',
                ],
            ],

            'report_export' => [
                [
                    'code' => 'report_export_execute',
                    'name' => 'Exportar relatórios',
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
