<?php

namespace Database\Seeders;

use App\Models\RoleType;
use App\Models\PermissionData;
use Illuminate\Database\Seeder;
use App\Models\AccessRightGroup;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = ['Admin'];

        collect($roles)->each(fn ($role) => Role::firstOrCreate(['name' => $role]));

        $role_types = RoleType::with('Groups.AccessGroups')
            ->where('name', 'Admin')
            ->get();

        $admin = Role::where('name', 'Admin')->first();

        $role = PermissionData::create([
            'RoleName' => 'Admin',
            'RoleTypeName' => 'Admin',
            'RoleDescription' => 'Admin',
            'status' => 'approved'
        ]);

        foreach ($role_types as $roleID) {
            $role->roleIDs()->create([
                'permission_data_id' => $role->id,
                'access_right_group_id' => $roleID->id,
            ]);
        }

        foreach ($role_types as $role_type) {
            foreach ($role_type->Groups as $group) {
                foreach ($group->accessGroups as $access) {
                    $access_right_group = AccessRightGroup::find($access->id);
                    $permission = Permission::firstOrCreate([
                        'name' => $access_right_group->name,
                        'guard_name' => 'web'
                    ]);

                    $admin->givePermissionTo($permission);
                }
            }
        }

        // // Assign bank all access to bank admin
        // $role_types = RoleType::with('Groups.AccessGroups')
        //     ->where('name', 'Bank')
        //     ->get();

        // $bank_admin = Role::where('name', 'Bank Admin')->first();

        // $role = PermissionData::create([
        //     'RoleName' => 'Bank Admin',
        //     'RoleTypeName' => 'Bank',
        //     'RoleDescription' => 'Bank Admin',
        // ]);

        // foreach ($role_types as $roleID) {
        //     $role->roleIDs()->create([
        //         'permission_data_id' => $role->id,
        //         'access_right_group_id' => $roleID->id,
        //     ]);
        // }

        // foreach ($role_types as $role_type) {
        //     foreach ($role_type->Groups as $group) {
        //         foreach ($group->accessGroups as $access) {
        //             $access_right_group = AccessRightGroup::find($access->id);
        //             $permission = Permission::firstOrCreate([
        //                 'name' => $access_right_group->name,
        //                 'guard_name' => 'web'
        //             ]);

        //             $bank_admin->givePermissionTo($permission);
        //         }
        //     }
        // }
    }
}
