<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(2)->create();
        // CompanyTest::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Admin',
        //     'email' => 'admin@yofinvoice.com',
        // ]);

        // User::factory()->create([
        //     'name' => 'crm',
        //     'email' => 'crm@yofinvoice.com',
        // ]);

        // $this->call(OpportunitySeeder::class);
        // $this->call(ExpenseManagementSeeder::class);
        // $this->call(TransactionSeeder::class);

        // IMPORTANT: Must be called on new setup
        $this->call(CountrySeeder::class);
        $this->call(CitiesSeeder::class);
        $this->call(EmailTemplatesSeeder::class);
        $this->call(RoleTypeSeeder::class);
        $this->call(CurrencySeeder::class);
        $this->call(ProgramRoleSeeder::class);
        $this->call(ProgramTypeSeeder::class);
        $this->call(ProgramCodeSeeder::class);
        $this->call(RolesAndPermissionsSeeder::class);
        // END IMPORTANT

        // $this->call(BankSeeder::class);
        $this->call(UsersSeeder::class);
        // $this->call(BankUserSeeder::class);
        // $this->call(ProgramSeeder::class);
        // $this->call(CompanySeeder::class);
        // $this->call(ProgramCompanyRoleSeeder::class);
        // $this->call(CompanyUserSeeder::class);
        // $this->call(PurchaseOrderSeeder::class);
        // $this->call(InvoiceSeeder::class);
    }
}
