<?php

namespace Database\Seeders;

use App\Models\RoleType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class RoleTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $json = file_get_contents(base_path('resources/json/permission.json'));
        $permissions = json_decode($json);
        DB::table('role_types')->truncate();
        DB::table('target_roles')->truncate();
        DB::table('access_right_groups')->truncate();
        foreach ($permissions->permissions as $permission) {
            $roleType = RoleType::updateOrCreate(['name' => $permission->type]);

            foreach ($permission->groups as $group) {
                $roleGroup = $roleType->Groups()->updateOrCreate([
                    'name' => $group->name,
                    'description' => $group->name,
                ]);

                foreach ($group->roles as $roleName) {
                    $roleGroup->AccessGroups()->updateOrCreate(['name' => $roleName]);
                    Permission::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
                }
            }
        }

    }
}
