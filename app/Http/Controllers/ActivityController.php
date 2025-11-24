<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityHelper;
use Illuminate\Http\Request;
use App\Models\Activity;
use App\Models\Interaction;

use Illuminate\Support\Str;

class ActivityController extends Controller
{
    public function getRecentActivities()
    {
        $activities = Activity::orderBy('created_at', 'desc')
                              ->where('stage', '!=', 'Login')
                              ->take(3)
                              ->get();

        return response()->json(['data' => $activities]);
    }

    public function getPerPipelineRecentActivities($id)
    {
        $activities = Activity::orderBy('created_at', 'asc')
                              ->where('stage', '!=', 'Login')
                              ->where('pipeline_id', $id)
                              ->where('module', 'CRM')
                              ->get();

        return response()->json(['data' => $activities]);
    }

    public function getRecentInteractions()
    {
        $activities = Interaction::orderBy('created_at', 'desc')
                              ->where('stage', '!=', 'Login')
                              ->take(3)
                              ->get()
                              ->map(function($interaction) {
                                  $interaction->description = Str::limit($interaction->description, 40);
                                  return $interaction;
                              });

        return response()->json(['data' => $activities]);
    }

    public function getRecentPerPipelineInteractions($id)
    {
        $activities = Interaction::orderBy('created_at', 'desc')
                              ->where('stage', '!=', 'Login')
                              ->where('pipeline_id', $id)
                              ->take(3)
                              ->get()
                              ->map(function($interaction) {
                                  $interaction->description = Str::limit($interaction->description, 40);
                                  return $interaction;
                              });

        return response()->json(['data' => $activities]);
    }

    // public function getRecentActivities($pipeline_id)
    // {
    //     $activities = Activity::where('pipeline_id', $pipeline_id)
    //                           ->orderBy('created_at', 'desc')
    //                           ->take(3)
    //                           ->get();

    //     return response()->json(['data' => $activities]);
    // }
}
