@extends('auth.layout')
@section('title', 'Salir del modo supervisado')
@section('content')
<style>
    .exit-wrap {
        min-height: 100vh;
        display: flex; align-items: center; justify-content: center;
        padding: 2rem 1.25rem;
        background: linear-gradient(160deg, #cde8df 0%, #F7F6F0 70%);
    }
    .exit-card {
        background: #fff;
        border-radius: 1.5rem;
        padding: 2.25rem 2rem 2rem;
        max-width: 420px; width: 100%;
        box-shadow: 0 12px 40px rgba(23,37,34,.12);
        text-align: center;
    }
    .exit-foxy {
        display: block; margin: 0 auto 1rem;
    }
    .exit-card h1 {
        font-size: 1.35rem; font-weight: 800;
        margin: 0 0 .5rem; color: #25342F;
    }
    .exit-card p {
        color: #53635b; font-size: .95rem;
        margin: 0 0 1.5rem; line-height: 1.6;
    }
    .exit-field { text-align: left; margin-bottom: 1rem; }
    .exit-field label {
        display: block; font-size: .82rem; font-weight: 700;
        color: #25342F; margin-bottom: .35rem;
    }
    .exit-field input {
        width: 100%; padding: .65rem .9rem;
        border: 1.5px solid #D7DED4; border-radius: .65rem;
        font-family: inherit; font-size: 1rem;
        transition: border-color .15s;
    }
    .exit-field input:focus { outline: none; border-color: #176B5B; }
    .exit-error {
        font-size: .85rem; color: #b42318;
        margin: .25rem 0 0; display: block;
    }
    .exit-actions { display: grid; gap: .6rem; margin-top: .5rem; }
    .exit-btn {
        display: flex; align-items: center; justify-content: center;
        padding: .75rem 1.25rem; border-radius: .75rem;
        font-family: inherit; font-size: .95rem; font-weight: 700;
        cursor: pointer; border: none; text-decoration: none;
        transition: all .18s;
    }
    .exit-btn--leave { background: #172522; color: #fff; }
    .exit-btn--leave:hover { background: #0d1614; }
    .exit-btn--back {
        background: transparent; color: #176B5B;
        border: 1.5px solid #c8dbd4;
    }
    .exit-btn--back:hover { background: #e6f4ef; }
</style>
<div class="exit-wrap">
    <div class="exit-card">
        @php $foxyImg = \App\Services\LuminaAssets::path('foxy', 'book'); @endphp
        @if ($foxyImg)
            <img class="exit-foxy" src="{{ asset($foxyImg) }}" alt="" width="72" height="90">
        @endif
        <h1>Salir del modo supervisado</h1>
        <p>Introduce la contraseña del tutor para volver al panel familiar.</p>
        <form method="POST" action="{{ route('student.leave') }}">
            @csrf
            <div class="exit-field">
                <label for="tutor-password">Contraseña del tutor</label>
                <input id="tutor-password" name="password" type="password"
                    autocomplete="current-password" required autofocus
                    @error('password') aria-invalid="true" aria-describedby="exit-pwd-error" @enderror>
                @error('password')
                    <span class="exit-error" id="exit-pwd-error" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <div class="exit-actions">
                <button class="exit-btn exit-btn--leave" type="submit">Volver al panel familiar</button>
                <a class="exit-btn exit-btn--back" href="{{ route('student.supervised') }}">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
