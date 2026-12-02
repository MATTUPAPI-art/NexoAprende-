@extends('auth.layout')

@section('title', 'Verificación en dos pasos')

@section('content')
    <main class="card">
        <a class="brand" href="{{ route('inicio') }}">Lúmina</a>
        <h1>Verificación en dos pasos</h1>
        <p>Introduce el código actual de tu aplicación de autenticación.</p>
        @error('code') <p class="field-error" role="alert" id="otp-error">{{ $message }}</p> @enderror
        @error('recovery_code') <p class="field-error" role="alert" id="recovery-error">{{ $message }}</p> @enderror
        <form action="{{ route('two-factor.login.store') }}" method="POST">
            @csrf
            <label for="two-factor-code">Código de seis dígitos</label>
            <input class="otp-field" id="two-factor-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]{6}" maxlength="6" required
                @if ($errors->has('code')) aria-invalid="true" aria-describedby="otp-error" @endif>
            <button type="submit" class="button button-primary">Verificar</button>
        </form>
        <details class="challenge-details" @if ($errors->has('recovery_code')) open @endif>
            <summary>Usar un código de recuperación</summary>
            <form action="{{ route('two-factor.login.store') }}" method="POST">
                @csrf
                <label for="recovery-code">Código de recuperación</label>
                <div class="field">
                    <input id="recovery-code" name="recovery_code" type="text" autocomplete="off" maxlength="128" required
                        @if ($errors->has('recovery_code')) aria-invalid="true" aria-describedby="recovery-error" @endif>
                </div>
                <button type="submit" class="button button-secondary">Verificar código de recuperación</button>
            </form>
        </details>
        <form method="POST" class="form-cancel" action="{{ route('account.challenge.cancel') }}">
            @csrf
            <button type="submit" class="button-secondary">Cancelar y volver al inicio de sesión</button>
        </form>
    </main>
@endsection
