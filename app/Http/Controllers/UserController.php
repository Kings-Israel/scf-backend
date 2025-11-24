<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\UserListResource;
use App\Jobs\SendMail;
use App\Models\BankUser;
use App\Models\CompanyUser;
use App\Models\PasswordReset;
use App\Models\Pipeline;
use App\Models\User;
use App\Models\Role;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{

    public function index(Request $request): JsonResponse
    {
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage');
        $page = $request->query('page', 1);
        $role = $request->query('role');
        $sortBy = $request->query('sortBy', 'name');
        $searchQuery = $request->query('q');
        $orderBy = $request->query('orderBy', 'asc');
        $dashboard = $request->query('dashboard');
        $user_type = $request->query('user_type');

        $query = User::query();

        if ($itemsPerPage) {
            if (!is_null($searchQuery)) {
                $query->where(function ($q) use ($searchQuery) {
                    $q->where('name', 'like', '%' . $searchQuery . '%')
                      ->orWhere('email', 'like', '%' . $searchQuery . '%');
                });
            }

            if (!is_null($role)) {
                $query->whereHas('roles', function ($q) use ($role) {
                    $q->where('roles.id', $role);
                });
            }

            if (!is_null($dashboard)) {
                $query->where('module', $dashboard);
            }

            if (!is_null($selectedStatus)) {
                switch ($selectedStatus) {
                    case 'waiting_checker_approval':
                        $query->where('is_active', false)->where('last_login', null);
                        break;
                    case '1':
                        $query->where('is_active', true);
                        break;
                    case '0':
                        $query->where('is_active', false)->where('last_login', '!=', null);
                        break;
                    default:
                        # code...
                        break;
                }
            }

            if (!is_null($user_type) && $user_type != '') {
                switch ($user_type) {
                    case 'Admin':
                        $query->whereDoesntHave('banks')
                            ->whereDoesntHave('companies')
                            ->where(function ($q) {
                                $q->where('module', 'Admin')->orWhere('module', null);
                            });
                        break;
                    case 'Bank':
                        $query->whereHas('banks');
                        break;
                    case 'Company':
                        $query->whereHas('companies');
                        break;
                    default:
                        $query->where(function ($q) {
                            $q->whereHas('banks')->orWhereHas('companies')->orWhere('module', 'Admin')->orWhere('module', null);
                        });
                        break;
                }
            }

            if (is_null($dashboard) && is_null($user_type)) {
                $query->where(function ($q) {
                    $q->whereHas('banks')->orWhereHas('companies')->orWhere('module', 'Admin')->orWhere('module', null);
                });
            }

            $query->with('roles')->orderBy($sortBy, $orderBy);

            $users = $query->paginate($itemsPerPage, ['*'], 'page', $page);

            $currentUserId = Auth::id();

            $users->getCollection()->transform(function ($user) use ($currentUserId) {
                $user->checker_status = ($user->created_by !== $currentUserId);

                if ($user->is_active === 1) {
                    $user->status = 'active';
                } elseif ($user->is_active === 0 && $user->last_login === null) {
                    $user->status = 'waiting_checker_approval';
                } elseif ($user->is_active === 1 && $user->last_login !== null) {
                    $user->status = 'inactive';
                } else {
                    $user->status = 'unknown';
                }

                return $user;
            });

            // Roles with counts
            $rolesWithCounts = DB::table('model_has_roles')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->select('roles.id as role_id', 'roles.name as role_name', DB::raw('count(model_has_roles.model_id) as count'))
                ->groupBy('roles.id', 'roles.name')
                ->get();

            return response()->json([
                'users' => UserListResource::collection($users),
                'total' => $users->total(),
                'rolesWithCounts' => $rolesWithCounts,
                'currentPage' => $users->currentPage(),
                'lastPage' => $users->lastPage(),
            ]);
        } else {
            $company_users = CompanyUser::pluck('user_id');
            $bank_users = BankUser::pluck('user_id');

            $users = User::whereNotIn('id', $bank_users)->whereNotIn('id', $company_users)->where('module', 'Bank')->get();
            // For Bank Creation, get users who aren't mapped to any bank or company
            return response()->json([
                'users' => UserListResource::collection($users),
            ]);
        }
    }

    public function adminUsers()
    {
        $users = User::where('module', NULL)->orWhere('module', 'Admin')->get();

        // For Bank Creation, get users who aren't mapped to any bank or company
        return response()->json([
            'users' => UserListResource::collection($users),
        ]);
    }

    public function index2(Request $request): JsonResponse
    {
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $role = $request->query('role');
        $sortBy = $request->query('sortBy', 'id');
        $searchQuery = $request->query('q');
        $orderBy = $request->query('orderBy', 'desc');

        $query = User::query();

        if (!is_null($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'like', '%' . $searchQuery . '%')
                  ->orWhere('email', 'like', '%' . $searchQuery . '%');
            });
        }

        $query->where('is_active', 1);

        $query->whereDoesntHave('bank_Users');

        if (!is_null($role)) {
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('roles.id', $role);
            });
        }

        $query->with('roles')->orderBy($sortBy, $orderBy);

        $users = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $currentUserId = Auth::id();

        $users->getCollection()->transform(function ($user) use ($currentUserId) {
            $user->checker_status = ($user->created_by !== $currentUserId);

            if ($user->is_active === 1) {
                $user->status = 'active';
            } elseif ($user->is_active === 0 && $user->created_by !== null) {
                $user->status = 'waiting_checker_approval';
            } elseif ($user->is_active === 0 && $user->created_by === null) {
                $user->status = 'inactive';
            } else {
                $user->status = 'unknown';
            }

            return $user;
        });

        // Roles with counts
        $rolesWithCounts = DB::table('model_has_roles')
            ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
            ->select('roles.id as role_id', 'roles.name as role_name', DB::raw('count(model_has_roles.model_id) as count'))
            ->groupBy('roles.id', 'roles.name')
            ->get();

        return response()->json([
            'users' => UserListResource::collection($users),
            'total' => $users->total(),
            'rolesWithCounts' => $rolesWithCounts,
            'currentPage' => $users->currentPage(),
            'lastPage' => $users->lastPage(),
        ]);
    }

    public function AllRoles(Request $request): JsonResponse
    {
        $searchQuery = $request->query('q');

        $modules = [NULL, 'company', 'bank', 'Admin'];
        $rolesQuery = Role::select(
                'roles.id',
                'roles.name',
                'roles.guard_name',
                DB::raw('COUNT(DISTINCT model_has_roles.model_id) as user_count')
            )
            ->leftJoin('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->leftJoin('users', 'model_has_roles.model_id', '=', 'users.id')
            ->where('users.is_active', true)
            ->whereIn('users.module', $modules)
            ->whereNotNull('users.id')
            ->groupBy('roles.id', 'roles.name', 'roles.guard_name')
            ->orderBy('user_count', 'desc');

        if (!is_null($searchQuery)) {
            $rolesQuery->where('roles.name', 'like', '%' . $searchQuery . '%');
        }

        $rolesData = $rolesQuery->get();

        return response()->json([
            'roles' => $rolesData
        ]);
    }

    public function allindex(Request $request): JsonResponse
    {
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', null);
        $page = $request->query('page', 1);
        $role = $request->query('role');
        $sortBy = $request->query('sortBy', 'id');
        $searchQuery = $request->query('q');
        $orderBy = $request->query('orderBy', 'desc');
        $query = User::query();

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }
        if (!is_null($role)) {
            $query->where('role_id', $role);
        }

        $query->orderBy($sortBy, $orderBy);

        $users = $query->get();

        return response()->json([
            'users' => UserListResource::collection($users),
        ]);
    }

    public function create()
    {
        //
    }

    public function show($id)
    {
        $user = User::withCount('pipelines')
            ->find($id);

        $total_pipelines = Pipeline::where('created_by', $user->id)->count();
        $contacts_count = Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $user->id)->count();
        $leads_count = Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $user->id)->count();
        $opportunities_count = Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $user->id)->count();
        $closed_count = Pipeline::where('stage', 'Closed')->where('status', '!=', 'cold')->where('created_by', $user->id)->count();
        $cold_count = Pipeline::where('status', 'cold')->where('created_by', $user->id)->count();
        $rejected_count = Pipeline::where('stage', 'Reject')->where('created_by', $user->id)->count();

        $closed_percentage = $total_pipelines > 0 ? ($closed_count / $total_pipelines * 100) : 0;
        $rejected_percentage = $total_pipelines > 0 ? ($rejected_count / $total_pipelines * 100) : 0;

        $pipelines = Pipeline::with('stages')->where('created_by', $user->id)->whereHas('stages', function ($query) {
            $query->where('new_stage', 'Closed');
        })->get();

        $totalTimeInMinutes = 0;
        $pipelineCount = $pipelines->count();

        foreach ($pipelines as $pipeline) {
            $stages = $pipeline->stages;

            if ($stages->isNotEmpty()) {
                // Sum the periods from all stages
                $totalTimeInMinutes += $stages->sum('period');
            }
        }

        // Calculate average time in minutes
        $averageTimeInMinutes = $pipelineCount > 0 ? $totalTimeInMinutes / $pipelineCount : 0;

        // Round the average time to the nearest whole number
        $averageTime = round($averageTimeInMinutes);

        // Determine the unit
        $unit = 'mins';

        if ($averageTime >= 1440) {
            $averageTime = round($averageTime / 1440);
            $unit = 'days';
        } elseif ($averageTime >= 60) {
            $averageTime = round($averageTime / 60);
            $unit = 'hrs';
        }

        return response()->json([
            'data' => [
                'user' => $user,
                'contacts_count' => $contacts_count,
                'leads_count' => $leads_count,
                'opportunities_count' => $opportunities_count,
                'closed_count' => $closed_count,
                'cold_count' => $cold_count,
                'closed_percentage' => round($closed_percentage, 2),
                'rejected_percentage' => round($rejected_percentage, 2),
                'average_time' => $averageTime,
                'type' => $unit
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fullName' => ['required'],
            'email' => ['required', 'unique:users,email'],
            'role' => ['required'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 422);
        }

        $user = User::create([
            'name' => $request->input('fullName'),
            'role' => $request->input('role'),
            'contact' => $request->input('contact'),
            'password' => Hash::make('Secret!'),
            'email' => $request->input('email'),
            'status' => $request->input('status'),
        ]);

        return response()->json([
            'message' => 'User added Successfully',
            'user' => $user,
        ]);
    }

    public function deactivate(string $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // check if user has pending change on user_changes table
        $user2 = DB::table('user_changes')->where('user_id', $user->id)->get();

        if ($user2->isNotEmpty()) {
            return response()->json(['message' => 'Their is a pending request by another user'], 419);
        }


        DB::table('user_changes')
            ->where('user_id', $user->id)
            ->delete();

        if ($user->is_active != 0) {
            DB::table('user_changes')->insert([
                'user_id' => $user->id,
                'changes' => json_encode(['is_active' => 0]),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'User deactivated successfully',
        ]);
    }

    public function activate(string $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        DB::table('user_changes')
            ->where('user_id', $user->id)
            ->delete();

        if ($user->is_active != 1) {
            DB::table('user_changes')->insert([
                'user_id' => $user->id,
                'changes' => json_encode(['is_active' => 1]),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        }

        return response()->json([
            'message' => 'User activated successfully',
        ]);
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, string $id)
    {
        //
    }

    public function destroy(string $id)
    {
        //
    }

    public function approveUser(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 400);
        }

        $user = User::find($request->user_id);
        $user->is_active = '1';
        $user->created_by = null;
        $user->save();

        $token = Str::random(60);

        PasswordReset::updateOrCreate(
            ['email' => $user->email],
            [
                'token' => $token,
                'created_at' => Carbon::now(),
            ]
        );

        if ($user->module == 'CRM') {
            SendMail::dispatch($user->email, 'CRM_AccountCreated', ['name' => $user->name]);

            $link = config('app.crm_url') . '/reset-password/' . $token;
            SendMail::dispatch($user->email, 'CRM_ResetPassword', ['link' => $link]);
        } elseif($user->module == 'Admin') {
            SendMail::dispatch($user->email, 'Admin_AccountCreated', ['name' => $user->name]);

            $link = config('app.admin_url') . '/reset-password/' . $token;
            SendMail::dispatch($user->email, 'Admin_ResetPassword', ['link' => $link]);
        } else {
            $bank_user = BankUser::where('user_id', $user->id)->first();

            if ($bank_user) {
                SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);

                $link = config('app.bank_url') . '/' . $bank_user->user_id . '/reset-password/' . $token;
                SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $link]);
            }
        }

        return response()->json([
            'message' => 'User approved successfully',
        ]);
    }

    public function rejectUser(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 400);
        }

        $user = User::find($request->user_id);
        $user->is_active = '0';
        $user->save();

        return response()->json([
            'message' => 'User rejected successfully',
        ]);
    }
}
