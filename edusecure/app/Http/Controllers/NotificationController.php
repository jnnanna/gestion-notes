<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Display a listing of notifications.
     */
    public function index(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notifications = $user
            ->notifications()
            ->paginate(20);

        $stats = [
            'total' => $user->notifications()->count(),
            'non_lues' => $user->unreadNotifications()->count(),
        ];

        return view('notifications.index', compact('notifications', 'stats'));
    }

    /**
     * Display a listing of unread notifications.
     */
    public function nonLues(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notifications = $user
            ->unreadNotifications()
            ->paginate(20);

        $stats = [
            'total' => $user->notifications()->count(),
            'non_lues' => $user->unreadNotifications()->count(),
        ];

        return view('notifications.index', compact('notifications', 'stats'));
    }

    /**
     * Mark a notification as read.
     */
    public function marquerLue(string $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notification = $user
            ->notifications()
            ->findOrFail($id);

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read.
     */
    public function marquerToutesLues(): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $user
            ->unreadNotifications
            ->markAsRead();

        return redirect()
            ->back()
            ->with('success', 'Toutes les notifications ont été marquées comme lues.');
    }

    /**
     * Delete a notification.
     */
    public function destroy(string $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notification = $user
            ->notifications()
            ->findOrFail($id);

        $notification->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Delete all notifications.
     */
    public function supprimerToutes(): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $user->notifications()->delete();

        return redirect()
            ->back()
            ->with('success', 'Toutes les notifications ont été supprimées.');
    }

    /**
     * Get unread notifications count (for AJAX).
     */
    public function count(): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        return response()->json([
            'count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Get latest notifications (for dropdown/widget).
     */
    public function latest(): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notifications = $user
            ->notifications()
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => class_basename($notification->type),
                    'data' => $notification->data,
                    'read' => $notification->read_at !== null,
                    'created_at' => $notification->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }
}