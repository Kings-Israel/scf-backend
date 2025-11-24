<?php

namespace Database\Seeders;

use App\Models\RoleType;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $json = file_get_contents(base_path('resources/json/permissions-update.json'));
        $permissions = json_decode($json, true);

        foreach ($permissions['permissions'] as $permission) {
            $roleType = RoleType::firstOrCreate(['name' => $permission['type']]);

            foreach ($permission['groups'] as $group) {
                $roleGroup = $roleType->Groups()->firstOrCreate(['name' => $group['name'], 'description' => $group['name']]);

                foreach ($group['roles'] as $roleName) {
                    $roleGroup->AccessGroups()->firstOrCreate(['name' => $roleName]);

                    Permission::firstOrCreate([
                        'name' => $roleName,
                    ]);
                }
            }
        }
    }
}
