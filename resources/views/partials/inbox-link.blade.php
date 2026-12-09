@if (\App\Services\EducationalInbox::available())
    @php
        $unread = app(\App\Services\EducationalInbox::class)->unreadCounts(auth()->user());
        $unreadNotices = $unread['notifications'];
    @endphp
    <a class="nav-link" href="{{ route('notifications.index') }}" data-unread-message-threads="{{ $unread['message_threads'] }}">Notificaciones{{ $unreadNotices ? " ($unreadNotices)" : '' }}</a>
@endif
