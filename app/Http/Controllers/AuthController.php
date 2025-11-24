<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityHelper;
use App\Http\Resources\AssociationContactResource;
use App\Jobs\SendMail;
use App\Jobs\SendSms;
use App\Jobs\SendOtpSms;
use App\Models\Bank;
use App\Models\BankUser;
use App\Models\PermissionData;
use App\Models\User;
use App\Models\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use App\Models\Otp;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Jobs\SendOtpEmail;
use Illuminate\Support\Str;
use App\Mail\ResetPasswordMail;
use App\Mail\AdminResetPasswordMail;
use App\Helpers\NotificationHelper;
use App\Models\AccessRightGroup;
use App\Models\CompanyUser;
use App\Models\EmailConfiguration;
use App\Models\TargetRole;
use DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'errors' => [
                    'email' => ['The provided credentials are incorrect.'],
                    'password' => ['The provided credentials are incorrect.'],
                ],
            ], 422);
        }

        $token = $user->createToken('authToken')->plainTextToken;

        $abilityRules = $user->abilityRules ?? [
            [
                'action' => 'manage',
                'subject' => 'all',
            ],
        ];

        $user->makeHidden(['password', 'remember_token']);
        $userDetails = $user->toArray();
        $userDetails['abilityRules'] = $abilityRules;
        $userDetails['role'] = 'admin';
        $userDetails['avatar'] = asset('images/avatars/yofinvoice.png');
        $userDetails['username'] = str_replace(' ', '', $user->name);

        ActivityHelper::logAdminActivity([
            'subject_type' => 'UserAction',
            'subject_id' => $user->id,
            'stage' => 'Login',
            'section' => 'Login Section',
            'pipeline_id' => 1,
            'user_id' => $user->id,
            'description' => $user->name . " logged in at " . now(),
            'properties' => $abilityRules,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'url' => config('app.crm_url').'/login',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissions = [];
        foreach ($user->getAllPermissions() as $permission) {
            $permissions[] = [
                'action' => 'manage',
                'subject' => $permission->name,
            ];
        }

        return response()->json([
            'accessToken' => $token,
            'userData' => $userDetails,
            'permissions' => $permissions, // Do not remove/comment this line.
            'userAbilityRules' => $abilityRules,
        ], 200);
    }

    public function Crmslogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)
        ->where('module', 'CRM')
        ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'errors' => [
                'email' => ['The provided credentials are incorrect.'],
                'password' => ['The provided credentials are incorrect.'],
            ],
        ], 422);
        }

        $token = $user->createToken('authToken')->plainTextToken;

        $abilityRules = $user->abilityRules ?? [
            [
                'action' => 'manage',
                'subject' => 'all',
            ],
        ];

        $user->makeHidden(['password', 'remember_token']);
        $userDetails = $user->toArray();
        $userDetails['abilityRules'] = $abilityRules;
        $userDetails['role'] = 'admin';
        $userDetails['username'] = str_replace(' ', '', $user->name);

        ActivityHelper::logCrmActivity([
            'subject_type' => 'UserAction',
            'subject_id' => $user->id,
            'stage' => 'Login',
            'section' => 'Login Section',
            'pipeline_id' => 1,
            'user_id' => $user->id,
            'description' => $user->name . " logged in at " . now(),
            'properties' => $abilityRules,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'url' => config('app.crm_url').'/login',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissions = [];
        foreach ($user->getAllPermissions() as $permission) {
            $permissions[] = [
                'action' => 'manage',
                'subject' => $permission->name,
            ];
        }

        return response()->json([
            'accessToken' => $token,
            'userData' => $userDetails,
            'permissions' => $permissions, // Do not remove/comment this line.
            // 'userAbilityRules' => $abilityRules,
            'userAbilityRules' => $permissions,

        ], 200);
    }

    public function addUser(Request $request)
    {
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'firstName' => ['required'],
                'lastName' => ['required'],
                'email' => ['required', 'email', 'unique:users,email'],
                'contactNumber' => ['required', 'regex:/^\+?\d{10,15}$/'],
                'role' => ['required'],
            ]);

            if ($validator->fails()) {
                return response()->json($validator->messages(), 400);
            }

            $data = $request->all();
            $password = Hash::make('Secret!');
            $role = PermissionData::where('RoleTypeName', $data['role'])->first();

            $user = User::create([
                'name' => $data['firstName'] . ' ' . $data['lastName'],
                'email' => $data['email'],
                'password' => $password,
                'email_verified_at' => now(),
                'phone_number' => $data['contactNumber'],
                'role_id' => $role->id ?? 0,
                'is_active' => 0,
                'created_by' => auth()->id(),
                'module' => $request->module != 'CRM' && $request->module != 'Admin' ? Str::lower($request->module) : $request->module
            ]);

            if ($user) {
                $token = Str::random(60);
                PasswordReset::updateOrCreate(
                    ['email' => $user->email],
                    [
                        'token' => $token,
                        'created_at' => Carbon::now(),
                    ]
                );

                if ($request->module == "Bank") {
                    $bank = Bank::where('name', $request->bank)->first();

                    if ($bank) {
                        BankUser::create([
                            'user_id' => $user->id,
                            'bank_id' => $bank->id,
                        ]);

                        // SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);

                        // $link = config('app.bank_url') . '/' . $bank->url . '/' . $token . '/reset-password';
                        // SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $link]);

                        NotificationHelper::createAdminNotification(
                            'New Bank User Created',
                            "A new Bank user #{$user->name} has been successfully created"
                        );
                    }
                } elseif ($request->module == "CRM") {

                    $user->update(['module' => 'CRM']);

                    // SendMail::dispatch($user->email, 'CRM_AccountCreated', ['name' => $user->name]);

                    // $link = config('app.crm_url') . '/reset-password/' . $token;
                    // SendMail::dispatch($user->email, 'CRM_ResetPassword', ['link' => $link]);

                    NotificationHelper::createNotification(
                        'New CRM User Created',
                        'A new user has been successfully created: ' . $user->name,
                    );

                    NotificationHelper::createAdminNotification(
                        'New CRM User Created',
                        'A new user has been successfully created: ' . $user->name,
                    );

                } elseif ($request->module == "Admin") {

                    $user->update(['module' => 'Admin']);

                    // SendMail::dispatch($user->email, 'Admin_AccountCreated', ['name' => $user->name]);

                    // $link = config('app.admin_url') . '/reset-password/' . $token;
                    // SendMail::dispatch($user->email, 'Admin_ResetPassword', ['link' => $link]);

                    NotificationHelper::createAdminNotification(
                        'New Admin User Created',
                        'A new user has been successfully created: ' . $user->name,
                    );

                }

                // Assign Role
                $role = Role::where('name', $request->role)->first();
                if ($role) {
                    $user->assignRole($role);
                }

                // Log Activity
                $activityDetails = [
                    'module' => 'Admin',
                    'subject_type' => 'User',
                    'subject_id' => $user->id,
                    'stage' => 'Creation',
                    'section' => 'User Management',
                    'pipeline_id' => 1,
                    'user_id' => auth()->id(),
                    'ip_address' => $request->ip() ?? '127.0.0.1',
                    'description' => "{$user->name} was created by " . auth()->user()->name,
                    'properties' => [
                        'action' => 'manage',
                        'subject' => 'all',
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

                DB::commit();

                return response()->json(['message' => 'User created successfully'], 201);
            } else {
                DB::rollBack();
                return response()->json(['message' => 'Error creating user'], 500);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error creating user', 'error' => $e->getMessage()], 500);
        }
    }

    public function editUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required'],
            'email' => ['required', 'email'],
            'contactNumber' => ['required'],
            'role' => ['required']
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 400);
        }

        $data = $request->all();
        $password = $data['password'] ?? 'password';
        $roles = PermissionData::whereIn('RoleName', $data['role'])->get();
        if ($roles->isEmpty()) {
            return response()->json(['message' => 'Invalid roles provided'], 400);
        }
        $roleNames = $roles->pluck('RoleName')->toArray();
        $roleIds = $roles->pluck('id')->toArray();
        $roles_string = implode(',', $roleIds);
        $user = User::updateOrCreate(
            ['id' => $data['user_id']],
            [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'phone_number' => $data['contactNumber'],
            'role_id' => $roles_string,
            ]
        );
        if ($user) {
            $user->syncRoles($roleNames);
            if ($userrole = $request->role) {
                foreach ($userrole as $role) {
                    $user->assignRole($role);
                }
            }
            if ($request->module == "Bank") {
                $bank = Bank::where('name', $request->bank)->first();

                BankUser::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                    'user_id' => $user->id,
                    'bank_id' => $bank->id,
                    ]
            );

                SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);

                $link = config('app.bank_url').'/'.$bank->url.'/'.encrypt($user->id).'/reset-password';

                SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $link]);
            }

            return response()->json(['message' => 'User updated successfully'], 201);

        } else {

            return response()->json(['message' => 'Error creating a user'], 500);
        }
    }

    public function editUser2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required'],
            'email' => ['required', 'email'],
            'contactNumber' => ['required', 'regex:/^\+?\d{10,15}$/'],
            'role' => ['required'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 400);
        }

        $data = $request->all();
        $password = $data['password'] ?? 'password';
        $roles = PermissionData::whereIn('RoleName', $data['role'])->get();

        if ($roles->isEmpty()) {
            return response()->json(['message' => 'Invalid roles provided'], 400);
        }

        $roleNames = $roles->pluck('RoleName')->toArray();
        $roleIds = $roles->pluck('id')->toArray();
        $roles_string = implode(',', $roleIds);

        $existingUser = User::find($data['user_id']);
        $changes = [];

        if ($existingUser) {
            DB::table('user_changes')->where('user_id', $data['user_id'])->delete();

            // Compare each field to detect changes
            if ($existingUser->name !== $data['name']) {
                $changes['name'] = $data['name'];
            }
            if ($existingUser->email !== $data['email']) {
                $changes['email'] = $data['email'];
            }
            if ($existingUser->phone_number !== $data['contactNumber']) {
                $changes['phone_number'] = $data['contactNumber'];
            }
            if ($existingUser->role_id !== $roles_string) {
                $changes['role_id'] = $roles_string;
            }
            if (!empty($data['password']) && $existingUser->password !== Hash::make($password)) {
                $changes['password'] = Hash::make($password);
            }
            if (isset($data['is_active'])) {
                $changes['is_active'] = $data['is_active'];
            }
        } else {
            $changes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($password),
                'phone_number' => $data['contactNumber'],
                'role_id' => $roles_string,
                'is_active' => $data['is_active'] ?? 1,
            ];
        }

        if (!empty($changes)) {
            DB::table('user_changes')->insert([
                'user_id' => $data['user_id'],
                'changes' => json_encode($changes),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['message' => 'Changes logged successfully'], 201);
        }

        return response()->json(['message' => 'No changes detected'], 200);
    }

    public function applyUserChanges(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $userId = $request->user_id;

        $latestChanges = DB::table('user_changes')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($latestChanges->isEmpty()) {
            return response()->json(['message' => 'No pending changes found for this user'], 404);
        }

        $updateData = [];
        foreach ($latestChanges as $change) {
            $changeData = json_decode($change->changes, true);
            $updateData = array_merge($updateData, $changeData);
        }

        DB::beginTransaction();

        try {
            $user = User::find($userId);

            if (!$user) {
                return response()->json(['message' => 'User not found'], 404);
            }

            $user->update([
                'name' => $updateData['name'] ?? $user->name,
                'email' => $updateData['email'] ?? $user->email,
                'password' => isset($updateData['password']) ? Hash::make($updateData['password']) : $user->password,
                'phone_number' => $updateData['phone_number'] ?? $user->phone_number,
                'role_id' => $updateData['role_id'] ?? $user->role_id,
                'email_verified_at' => now(),
                'is_active' => $updateData['is_active'] ?? $user->is_active, // Include is_active change if present
            ]);

            if (isset($updateData['role_id'])) {
                $roles = PermissionData::whereIn('id', explode(',', $updateData['role_id']))->pluck('RoleName')->toArray();
                $user->syncRoles($roles);
            }

            if ($request->module === "Bank") {
                $bank = Bank::where('name', $request->bank)->first();
                BankUser::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'user_id' => $user->id,
                        'bank_id' => $bank->id,
                    ]
                );

                SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);
                $link = config('app.bank_url') . '/' . $bank->url . '/' . encrypt($user->id) . '/reset-password';
                SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $link]);
            }

            DB::commit();

            DB::table('user_changes')->where('user_id', $userId)->delete();

            return response()->json(['message' => 'User changes approved successfully'], 200);

        } catch (\Throwable $th) {
            DB::rollback();

            return response()->json(['message' => 'An error occurred while updating the user: ' . $th->getMessage()], 500);
        }
    }

    public function rejectUserChanges(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $userId = $request->user_id;

        $latestChanges = DB::table('user_changes')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($latestChanges->isEmpty()) {
            return response()->json(['message' => 'No pending changes found for this user'], 404);
        }

        DB::beginTransaction();

        try {
            DB::table('user_changes')->where('user_id', $userId)->delete();

            DB::commit();

            return response()->json(['message' => 'User changes rejected successfully'], 200);

        } catch (\Throwable $th) {
            DB::rollback();

            return response()->json(['message' => 'An error occurred while rejecting the user changes: ' . $th->getMessage()], 500);
        }
    }

    public function getAssociatedUser()
    {
        $roleId = PermissionData::where('RoleTypeName', 'Bank')->pluck('id');

        $users = User::whereIn('id', $roleId)->get();

        return response()->json(AssociationContactResource::collection($users));

    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Successfully logged out'], 200);
    }

    public function AdminverifyOtp(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'otp' => 'required|digits:6',
        ]);

        $user = User::where('email', decrypt($request->token))->first();

        if (!$user) {
            return response()->json([
                'errors' => ['email' => ['User not found.']],
            ], 422);
        }

        $otpRecord = Otp::where('user_id', $user->id)
            ->where('otp', $request->otp)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'errors' => ['otp' => ['The OTP is Invalid or Expired.']],
            ], 422);
        }

        $otpRecord->delete();

        $token = $user->createToken('authToken')->plainTextToken;

        $abilityRules = $user->abilityRules ?? [
            [
                'action' => 'manage',
                'subject' => 'all',
            ],
        ];

        $user->makeHidden(['password', 'remember_token']);
        $userDetails = $user->toArray();
        $userDetails['abilityRules'] = $abilityRules;
        $userDetails['role'] = 'admin';
        $userDetails['avatar'] = "https://lms.amaniaccess.com/assets/images/amani-logo.png";
        $userDetails['username'] = str_replace(' ', '', $user->name);
        $userDetails['accepted_terms'] = $user->accepted_terms;

        ActivityHelper::logAdminActivity([
            'subject_type' => 'UserAction',
            'subject_id' => $user->id,
            'stage' => 'Login',
            'section' => 'Login Section',
            'pipeline_id' => null,
            'user_id' => $user->id,
            'description' => $user->name . " logged in at " . now(),
            'properties' => $abilityRules,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'url' => config('app.crm_url').'/login',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissions = [
            [
                'action' => 'view',
                'subject' => 'dashboard',
            ],
        ];

        Artisan::call('permission:cache-reset');

        foreach ($user->getAllPermissions() as $permission) {
            $permissions[] = [
                'action' => 'manage',
                'subject' => $permission->name,
            ];
        }

        // Dashboard
        $dashboards = [];
        $crm_permissions = AccessRightGroup::whereHas('targetRole', function ($q) {
                $q->whereHas('roleType', function ($q) {
                    $q->where('name', 'CRM');
                });
            })
            ->where('name', '!=', 'View Reports')
            ->pluck('name');

        $bank_permissions = AccessRightGroup::whereHas('targetRole', function ($q) {
                $q->whereHas('roleType', function ($q) {
                    $q->where('name', 'Admin');
                });
            })
            ->where('name', '!=', 'View Reports')
            ->pluck('name');

        $crm_permissions = collect($bank_permissions)->intersect($crm_permissions)->toArray();

        $admin_permissions = collect($bank_permissions)->diff(collect($crm_permissions))->toArray();

        if ($user->hasAnyPermission(collect($admin_permissions)->toArray())) {
            array_push($dashboards, 'admin');
        }

        if ($user->hasAnyPermission(collect($crm_permissions)->toArray())) {
            array_push($dashboards, 'crm');
        }

        return response()->json([
            'accessToken' => $token,
            'userData' => $userDetails,
            'permissions' => $permissions,
            'userAbilityRules' => $abilityRules,
            'dashboards' => $dashboards
        ], 200);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'otp' => 'required|digits:6',
        ]);

        $email = decrypt($request->token);

        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'errors' => ['email' => ['Invalid Token. Please try again.']],
            ], 422);
        }

        $otpRecord = Otp::where('user_id', $user->id)
            ->where('otp', $request->otp)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'errors' => ['otp' => ['The OTP is Invalid or Expired.']],
            ], 422);
        }

        $otpRecord->delete();

        $user->update([
            'last_login' => now()->format('Y-m-d')
        ]);

        $token = $user->createToken('authToken')->plainTextToken;

        $abilityRules = $user->abilityRules ?? [
            [
                'action' => 'manage',
                'subject' => 'all',
            ],
        ];

        $user->makeHidden(['password', 'remember_token']);

        $userDetails = $user->toArray();

        $userDetails['abilityRules'] = $abilityRules;

        $userDetails['role'] = 'admin';

        $userDetails['username'] = str_replace(' ', '', $user->name);

        ActivityHelper::logCrmActivity([
            'subject_type' => 'UserAction',
            'subject_id' => $user->id,
            'stage' => 'Login',
            'section' => 'Login Section',
            'pipeline_id' => null,
            'user_id' => $user->id,
            'description' => $user->name . " logged in at " . now(),
            'properties' => $abilityRules,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'url' => config('app.crm_url').'/login',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissions = [
            [
                'action' => 'view',
                'subject' => 'dashboard',
            ],
        ];

        foreach ($user->getAllPermissions() as $permission) {
            $permissions[] = [
                'action' => 'manage',
                'subject' => $permission->name,
            ];
        }

        return response()->json([
            'accessToken' => $token,
            'userData' => $userDetails,
            'permissions' => $permissions,
            'userAbilityRules' => $permissions,
        ], 200);
    }

    public function generateAndSendOtp($user, $email)
    {
        try {
            // if ($email !== 'admin@yofinvoice.com' && $email !== 'adm@yofinvoice.com') {
            //     $otp = mt_rand(100000, 999999);
            // } else {
            // }
            $otp = 123456; // For testing purposes, you can change this to a fixed value.

            Otp::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'otp' => $otp,
                    'expires_at' => Carbon::now()->addMinutes(2),
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to create or update OTP record: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to generate OTP. Please try again later.',
            ], 500);
        }

        try {
            SendOtpEmail::dispatchAfterResponse($email, $otp);
        } catch (\Exception $e) {
            Log::error('Failed to send OTP email: ' . $e->getMessage());
        }

        $phone_number = $user->phone_number;
        if (substr($phone_number, 0, 2) == '07') {
            $phone_number = '+254' . substr($phone_number, 1);
        }

        try {
            SendOtpSms::dispatchAfterResponse($phone_number, "Your Verification OTP is $otp. Valid for 2 mins.");
        } catch (\Exception $e) {
            Log::error("Failed to send OTP SMS to $phone_number: " . $e->getMessage());
        }

        return response()->json([
            'message' => 'OTP sent successfully. Please check your email or SMS.',
        ]);
    }

    public function AdminLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(
                [
                    'errors' => [
                        'email' => ['Account with email not found']
                    ]
                ], 422);
        }

        $bank_user = BankUser::where('user_id', $user->id)->first();
        $company_user = CompanyUser::where('user_id', $user->id)->first();
        $crm_user = $user->module === 'CRM' ? true : false;

        if ($bank_user || $company_user || $crm_user) {
            return response()->json([
                'errors' => [
                    'email' => ['Invalid User']
                ]
            ], 422);
        }

        if (!$user) {
            return response()->json([
                'errors' => [
                    'email' => ['Account with this email Not Found.'],
                ],
            ], 422);
        }

        if (!$user->is_active) {
            return response()->json([
                'errors' => [
                    'email' => ['Your account is not active. Please contact the administrator.'],
                ],
            ], 422);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'errors' => [
                    'password' => ['The provided credentials are incorrect.'],
                ],
            ], 422);
        }

        // Check if the password has expired
        if ($user->password_expiry && $user->password_expiry->isPast()) {
            return response()->json([
                'errors' => [
                    'password' => ['Your password has expired. Please reset your password to continue.'],
                ],
            ], 422);
        }

        $this->generateAndSendOtp($user, $request->email);

        return response()->json([
            'message' => 'OTP sent to your email.',
            'token' => encrypt($user->email),
        ], 200);
    }

    public function CrmLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)
        ->where('module', 'CRM')
        ->first();

        if (!$user) {
            return response()->json([
                'errors' => [
                    'email' => ['Account with this email Not Found.'],
                ],
            ], 422);
        }

        if (!$user->is_active) {
            return response()->json([
                'errors' => [
                    'email' => ['Your account is not active. Please contact the administrator.'],
                ],
            ], 422);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'errors' => [
                    'password' => ['The provided credentials are incorrect.'],
                ],
            ], 422);
        }

        // Check if the password has expired
        if ($user->password_expiry && $user->password_expiry->isPast()) {
            return response()->json([
                'errors' => [
                    'password' => ['Your password has expired. Please reset your password to continue.'],
                ],
            ], 422);
        }

        $this->generateAndSendOtp($user, $request->email);

        return response()->json([
            'message' => 'OTP sent to your email.',
            'token' => encrypt($user->email),
        ], 200);
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $token = Str::random(60);

        PasswordReset::updateOrCreate(
            ['email' => $request->email],
            [
                'token' => $token,
                'created_at' => Carbon::now(),
            ]
        );

        if ($user->module == 'CRM') {
            SendMail::dispatchAfterResponse($request->email, 'ResetPasswordMail', ['token' => $token]);
        } else {
            SendMail::dispatchAfterResponse($request->email, 'AdminResetPasswordMail', ['token' => $token]);
        }

        return response()->json(['message' => 'Reset password link sent to your email.'], 200);
    }

    public function adminSendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['message' => 'Account with Email not found.'], 404);
        }

        $token = Str::random(60);

        PasswordReset::updateOrCreate(
            ['email' => $request->email],
            [
                'token' => $token,
                'created_at' => Carbon::now(),
            ]
        );

        SendMail::dispatchAfterResponse($request->email, 'AdminResetPasswordMail', ['token' => $token]);

        return response()->json(['message' => 'Reset password link sent to your email.'], 200);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);

        $passwordReset = PasswordReset::where('token', $request->token)
            ->where('email', $request->email)
            ->first();

        if (!$passwordReset) {
            return response()->json(['message' => 'This password reset token is invalid.'], 400);
        }

        if (Carbon::parse($passwordReset->created_at)->addMinutes(60)->isPast()) {
            $passwordReset->delete();
            return response()->json(['message' => 'This password reset token is expired.'], 400);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        $passwordReset->delete();

        return response()->json(['message' => 'Password has been reset successfully.'], 200);
    }

    public function resetPasswordV2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required'],
            'password' => ['required', 'min:8'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 400);
        }

        $passwordReset = PasswordReset::where('token', $request->token)->first();

        if (!$passwordReset) {
            return response()->json(['message' => 'Invalid token'], 400);
        }

        if ($passwordReset->created_at->addMinutes(config('auth.passwords.users.expire'))->isPast()) {
            $passwordReset->delete();
            return response()->json(['message' => 'Token has expired'], 400);
        }

        $user = User::where('email', $passwordReset->email)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $user->password = Hash::make($request->password);
        $user->password_expiry = now()->addMonth();
        $user->save();

        $passwordReset->delete();

        return response()->json(['message' => 'Password reset successfully'], 200);
    }

    public function resendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required',
        ]);

        $email = decrypt($request->email);

        $user = User::where('email', $email)
            ->first();

        if (!$user) {
            return response()->json([
                'errors' => [
                    'email' => ['The email address is not registered.'],
                ],
            ], 422);
        }

        $this->generateAndSendOtp($user, $email);

        return response()->json([
            'message' => 'OTP resent to your email.',
        ], 200);
    }

    public function getUserDetails(Request $request)
    {
        // $user = Auth::user();

        return response()->json([
            'data' => Auth::user(),
        ], 200);
    }

    public function updateUserDetails(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'User not authenticated'], 401);
        }

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone_number' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
        ]);

        $user->update($validatedData);

        // Save avatar
        if ($request->hasFile('avatar')) {
            $avatar = $request->file('avatar');
            $avatarPath = pathinfo($avatar->store('avatars', 'public'), PATHINFO_BASENAME);
            $user->update([
                'avatar' => $avatarPath
            ]);
            $user->save();
        }

        EmailConfiguration::updateOrCreate([
            'user_id' => $user->id,
        ], [
            'signature' => $request->signature
        ]);

        return response()->json([
            'message' => 'User details updated successfully',
            'user' => $user
        ], 200);
    }

    public function changePassword(Request $request)
    {
        $validatedData = $request->validate([
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'User not authenticated'], 401);
        }

        if (!Hash::check($validatedData['old_password'], $user->password)) {
            return response()->json(['message' => 'The old password is incorrect'], 400);
        }

        $user->password = Hash::make($validatedData['new_password']);
        $user->save();

        return response()->json(['message' => 'Password updated successfully'], 200);
    }
}




