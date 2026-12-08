@extends('auth.layout')
@section('title', 'Notificaciones')
@section('content')
<main class="security-layout">
    <h1>Notificaciones</h1>
    <p>{{ $unread }} sin leer.</p>
    @if ($unread)
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <button class="button-secondary">Marcar todas como leídas</button>
        </form>
    @endif
    <ul>
        @forelse ($notifications as $notification)
            <li class="card">
                <p>{{ $events[$notification->event_key]['label'] }} · {{ $notification->read_at ? 'Leída' : 'Sin leer' }}</p>
                <p>{{ \Illuminate\Support\Carbon::parse($notification->occurred_at)->format('d/m/Y') }}</p>
                <form method="POST" action="{{ route('notifications.open', $notification->id) }}">@csrf
                    <button class="button-secondary">Abrir {{ mb_strtolower($events[$notification->event_key]['label']) }}</button>
                </form>
            </li>
        @empty
            <li>Tu bandeja está al día.</li>
        @endforelse
    </ul>
    @include('partials.family-pagination', ['pages' => $notifications])
    <p><a href="{{ route('dashboard') }}">Volver al panel</a></p>
</main>
@endsection
