<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityHelper;
use App\Http\Resources\RecentActivityTimelineDashboardResource;
use App\Http\Resources\Schedule\AllFollowUpsResource;
use App\Http\Resources\Schedule\GuestListUIResource;
use App\Models\Pipeline;
use App\Models\Schedule;
use App\Models\Interaction;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class ScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q', '');
        $searchStatus = $request->query('status', '');
        $calendar = $request->query('calendar', '');
        $query = Schedule::query();

        // Type check with strict comparison
        if ($searchQuery !== '') {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->search('%' . $searchQuery . '%');
        }
        if ($searchStatus !== '') {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where('status', 'LIKE', '%' . $searchStatus . '%');
        }
        if ($calendar !== '') {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where('calendar', 'LIKE', '%' . $calendar . '%');
        }

        // Order by the most recent
        $query->orderBy('created_at', 'desc');

        if (auth()->check() && auth()->user()->module !== 'CRM') {
            $query->with('pipeline.user');
        }

        return response()->json([
            'data' => AllFollowUpsResource::collection($query->get()),
        ]);
    }


    public function getGuestList()
    {
        return response()->json([
            'data' => GuestListUIResource::collection(Pipeline::all()),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $props = $request->input('extendedProps');
        $title = $request->input('title');
        $pipeline = Pipeline::find($request->pipelineId);

        if (!$title) {
            $title = $pipeline->company ? $pipeline->company : $pipeline->name;
        }

        $event = Schedule::create([
            'title' => $title,
            'pipeline_id' => $pipeline->id,
            'start' => $request->input('start') ? Carbon::parse($request->input('start'))->format('Y-m-d H:i:s') : now(),
            'end' => $request->has('end') && !empty($request->end) ? Carbon::parse($request->input('end'))->format('Y-m-d H:i:s') : null,
            'allDay' => $request->input('allDay'),
            'url' => $request->input('url') ? $request->input('url') : NULL,
            'calendar' => $props['calendar'] ? $props['calendar'] : NULL,
            'extendedProps' => $props,
        ]);

        if ($event) {
            ActivityHelper::logCrmActivity([
                'subject_type' => "Event Creation",
                'stage' => "Schedule",
                'section' => "Calender Section",
                'pipeline_id' => $event->id,
                'user_id' => $request->user()->id,
                'description' => "Created a new event with title {$event->title}.",
                'properties' => $event,
                'ip_address' => $request->ip(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'url' => config('app.crm_url') . '/schedule/events',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Event Creation",
                'stage' => "Schedule",
                'section' => "Calender Section",
                'pipeline_id' => $event->id,
                'user_id' => $request->user()->id,
                'description' => "Created a new event with title {$event->title}.",
                'properties' => $event,
                'ip_address' => $request->ip(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'url' => config('app.crm_url') . '/schedule/events',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'message' => 'Event created successfully',
                'event' => $event
            ], 201);
        }

        return response()->json([
            "message" => "An error occurred",
        ], 500);
    }

    public function getRecentActivityDashboard()
    {
        return response()->json([
            'data' => RecentActivityTimelineDashboardResource::collection(Schedule::orderBy('id', 'desc')->limit(1)->get()),
        ]);
    }

    public function getSixMonthSchedule()
    {
        $monthlyCounts = [];
        $stages = ['Physical Meetings', 'Online Meetings'];

        // Adjust the loop to iterate over the last 6 months only
        for ($i = 0; $i <= 5; $i++) {
            $month = Carbon::now()->subMonths($i);
            foreach ($stages as $stage) {
                $count = Schedule::where('calendar', $stage)
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->count();
                $key = strtolower(str_replace(' ', '_', $stage));
                $monthlyCounts[$key][] = $count + 20 ?? 0 + 2;
            }
        }
        return response()->json($monthlyCounts);
    }

    public function getScheduleCount()
    {
        return response()->json([
            'count' => Schedule::count(),
        ]);
    }

    public function getWeeklyCollectionMeeting()
    {
        $weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        $hoursPerWeekday = Schedule::query()
            ->select([
                DB::raw('DAYNAME(start) as weekday'),
                DB::raw('LEAST(SUM(TIMESTAMPDIFF(HOUR, start, end)), 7) as total_hours'),
            ])
            ->whereRaw('DAYOFWEEK(start) BETWEEN 2 AND 6')
            ->groupBy(DB::raw('DAYNAME(start)'))
            ->get()
            ->pluck('total_hours', 'weekday');
        $weekdaysWithHours = collect($weekdays)->mapWithKeys(function ($weekday) use ($hoursPerWeekday) {
            return [$weekday => (int) $hoursPerWeekday->get($weekday, 0)];
        });

        return response()->json($weekdaysWithHours);

    }

    public function getScheduleCounts()
    {
        $previousPeriod = Carbon::now()->subWeek();

        // Count total interactions
        $interactionCount = Schedule::where('status', '1')->count();
        $interactionPreviousCount = Interaction::where('created_at', '>=', $previousPeriod)->count();
        $interactionChange = $interactionPreviousCount > 0 ? (($interactionCount - $interactionPreviousCount) / $interactionPreviousCount) * 100 : 0;
        $pendingInteractionsCount = Schedule::where('status', '0')->count();
        $pendingInteractionsChange = Interaction::whereDate('due_date', '>', now()->format('Y-m-d'))
            ->where('created_at', '>=', $previousPeriod)
            ->count();

        $pendingTasksCount = Task::where('status', 'Active')
            ->count();

        $pendingTasksChange = Task::where('status', 'Active')
            ->where('created_at', '>=', $previousPeriod)
            ->count();

        $completedTasksCount = Task::where('user_id', auth()->id())
            ->where('status', 'Completed')
            ->count();
        $completedTasksChange = Task::where('user_id', auth()->id())
            ->where('status', 'Completed')
            ->where('created_at', '>=', $previousPeriod)
            ->count();

        // Prepare data in the desired format
        $data = [
            [
                'icon' => 'tabler-git-fork',
                'color' => 'error',
                'title' => 'Pending Tasks',
                'value' => $pendingTasksCount,
                'change' => round($pendingTasksChange, 1),
                'isHover' => false,
                'link' => 'tasks?status=active'
            ],
            [
                'icon' => 'tabler-clock-hour-12',
                'color' => 'info',
                'title' => 'Completed Tasks',
                'value' => $completedTasksCount,
                'change' => round($completedTasksChange, 1),
                'isHover' => false,
                'link' => 'tasks?status=completed'
            ],
            [
                'icon' => 'tabler-car',
                'color' => 'primary',
                'title' => 'Completed Follow ups',
                'value' => $interactionCount,
                'change' => round($interactionChange, 1),
                'isHover' => false,
                'link' => '../calendar/followups?status=1'
            ],
            [
                'icon' => 'tabler-alert-triangle',
                'color' => 'warning',
                'title' => 'Pending Follow ups',
                'value' => $pendingInteractionsCount,
                'change' => round($pendingInteractionsChange, 1),
                'isHover' => false,
                'link' => '../calendar/followups?status=0'
            ],
        ];

        // Return the data as a JSON response
        return response()->json($data);
    }

    public function update(Request $request, $id)
    {
        $event = Schedule::find($id);
        if (!$event) {
            return response()->json([
                'message' => 'Event not found',
            ], 404);
        }

        $event->update([
            'title' => $request->input('title'),
            'start' => Carbon::parse($request->input('start'))->format('Y-m-d H:i:s'),
            'end' => Carbon::parse($request->input('end'))->format('Y-m-d H:i:s'),
            'allDay' => $request->input('allDay'),
            'url' => $request->input('url'),
            'calendar' => array_key_exists('calendar', $request->input('extendedProps')) ? $request->input('extendedProps')['calendar'] : $request->input('calendar'),
            'extendedProps' => $request->input('extendedProps'),
        ]);

        return response()->json([
            'message' => 'Event updated successfully',
            'event' => $event
        ]);
    }

    public function show($id)
    {
        $event = Schedule::find($id);
        if (!$event) {
            return response()->json([
                'message' => 'Event not found',
            ], 404);
        }

        $event->pipeline_type = $event->pipeline ? $event->pipeline->stage : 'Lead';

        return response()->json($event);
    }

    public function destroy($id)
    {
        $event = Schedule::find($id);
        if (!$event) {
            return response()->json([
                'message' => 'Event not found',
            ], 404);
        }

        $event->delete();

        return response()->json(['Schedule deleted successfully']);
    }
}
