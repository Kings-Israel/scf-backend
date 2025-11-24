<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModuleChangesController extends Controller
{
    public function getChanges()
    {
        try {
            $changes = [
                'Companies' => [
                    'content' => DB::table('company_changes')->count(),
                    'class' => 'bg-error',
                ],
                'Programs' => [
                    'content' => DB::table('program_changes')->count(),
                    'class' => 'bg-error',
                ],
                'User Management' => [
                    'content' => DB::table('user_changes')->count(),
                    'class' => 'bg-error',
                ],
                'Banks' => [
                    'content' => DB::table('banks')
                        ->whereNotNull('current_reason')
                        ->where('approval_status', '!=', 'rejected')
                        ->count(),
                    'class' => 'bg-error',
                ],
            ];

            return response()->json([
                'success' => true,
                'data' => $changes,
            ], 200);
        } catch (\Exception $e) {
            info($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch module changes',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
