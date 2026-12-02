@extends('auth.layout')

@section('title', 'Confirma tu contraseña')

@section('content')
    <main class="card">
        <a class="brand" href="{{ route('inicio') }}">Lúmina</a>
        <h1>Confirma tu contraseña</h1>
        <p>Confirma que eres tú para continuar con los ajustes de seguridad.</p>
        <form action="{{ route('password.confirm.store') }}" method="POST">
            @csrf
            <div class="field">
                <label for="confirm-current-password">Contraseña actual</label>
                <input id="confirm-current-password" type="password" name="password" autocomplete="current-password"
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="confirm-password-error" @endif required>
                @error('password') <p class="field-error" role="alert" id="confirm-password-error">{{ $message }}</p> @enderror
            </div>
            <button class="button button-primary" type="submit">Confirmar</button>
        </form>
        <a class="back-link" href="{{ route('account.security') }}">Volver a Seguridad</a>
    </main>
@endsection
