@extends('auth.layout')

@section('title', 'Ayuda de Lúmina')

@section('content')
<main class="security-layout">
    <h1>Ayuda de Lúmina</h1>
    <x-foxy message="Elige un tema para consultar una orientación educativa o encontrar una opción del panel." />
    <form class="card" method="POST" action="{{ route('foxy.help') }}">
        @csrf
        <div class="field">
            <label for="scenario">Tema</label>
            <select id="scenario" name="scenario" required>
                @foreach ($situations as $key => [$label])
                    <option value="{{ $key }}" @selected(old('scenario', $scenario) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('scenario') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <button class="button-primary">Consultar</button>
    </form>
    @if ($answer)
        <div role="status"><x-foxy :message="$answer['text']" state="answer" /></div>
    @endif
    <p><a href="{{ route('dashboard') }}">Volver al panel</a></p>
</main>
@endsection
