<?php

namespace App\Http\Controllers;

use App\Http\Resources\PermissionListResource;
use App\Models\PermissionData;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PermissionDataController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $roleType = $request->query('roleType');
        $createdAt = $request->query('createdAt');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');
        $dashboard = $request->query('dashboard');

        $query = PermissionData::withCount('roleIDs')->latest()
            ->orderBy($sortBy, $orderBy);

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($roleType)) {
            $query->where('RoleTypeName', $roleType);
        }

        if (!is_null($createdAt)) {
            $query->whereDate('created_at', $createdAt);
        }

        if (!is_null($dashboard)) {
            $query->where('RoleTypeName', $dashboard);
        }

        if (is_null($dashboard)) {
            $modules = ['Bank', 'Vendor', 'Buyer', 'Dealer', 'Anchor', 'Admin'];
            $query->whereIn('RoleTypeName', $modules);
        }

        $data = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $currentUserId = Auth::id();

        // Transforming each item in the collection
        $data->getCollection()->transform(function ($user) use ($currentUserId) {
            $user->checker_status = ($user->user_id !== $currentUserId);
            return $user;
        });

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
        $module = $request->query('module', '');
        if ($module === 'CRM' || $module === 'Bank') {
            return response(PermissionData::where('RoleTypeName', $module)->pluck('RoleName'));
        } else {
            return response([]);
        }
    }

    public function approveRole(Request $request): JsonResponse
    {
        $request->validate([
            'role_id' => 'required|exists:permission_data,id',
        ]);

        $role = PermissionData::find($request->role_id);

        if ($role->status !== 'pending') {
            return response()->json([
                'message' => 'Role can only be approved if it is pending.',
            ], 403);
        }

        $role->status = 'approved';
        $role->save();

        return response()->json([
            'message' => 'Role approved successfully',
        ]);
    }


    public function rejectRole(Request $request): JsonResponse
    {
        $request->validate([
            'role_id' => 'required|exists:permission_data,id',
        ]);

        $role = PermissionData::find($request->role_id);

        if ($role->status !== 'pending') {
            return response()->json([
                'message' => 'Role can only be rejected if it is pending.',
            ], 403);
        }

        $role->status = 'rejected';
        $role->save();

        return response()->json([
            'message' => 'Role rejected successfully',
        ]);
    }
}
