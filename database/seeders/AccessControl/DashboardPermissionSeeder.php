<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class DashboardPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard_overview' => [
                [
                    'code' => 'dashboard_overview_view',
                    'name' => 'Visualizar painel',
                ],
            ],

            'dashboard_exam_statistics' => [
                [
                    'code' => 'dashboard_exam_statistics_view',
                    'name' => 'Visualizar estatísticas de exames',
                ],
            ],

            'dashboard_patient_statistics' => [
                [
                    'code' => 'dashboard_patient_statistics_view',
                    'name' => 'Visualizar estatísticas de pacientes',
                ],
            ],

            'dashboard_financial_summary' => [
                [
                    'code' => 'dashboard_financial_summary_view',
                    'name' => 'Visualizar resumo financeiro',
                ],
            ],

            'dashboard_pending_exams' => [
                [
                    'code' => 'dashboard_pending_exams_view',
                    'name' => 'Visualizar exames pendentes',
                ],
            ],

            'dashboard_recent_activities' => [
                [
                    'code' => 'dashboard_recent_activities_view',
                    'name' => 'Visualizar atividades recentes',
                ],
            ],

            'dashboard_branch_comparison' => [
                [
                    'code' => 'dashboard_branch_comparison_view',
                    'name' => 'Visualizar comparativo entre filiais',
                ],
            ],

            'dashboard_notifications' => [
                [
                    'code' => 'dashboard_notifications_view',
                    'name' => 'Visualizar notificações e alertas',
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
