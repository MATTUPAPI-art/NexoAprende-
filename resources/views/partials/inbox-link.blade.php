@if (\App\Services\EducationalInbox::available())
    @php
        [, $inboxQuery] = app(\App\Services\EducationalInbox::class)->sync(auth()->user());
        $unreadNotices = $inboxQuery->whereNull('read_at')->count();
    @endphp
    <a class="nav-link" href="{{ route('notifications.index') }}">Notificaciones{{ $unreadNotices ? " ($unreadNotices)" : '' }}</a>
@endif
