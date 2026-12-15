<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Feature;
use App\Models\AccessControl\Permission;
use Illuminate\Database\Seeder;

class PatientPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'patient_registration' => [
                ['code' => 'patient_registration_create', 'name' => 'Cadastrar pacientes'],
            ],

            'patient_management' => [
                ['code' => 'patient_management_view', 'name' => 'Visualizar pacientes'],
                ['code' => 'patient_management_list', 'name' => 'Listar pacientes'],
                ['code' => 'patient_management_update', 'name' => 'Editar pacientes'],
                ['code' => 'patient_management_delete', 'name' => 'Excluir pacientes'],
            ],

            'patient_medical_history' => [
                ['code' => 'patient_medical_history_view', 'name' => 'Visualizar histórico clínico'],
                ['code' => 'patient_medical_history_create', 'name' => 'Registrar informações clínicas'],
                ['code' => 'patient_medical_history_update', 'name' => 'Editar informações clínicas'],
            ],

            'patient_species_breeds' => [
                ['code' => 'patient_species_breeds_view', 'name' => 'Visualizar espécies e raças'],
                ['code' => 'patient_species_breeds_manage', 'name' => 'Gerenciar espécies e raças'],
            ],

            'patient_owners' => [
                ['code' => 'patient_owners_view', 'name' => 'Visualizar proprietários vinculados'],
                ['code' => 'patient_owners_create', 'name' => 'Vincular proprietários'],
                ['code' => 'patient_owners_update', 'name' => 'Alterar vínculo de proprietário'],
                ['code' => 'patient_owners_delete', 'name' => 'Remover vínculo de proprietário'],
            ],

            'patient_documents' => [
                ['code' => 'patient_documents_view', 'name' => 'Visualizar documentos'],
                ['code' => 'patient_documents_upload', 'name' => 'Enviar documentos'],
                ['code' => 'patient_documents_download', 'name' => 'Baixar documentos'],
                ['code' => 'patient_documents_delete', 'name' => 'Excluir documentos'],
            ],

            'patient_exam_history' => [
                ['code' => 'patient_exam_history_view', 'name' => 'Consultar histórico de exames'],
            ],

            'patient_observations' => [
                ['code' => 'patient_observations_view', 'name' => 'Visualizar observações'],
                ['code' => 'patient_observations_create', 'name' => 'Registrar observações'],
                ['code' => 'patient_observations_update', 'name' => 'Editar observações'],
                ['code' => 'patient_observations_delete', 'name' => 'Excluir observações'],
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
