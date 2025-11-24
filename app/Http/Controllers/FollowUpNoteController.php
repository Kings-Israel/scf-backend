<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateFollowUpNoteRequest;
use App\Http\Resources\FollowUpUIResource;
use App\Http\Resources\FollowUpResouce;
use App\Models\FollowUpNote;
use App\Models\Schedule;
use Illuminate\Http\Request;

class FollowUpNoteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $id = $request->input('id');
        return response()->json(FollowUpUIResource::collection(FollowUpNote::where('pipeline_id', $id)->get()));
    }

    public function indexs(Request $request)
    {
        $id = $request->input('id');

        $schedules = Schedule::with('pipeline.user')->orderBy('created_at', 'desc')->where('pipeline_id', $id)->get();

        return response()->json(FollowUpResouce::collection($schedules));
    }

    public function getspecifimeeting($id)
    {
        if (!is_numeric($id)) {
            return response()->json(['error' => 'Invalid ID format'], 400);
        }

        $schedules = Schedule::where('pipeline_id', $id)->orderBy('created_at', 'desc')->get();

        return response()->json(['data' => FollowUpResouce::collection($schedules)]);

    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->all();
        $followups = FollowUpNote::create([
            'pipeline_id' => $data['id'],
            'status' => $data['checked'] === 'done' ? '1' : '0',
            'date' => array_key_exists('date', $data) ? $data['date'] : NULL,
            'remarks' => $data['remarks'],
            'veryNextStep' => $data['veryNextStep'],
        ]);

        Schedule::where('id', $data['id'])->update([
            'status' => $data['checked'] === 'done' ? '1' : '0',
        ]
        );

        if ($followups) {
            return response()->json(['message' => 'Follow Up added successfully'], 201);
        } else {
            // Log an error message or return an error response
            return response()->json(['message' => 'Error creating an interaction'], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(FollowUpNote $followUpNote)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FollowUpNote $followUpNote)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFollowUpNoteRequest $request, FollowUpNote $followUpNote)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FollowUpNote $followUpNote)
    {
        //
    }
}
