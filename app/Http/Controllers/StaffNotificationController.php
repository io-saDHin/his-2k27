<?php

namespace App\Http\Controllers;

use App\Models\StaffNotification;
use Illuminate\Support\Facades\Auth;

class StaffNotificationController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $notifications = StaffNotification::with('user:id,name')
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
            ->latest()->paginate(25);
        $unread = StaffNotification::where(fn ($q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
            ->whereNull('read_at')->count();

        return view('notifications.index', compact('notifications', 'unread'));
    }

    public function read(StaffNotification $notification)
    {
        abort_unless($notification->user_id === null || $notification->user_id === Auth::id(), 403);
        if ($notification->link && ! $notification->read_at) {
            $notification->update(['read_at' => now()]);

            return redirect($notification->link);
        }
        $notification->update(['read_at' => now()]);

        return back();
    }

    public function readAll()
    {
        StaffNotification::where(fn ($q) => $q->where('user_id', Auth::id())->orWhereNull('user_id'))
            ->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked read.');
    }
}
