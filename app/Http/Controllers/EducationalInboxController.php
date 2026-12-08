<?php

namespace App\Http\Controllers;

use App\Services\EducationalInbox;
use Illuminate\Http\Request;

class EducationalInboxController extends Controller
{
    public function index(Request $request, EducationalInbox $inbox)
    {
        $this->authorizeInbox($request);
        [$events, $query] = $inbox->sync($request->user());
        $unread = (clone $query)->whereNull('read_at')->count();
        $notifications = $query->orderByDesc('occurred_at')->orderByDesc('id')->simplePaginate(15);

        return view('notifications.index', compact('events', 'notifications', 'unread'));
    }

    public function open(Request $request, EducationalInbox $inbox, int $notification)
    {
        $this->authorizeInbox($request);
        [$events, $query] = $inbox->sync($request->user());
        $record = (clone $query)->where('id', $notification)->first();
        abort_unless($record, 404);
        $query->where('id', $notification)->whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->to($events->get($record->event_key)['url']);
    }

    public function markAll(Request $request, EducationalInbox $inbox)
    {
        $this->authorizeInbox($request);
        [, $query] = $inbox->sync($request->user());
        $query->whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->route('notifications.index');
    }

    private function authorizeInbox(Request $request): void
    {
        abort_unless(EducationalInbox::available() && ($request->user()->isTutor() || $request->user()->isProfessional()), 404);
    }
}
