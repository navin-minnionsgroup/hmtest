<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Models\NotificationLog;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('guests.view'), 403);
        $logs = NotificationLog::with(['guest'])
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->input('channel')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('template'), fn ($q) => $q->where('template', $request->input('template')))
            ->latest()->paginate(20)->withQueryString();

        return view('notifications.index', compact('logs'));
    }

    public function sendReminders(NotificationService $service): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('guests.view'), 403);
        $arrivals = $service->sendPreArrivalReminders();
        $payments = $service->sendPaymentReminders();

        return back()->with('status', "Reminders sent: {$arrivals} pre-arrival, {$payments} payment.");
    }
}
