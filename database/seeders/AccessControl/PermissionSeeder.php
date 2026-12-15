<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'exam_registration' => [
                ['code' => 'exam_registration_create', 'name' => 'Cadastrar exames'],
            ],

            'exam_management' => [
                ['code' => 'exam_management_view', 'name' => 'Visualizar exames'],
                ['code' => 'exam_management_list', 'name' => 'Listar exames'],
                ['code' => 'exam_management_update', 'name' => 'Editar exames'],
                ['code' => 'exam_management_cancel', 'name' => 'Cancelar exames'],
            ],

            'exam_scheduling' => [
                ['code' => 'exam_scheduling_view', 'name' => 'Visualizar agendamentos'],
                ['code' => 'exam_scheduling_create', 'name' => 'Criar agendamentos'],
                ['code' => 'exam_scheduling_update', 'name' => 'Editar agendamentos'],
                ['code' => 'exam_scheduling_cancel', 'name' => 'Cancelar agendamentos'],
            ],

            'exam_processing' => [
                ['code' => 'exam_processing_view', 'name' => 'Visualizar processamento'],
                ['code' => 'exam_processing_execute', 'name' => 'Realizar processamento'],
            ],

            'exam_results' => [
                ['code' => 'exam_results_view', 'name' => 'Visualizar resultados'],
                ['code' => 'exam_results_create', 'name' => 'Registrar resultados'],
                ['code' => 'exam_results_update', 'name' => 'Editar resultados'],
                ['code' => 'exam_results_approve', 'name' => 'Aprovar resultados'],
                ['code' => 'exam_results_release', 'name' => 'Liberar resultados'],
            ],

            'exam_history' => [
                ['code' => 'exam_history_view', 'name' => 'Consultar histórico de exames'],
            ],

            'exam_status_tracking' => [
                ['code' => 'exam_status_tracking_view', 'name' => 'Visualizar status'],
                ['code' => 'exam_status_tracking_update', 'name' => 'Atualizar status'],
            ],

            'exam_documents' => [
                ['code' => 'exam_documents_view', 'name' => 'Visualizar documentos'],
                ['code' => 'exam_documents_upload', 'name' => 'Enviar documentos'],
                ['code' => 'exam_documents_download', 'name' => 'Baixar documentos'],
                ['code' => 'exam_documents_delete', 'name' => 'Excluir documentos'],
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
