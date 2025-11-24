<?php

namespace App\Http\Controllers;

use App\Models\AccessRightGroup;
use App\Models\PermissionData;
use App\Models\RoleType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;
use App\Http\Resources\PermissionListResource;
use DB;
use App\Helpers\ActivityHelper;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\Auth;


class RoleTypeController extends Controller
{
    public function index()
    {
        // Get Bank Permissions
        // return response()->json(RoleType::with('Groups.AccessGroups')->whereHas('Groups', fn ($query) => $query->where('role_type_id', 1))->get());

        return response()->json(RoleType::with('Groups.AccessGroups')->get());
    }

    // adminside roles
    public function aIndex(Request $request)
    {
        $user = $request->user();
        $perms = $user->getAllPermissions();

        if ($user->hasPermissionTo('Create Admin Roles')) {
            $data = RoleType::with('Groups.AccessGroups')->get();
        } else {
            $data = RoleType::where('name', '!=', 'Admin')
                ->with('Groups.AccessGroups')
                ->get();
        }

        return response()->json($data);
    }

    public function getRoleData(Request $request, $id)
    {
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $data = PermissionData::where('id', $id)->with('roleIDs')->latest()->paginate($itemsPerPage, ['*'], 'page', $page);
        $response = [
            'permissions' => PermissionListResource::collection($data),
            'totalPermissions' => $data->total(),
            'currentPage' => $data->currentPage(),
            'lastPage' => $data->lastPage(),
        ];
        return response()->json($response);
    }

    public function userRoles(Request $request)
    {
        $module = $request->query('module');
        $roleType = $request->query('roleType');

        if ($module === 'CRM' || $module === 'Bank' || $module === 'Admin') {
            return response(PermissionData::where('RoleTypeName', $module)->get()->pluck('RoleName'));
        } else if ($module === 'Company') {
            return response(PermissionData::where('RoleTypeName', $roleType)->get()->pluck('RoleName'));
        } else if (!$module || $module !== 'CRM') {
            return response(PermissionData::whereNotIn('RoleTypeName', ['CRM'])->get()->pluck('RoleName'));
        } else {
            return response(PermissionData::all()->pluck('RoleName'));
        }
    }

    public function auserRoles(Request $request)
    {
        $module = $request->query('module');
        $roleType = $request->query('roleType');

        if ($module === 'CRM' || $module === 'Bank' || $module === 'Admin') {
            return response()->json(
                PermissionData::where('RoleTypeName', $module)
                    ->where('status', 'approved')
                    ->get()
                    ->pluck('RoleName')
            );
        } elseif ($module === 'Company') {
            return response()->json(
                PermissionData::where('RoleTypeName', $roleType)
                    ->get()
                    ->pluck('RoleName')
            );
        } else {
            return response()->json(
                PermissionData::all()->pluck('RoleName')
            );
        }
    }

    // public function store(Request $request)
    // {
    //     $role = PermissionData::create([
    //         'RoleName' => $request->input('RoleName'),
    //         'RoleTypeName' => $request->input('RoleTypeName'),
    //         'RoleDescription' => $request->input('RoleDescription'),
    //     ]);

    //     foreach ($request->input('RoleIDs') as $roleID) {
    //         $role->roleIDs()->create([
    //             'permission_data_id' => $roleID,
    //             'access_right_group_id' => $roleID,
    //         ]);
    //     }

    //     $created_role = Role::create([
    //         'name' => $request->RoleName,
    //         'guard_name' => 'web'
    //     ]);

    //     foreach ($request->RoleIDs as $role_id) {
    //         $access_right_group = AccessRightGroup::find($role_id);
    //         $permission = Permission::updateOrCreate([
    //             'name' => $access_right_group->name,
    //             'guard_name' => 'web'
    //         ]);
    //         $created_role->givePermissionTo($permission);
    //     }


    //     if ($created_role) {
    //         return response()->json(['message' => 'Role Created Successfully'], 201);
    //     } else {
    //         // Log an error message or return an error response
    //         return response()->json(['message' => 'Error creating opportunity'], 500);
    //     }
    // }

    public function store(Request $request)
    {
        // Validate all fields as mandatory
        $request->validate([
            'RoleName' => 'required|string|max:255',
            'RoleTypeName' => 'required|string|max:255',
            'RoleDescription' => 'required|string|max:500',
            'RoleIDs' => 'required|array|min:1',
            'RoleIDs.*' => 'integer|exists:access_right_groups,id',
        ]);

        // Check if the role already exists
        $existingRole = Role::where('name', $request->RoleName)->where('guard_name', 'web')->first();
        if ($existingRole) {
            return response()->json(['message' => 'Role already exists'], 400);
        }

        // Create the permission data entry
        $role = PermissionData::create([
            'RoleName' => $request->input('RoleName'),
            'RoleTypeName' => $request->input('RoleTypeName'),
            'RoleDescription' => $request->input('RoleDescription'),
            'user_id' => auth()->check() ? auth()->id() : null
        ]);

        // Link RoleIDs to the permission data
        foreach ($request->input('RoleIDs') as $roleID) {
            $role->roleIDs()->create([
                'permission_data_id' => $roleID,
                'access_right_group_id' => $roleID,
            ]);
        }

        // Create the role in the roles table
        $created_role = Role::create([
            'name' => $request->RoleName,
            'guard_name' => 'web'
        ]);

        // Assign permissions to the role
        foreach ($request->RoleIDs as $role_id) {
            $access_right_group = AccessRightGroup::find($role_id);
            $permission = Permission::updateOrCreate([
                'name' => $access_right_group->name,
                'guard_name' => 'web'
            ]);
            $created_role->givePermissionTo($permission);
        }

        if ($created_role) {
            // Log Activity
            $activityDetails = [
                'module' => 'Admin',
                'subject_type' => 'Role Creation',
                'subject_id' => $created_role->id,
                'stage' => 'Role Creation',
                'section' => 'Role Management',
                'pipeline_id' => 1,
                'user_id' => auth()->id(),
                'ip_address' => $request->ip() ?? '127.0.0.1',
                'description' => "Role {$created_role->name} was created by " . auth()->user()->name,
                'properties' => [
                    'action' => 'manage',
                    'subject' => 'roles',
                ],
                'device_info' => [
                    'ip' => $request->ip() ?? '127.0.0.1',
                    'device_info' => $request->userAgent(),
                ],
                'url' => url()->current(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            ActivityHelper::logAdminActivity($activityDetails);

            // Send System Notification
            NotificationHelper::createAdminNotification(
                'New Role Created',
                "A new role '{$created_role->name}' has been created by " . auth()->user()->name
            );

            return response()->json(['message' => 'Role Created Successfully'], 201);
        } else {
            return response()->json(['message' => 'Error creating role'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required'],
            'permissions_ids' => ['required', 'array', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 400);
        }

        $role = Role::find($id);

        if ($role) {
            $role->update([
                'name' => $request->name
            ]);

            $permissions = [];
            foreach ($request->permissions_ids as $permission_id) {
                $permission = Permission::find($permission_id);
                if ($permission) {
                    array_push($permissions, $permission);
                }
            }

            $role->syncPermissions($permissions);
        }

        return response()->json(['message' => 'Role Updated Successfully']);
    }

    public function updateRoleName(Request $request, $id)
    {
        $validated = $request->validate([
            'RoleName' => 'required|string|max:255',
            'RoleTypeName' => 'required|string|max:255',
            'RoleDescription' => 'nullable|string',
            'RoleIDs' => 'required|array',
        ]);
        $roleId = $id;
        $role = PermissionData::findOrFail($roleId);

        // Update the role information
        $role->update([
            'RoleName' => $request->input('RoleName'),
            'RoleTypeName' => $request->input('RoleTypeName'),
            'RoleDescription' => $request->input('RoleDescription'),
        ]);

        // Sync the related role IDs
        $role->roleIDs()->delete(); // Remove existing role IDs

        foreach ($request->input('RoleIDs') as $roleID) {
            $role->roleIDs()->create([
                'permission_data_id' => $roleID,
                'access_right_group_id' => $roleID,
            ]);
        }


        $existingRole = Role::where('name', $role->RoleName)->firstOrFail();

        if ($existingRole->name !== $request->input('RoleName')) {
            $existingRole->name = $request->input('RoleName');
            $existingRole->save();
        }

        $permissions = [];

        // Create or update permissions based on RoleIDs
        foreach ($request->input('RoleIDs') as $role_id) {
            $access_right_group = AccessRightGroup::find($role_id);

            if ($access_right_group) {
                $permission = Permission::updateOrCreate([
                    'name' => $access_right_group->name,
                    'guard_name' => 'web',
                ]);

                if ($permission) {
                    array_push($permissions, $permission->name);
                }
            }
        }

        // Sync permissions to the existing role
        $existingRole->syncPermissions($permissions);

        // Return the appropriate response
        return response()->json(['message' => 'Role Updated Successfully'], 200);
    }

    public function deleteRole(Request $request)
    {
        $validated = $request->validate([
            'role_id' => 'required|exists:permission_data,id',
        ]);
        $permission = PermissionData::findOrFail($request->role_id);
        $rolename = $permission->RoleName;
        $role = Role::where('name', $rolename)->first();
        if ($role) {
            $role->delete();
        }
        if ($permission) {
            $permission->delete();
        }
        return response()->json(['message' => 'Role deleted successfully']);
    }

    public function createBankAllAccessRole()
    {
        $all_permissions = json_decode(file_get_contents(storage_path('app/public/bank-permissions.json')));

        $role = PermissionData::create([
            'RoleName' => 'Bank All Access',
            'RoleTypeName' => 'Bank',
            'RoleDescription' => 'Bank Role with All Access',
            'status' => 'approved'
        ]);

        foreach (collect($all_permissions)->pluck('id') as $roleID) {
            $role->roleIDs()->create([
                'RoleID' => $roleID,
                'access_right_group_id' => $roleID,
            ]);
        }

        $created_role = Role::create(['name' => 'Bank All Access']);

        $created_role->givePermissionTo(collect($all_permissions)->pluck('name'));

        return response()->json($all_permissions);
    }

    public function getUserRoles($id)
    {
        $user = User::where('id', $id)->first();
        $roles = PermissionData::all()->pluck('RoleName');
        if ($user->role_id) {
            $role_ids = explode(',', $user->role_id);
            $roles = PermissionData::whereIn('id', $role_ids)->get()->pluck('RoleName');
            $user->role = $roles;
        } else {
            $user->role = null;
        }
        return response()->json($user);
    }
}
