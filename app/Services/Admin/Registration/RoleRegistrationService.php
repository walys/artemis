<?php

namespace App\Services\Admin\Registration;

use App\Models\AccessControl\Permission;
use App\Models\AccessControl\Role;
use App\Models\Companies\Company;
use Illuminate\Support\Facades\DB;

class RoleRegistrationService
{
    /**
     * Cria as roles padrão da empresa no cadastro:
     * - owner: todas as permissões ativas
     * - admin: todas, exceto as do módulo access_control (gerenciar papéis/permissões)
     * - collaborator: só view/list (consulta básica)
     *
     * Retorna as roles criadas (keyed by code).
     */
    public function create(Company $company): array
    {
        return DB::transaction(function () use ($company) {
            $allPermissions = Permission::query()
                ->where('is_active', true)
                ->get();

            // Permissões do módulo access_control (gerenciar papéis/permissões)
            $accessControlPermissionIds = Permission::query()
                ->where('is_active', true)
                ->whereHas('feature.module', function ($q) {
                    $q->where('code', 'access_control');
                })
                ->pluck('id')
                ->all();

            $adminPermissionIds = $allPermissions
                ->pluck('id')
                ->diff($accessControlPermissionIds)
                ->values()
                ->all();

            // Collaborator: só view/list (consulta básica)
            $collaboratorPermissionIds = $allPermissions
                ->filter(fn (Permission $p) => str_ends_with($p->code, '_view') || str_ends_with($p->code, '_list'))
                ->pluck('id')
                ->values()
                ->all();

            $roles = [
                'owner' => $allPermissions->pluck('id')->all(),
                'admin' => $adminPermissionIds,
                'collaborator' => $collaboratorPermissionIds,
            ];

            $created = [];

            foreach ($roles as $code => $permissionIds) {
                $role = Role::updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'code' => $code,
                    ],
                    [
                        'name' => match ($code) {
                            'owner' => __('Proprietário'),
                            'admin' => __('Administrador'),
                            'collaborator' => __('Colaborador'),
                        },
                        'description' => match ($code) {
                            'owner' => __('Acesso total à empresa.'),
                            'admin' => __('Administração da empresa (exceto gerenciamento de papéis/permissões).'),
                            'collaborator' => __('Consulta básica (visualizar/listar).'),
                        },
                        'is_system' => true,
                        'is_active' => true,
                    ]
                );

                $role->permissions()->sync($permissionIds);

                $created[$code] = $role;
            }

            return $created;
        });
    }
}