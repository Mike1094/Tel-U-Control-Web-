<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Models\ParkingViolation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function poll()
    {
        $userId = Auth::id();

        $unreadCount = NotificationLog::where('user_id', $userId)
            ->where('is_read', false)
            ->count();

        $notifications = NotificationLog::where('user_id', $userId)
            ->latest()
            ->take(10)
            ->get()
            ->map(function (NotificationLog $log) {
                $url = route('dashboard');
                if ($log->notifiable_type === ParkingViolation::class && $log->notifiable_id) {
                    $url = route('parking-violations.show', $log->notifiable_id);
                }

                return [
                    'id' => $log->id,
                    'type' => $log->type,
                    'title' => $log->title,
                    'message' => $log->message,
                    'is_read' => $log->is_read,
                    'time_ago' => $log->created_at->diffForHumans(),
                    'url' => $url,
                ];
            });

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(Request $request, NotificationLog $notificationLog)
    {
        if ($notificationLog->user_id !== Auth::id()) {
            abort(403);
        }

        $notificationLog->update(['is_read' => true]);

        $targetUrl = route('dashboard');
        if ($notificationLog->notifiable_type === ParkingViolation::class && $notificationLog->notifiable_id) {
            $targetUrl = route('parking-violations.show', $notificationLog->notifiable_id);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect_url' => $targetUrl,
            ]);
        }

        return redirect($targetUrl);
    }

    public function markAllAsRead(Request $request)
    {
        NotificationLog::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
