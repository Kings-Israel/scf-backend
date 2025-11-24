<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function index()
    {
        try {
            $notifications = Notification::where('type', 'crm')
                ->where('isSeen' , 'false')
                ->orderBy('created_at', 'desc')
                ->take(4)
                ->get()
                ->map(function ($notification) {
                    // Calculate time difference
                    $createdAt = \Carbon\Carbon::parse($notification->created_at);
                    $now = \Carbon\Carbon::now();
                    $diffInDays = $createdAt->diffInDays($now);

                    // Format the time string based on the difference
                    $time = $diffInDays === 0 ? 'Today' : ($diffInDays === 1 ? 'Yesterday' : $createdAt->format('d M'));

                    return [
                        'id' => $notification->id,
                        'title' => $notification->title,
                        'subtitle' => $notification->subtitle,
                        'img' => $notification->img,
                        'color' => $notification->color,
                        'isSeen' =>  $notification->isSeen,
                        'time' => $time,
                    ];
                });

            return response()->json($notifications);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to fetch notifications'], 500);
        }
    }


    public function Aindex()
    {
        try {
            $notifications = Notification::where('type', 'admin')
                ->where('isSeen' , 'false')
                ->orderBy('created_at', 'desc')
                ->take(4)
                ->get()
                ->map(function ($notification) {
                    // Calculate time difference
                    $createdAt = \Carbon\Carbon::parse($notification->created_at);
                    $now = \Carbon\Carbon::now();
                    $diffInDays = $createdAt->diffInDays($now);

                    // Format the time string based on the difference
                    $time = $diffInDays === 0 ? 'Today' : ($diffInDays === 1 ? 'Yesterday' : $createdAt->format('d M'));

                    return [
                        'id' => $notification->id,
                        'title' => $notification->title,
                        'subtitle' => $notification->subtitle,
                        'img' => $notification->img,
                        'color' => $notification->color,
                        'isSeen' =>  $notification->isSeen,
                        'time' => $time,
                    ];
                });

            return response()->json($notifications);
        } catch (\Exception $e) {
            info($e);
            return response()->json(['error' => 'Failed to fetch notifications'], 500);
        }
    }



    public function markAsRead($id)
    {
        $notification = Notification::find($id);
        if ($notification) {
            $notification->update(['read' => true]);
            return response()->json(['message' => 'Notification marked as read.']);
        }
        return response()->json(['message' => 'Notification not found.'], 404);
    }


    public function AllNotifications(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Notification::where('type', 'crm')->where('isSeen' , 'false');

        if (!is_null($searchQuery)) {
            $query->where(function ($subQuery) use ($searchQuery) {
                $subQuery->where('title', 'like', '%' . $searchQuery . '%')
                         ->orWhere('subtitle', 'like', '%' . $searchQuery . '%');
            });
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        $notifications = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $formattedNotifications = $notifications->getCollection()->map(function ($notification) {
            $notification->formatted_created_at = $notification->formatted_created_at;
            return $notification;
        });

        $response = [
            'data' => $formattedNotifications,
            'total' => $notifications->total(),
            'currentPage' => $notifications->currentPage(),
            'lastPage' => $notifications->lastPage(),
        ];

        return response()->json($response);
    }



    public function AllAdminNotifications(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 25);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Notification::where('type', 'admin')->where('isSeen' , 'false');

        if (!is_null($searchQuery)) {
            $query->where(function ($subQuery) use ($searchQuery) {
                $subQuery->where('title', 'like', '%' . $searchQuery . '%')
                         ->orWhere('subtitle', 'like', '%' . $searchQuery . '%');
            });
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        $notifications = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $formattedNotifications = $notifications->getCollection()->map(function ($notification) {
            $notification->formatted_created_at = $notification->formatted_created_at;
            return $notification;
        });

        $response = [
            'data' => $formattedNotifications,
            'total' => $notifications->total(),
            'currentPage' => $notifications->currentPage(),
            'lastPage' => $notifications->lastPage(),
        ];

        return response()->json($response);
    }

    public function markAllAdminNotificationsAsRead()
    {
        $notifications = Notification::where('type', 'admin')->where('isSeen' , 'false')->get();

        foreach ($notifications as $notification) {
            $notification->update([
                'isSeen' => 'true'
            ]);
        }

        return response()->json(['message' => 'All Notifications cleared']);
    }

    public function markAllCrmNotificationsAsRead()
    {
        $notifications = Notification::where('type', 'crm')->where('isSeen' , 'false')->get();

        foreach ($notifications as $notification) {
            $notification->update([
                'isSeen' => 'true'
            ]);
        }

        return response()->json(['message' => 'All Notifications cleared']);
    }

    public function NotificationmarkRead(Request $request)
    {
        try {
            $notificationIds = $request->input('notificationIds', []);
            Notification::whereIn('id', $notificationIds)->update(['isSeen' => 'true']);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update notifications'], 500);
        }
    }

    public function SinglemarkAsRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|exists:notification,id',
        ]);

        $notification = Notification::find($validated['id']);
        $notification->isSeen = 'true';
        $notification->save();

        return response()->json(['message' => 'Notification marked as read.']);
    }

    public function NotificationmarkUnread(Request $request)
    {
        try {
            $notificationIds = $request->input('notificationIds', []);
            Notification::whereIn('id', $notificationIds)->update(['isSeen' => 'false']);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update notifications'], 500);
        }
    }



}
