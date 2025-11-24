<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $per_page = $request->query('itemsPerPage');
        $search = $request->query('q');
        $status = $request->query('status');
        $due_date = $request->query('due_date');
        $priority = $request->query('priority');

        $tasks = TaskResource::collection(Task::with('user')
            ->when($search && $search != '', function ($q) use ($search) {
                $q->where('title', 'LIKE', '%' . $search . '%');
            })
            ->when($status && $status != '', function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($due_date && $due_date != '', function ($q) use ($due_date) {
                $q->whereDate('due_date', $due_date);
            })
            ->when($priority && $priority != '', function ($q) use ($priority) {
                $q->where('priority', $priority);
            })
            ->latest()
            ->paginate($per_page))
            ->response()
            ->getData();

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required'],
            'dueDate' => ['required'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 422);
        }

        if ($request->has('assigned_to') && $request->assigned_to != null) {
            $task = Task::create([
                'user_id' => $request->assigned_to,
                'title' => $request->title,
                'due_date' => Carbon::parse($request->dueDate)->format('Y-m-d'),
                'priority' => $request->priority,
                'status' => $request->status,
                'type' => $request->type,
                'description' => $request->description
            ]);
        } else {
            $task = auth()->user()->tasks()->create([
                'title' => $request->title,
                'due_date' => Carbon::parse($request->dueDate)->format('Y-m-d'),
                'priority' => $request->priority,
                'status' => $request->status,
                'type' => $request->type,
                'description' => $request->description
            ]);
        }


        return response()->json(['message' => 'Task created successfully', 'data' => $task], 201);
    }

    public function update(Request $request, Task $task)
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required'],
            'dueDate' => ['required'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 422);
        }

        if ($request->has('assigned_to') && $request->assigned_to != null) {
            $task->update([
                'title' => $request->title,
                'due_date' => Carbon::parse($request->dueDate)->format('Y-m-d'),
                'priority' => $request->priority,
                'status' => $request->status,
                'type' => $request->type,
                'description' => $request->description,
                'user_id' => $request->assigned_to
            ]);
        } else {
            $task->update([
                'title' => $request->title,
                'due_date' => Carbon::parse($request->dueDate)->format('Y-m-d'),
                'priority' => $request->priority,
                'status' => $request->status,
                'type' => $request->type,
                'description' => $request->description
            ]);
        }

        return response()->json(['message' => 'Task updated successfully', 'data' => $task], 200);
    }

    public function show(Task $task)
    {
        return response()->json(['data' => new TaskResource($task)], 200);
    }

    // Close Task
    public function close(Task $task)
    {
        $task->update(['status' => 'closed']);

        return response()->json(['message' => 'Task closed successfully', 'data' => $task], 200);
    }

    public function destroy(Task $task)
    {
        $task->delete();

        return response()->json(['message' => 'Task deleted successfully', 'data' => $task], 200);
    }

    public function getUsers()
    {
        $users = User::whereIn('module', ['CRM', 'Admin', NULL])
            ->whereHas('roles', function ($query) {
                $query->whereHas('permissions', function ($query) {
                    $query->where('name', 'View Tasks');
                });
            })
            ->where('id', '!=', auth()->id())
            ->select('id', 'name', 'email')
            ->get();

        return response()->json(['data' => $users], 200);
    }
}
