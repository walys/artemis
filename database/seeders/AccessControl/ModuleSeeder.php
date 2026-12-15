<?php

namespace Database\Seeders\AccessControl;

use App\Models\AccessControl\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            [
                'name' => 'Painel',
                'code' => 'dashboard',
                'description' => 'Indicadores e visão geral do laboratório.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Clientes',
                'code' => 'customers',
                'description' => 'Cadastro e gerenciamento de clientes.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Pacientes',
                'code' => 'patients',
                'description' => 'Cadastro e gerenciamento de pacientes animais.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Exames',
                'code' => 'exams',
                'description' => 'Gestão de exames, processamento e resultados.',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Laboratórios',
                'code' => 'laboratories',
                'description' => 'Gestão dos dados e recursos da empresa.',
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'name' => 'Filiais',
                'code' => 'branches',
                'description' => 'Gestão das unidades da empresa.',
                'is_active' => true,
                'sort_order' => 6,
            ],
            [
                'name' => 'Usuários',
                'code' => 'users',
                'description' => 'Gestão de usuários e colaboradores.',
                'is_active' => true,
                'sort_order' => 7,
            ],
            [
                'name' => 'Controle de acesso',
                'code' => 'access_control',
                'description' => 'Gestão de papéis, permissões e acessos.',
                'is_active' => true,
                'sort_order' => 8,
            ],
            [
                'name' => 'Relatórios',
                'code' => 'reports',
                'description' => 'Relatórios operacionais e gerenciais.',
                'is_active' => true,
                'sort_order' => 9,
            ],
            [
                'name' => 'Financeiro',
                'code' => 'financial',
                'description' => 'Gestão financeira da empresa.',
                'is_active' => true,
                'sort_order' => 10,
            ],
            [
                'name' => 'Estoque',
                'code' => 'inventory',
                'description' => 'Gestão de produtos e movimentações de estoque.',
                'is_active' => true,
                'sort_order' => 11,
            ],
            [
                'name' => 'Configurações',
                'code' => 'settings',
                'description' => 'Configurações e preferências da empresa.',
                'is_active' => true,
                'sort_order' => 12,
            ],
        ];

        foreach ($modules as $module) {
            Module::updateOrCreate(
                ['code' => $module['code']],
                $module
            );
        }
    }
}
