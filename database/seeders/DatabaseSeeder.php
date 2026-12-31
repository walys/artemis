<?php

namespace Database\Seeders;

use App\Models\Users\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Database\Seeders\UserMasterSeeder;
use Database\Seeders\Settings\LanguagesSeeder;
use Database\Seeders\Plans\PlanSeeder;
use Database\Seeders\Plans\PlanDescriptionSeeder;
use Database\Seeders\Plans\PlanFeatureSeeder;
use Database\Seeders\Plans\PlanPriceSeeder;
use Database\Seeders\Plans\PlanPaymentMethodSeeder;
use Database\Seeders\Settings\CountriesSeeder;
use Database\Seeders\AccessControl\ModuleSeeder;
use Database\Seeders\AccessControl\FeatureSeeder;
use Database\Seeders\AccessControl\PermissionSeeder;
use Database\Seeders\AccessControl\CustomerPermissionSeeder;
use Database\Seeders\AccessControl\PatientPermissionSeeder;
use Database\Seeders\AccessControl\LaboratoryPermissionSeeder;
use Database\Seeders\AccessControl\BranchPermissionSeeder;
use Database\Seeders\AccessControl\UserPermissionSeeder;
use Database\Seeders\AccessControl\AccessControlPermissionSeeder;
use Database\Seeders\AccessControl\ReportPermissionSeeder;
use Database\Seeders\AccessControl\FinancialPermissionSeeder;
use Database\Seeders\AccessControl\InventoryPermissionSeeder;
use Database\Seeders\AccessControl\SettingsPermissionSeeder;
use Database\Seeders\AccessControl\DashboardPermissionSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserMasterSeeder::class,
            LanguagesSeeder::class,
            PlanSeeder::class,
            PlanDescriptionSeeder::class,
            PlanFeatureSeeder::class,
            PlanPriceSeeder::class,
            PlanPaymentMethodSeeder::class,
            CountriesSeeder::class,
            ModuleSeeder::class,
            FeatureSeeder::class,
            PermissionSeeder::class,
            CustomerPermissionSeeder::class,
            PatientPermissionSeeder::class,
            LaboratoryPermissionSeeder::class,
            BranchPermissionSeeder::class,
            UserPermissionSeeder::class,
            AccessControlPermissionSeeder::class,
            ReportPermissionSeeder::class,
            FinancialPermissionSeeder::class,
            InventoryPermissionSeeder::class,
            SettingsPermissionSeeder::class,
            DashboardPermissionSeeder::class,
        ]);
    }
}
