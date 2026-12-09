@extends('questionnaires.layout')

@section('title', 'Perfil profesional')

@section('content')
<div class="professional-profile">
    <a class="button button-secondary" href="{{ route('professional.dashboard') }}">Panel profesional</a>
    <h1>Perfil profesional</h1>
    <section class="card">
        <h2>Fotografía profesional</h2>
        @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
        @if ($hasPhoto)
            <img src="{{ route('professional.profile.photo.show') }}" width="112" height="112" alt="Tu fotografía profesional" style="object-fit:cover;border-radius:50%">
        @else
            <p role="alert" style="color:#b45309;font-weight:600">Sin fotografía · no aparecerás como disponible hasta agregar una.</p>
        @endif
        <p>La fotografía es necesaria para completar el perfil y aparecer como disponible. Usa PNG, JPG o WebP de hasta 5 MB.</p>
        <form method="POST" enctype="multipart/form-data" action="{{ route('professional.profile.photo.store') }}">
            @csrf
            <label for="profile-photo">Seleccionar fotografía</label>
            <input id="profile-photo" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            <img id="profile-photo-preview" width="112" height="112" alt="Vista previa de la fotografía seleccionada" style="object-fit:cover;border-radius:50%" hidden>
            @error('image') <p role="alert">{{ $message }}</p> @enderror
            <button class="button button-secondary">{{ $hasPhoto ? 'Reemplazar fotografía' : 'Guardar fotografía' }}</button>
        </form>
        @if ($hasPhoto)
            <form method="POST" action="{{ route('professional.profile.photo.sharing') }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="share_photo" value="{{ \App\Http\Controllers\ProfessionalPhotoController::shared($professional) ? '0' : '1' }}">
                <button class="button button-secondary">{{ \App\Http\Controllers\ProfessionalPhotoController::shared($professional) ? 'Dejar de mostrar a perfiles vinculados' : 'Autorizar fotografía para perfiles vinculados' }}</button>
            </form>
            <form method="POST" action="{{ route('professional.profile.photo.destroy') }}">
                @csrf
                @method('DELETE')
                <button class="button button-secondary">Retirar mi fotografía</button>
            </form>
        @endif
    </section>
    <section class="card">
        <h2>Identificador y verificación</h2>
        <p>Comparte este identificador con el tutor para que pueda encontrar tu perfil y decidir si concede acceso.</p>
        @include('partials.public-id')
        <p class="profile-verification" data-verified="{{ $professional->verified ? 'true' : 'false' }}">{{ $professional->verificationLabel() }}</p>
        @if (!$professional->verified && !$professional->verification_requested_at)
            <form method="POST" action="{{ route('professional.profile.verification') }}">
                @csrf
                <button type="submit" class="button button-secondary">Solicitar verificación</button>
            </form>
        @endif
    </section>
    <form method="POST" action="{{ route('professional.profile.update') }}" class="card">
        @csrf
        @method('PUT')
        <h2>Información profesional</h2>
        <p>Si cambias la especialidad o la matrícula, volverás a solicitar su verificación.</p>
        <div class="profile-fields">
        @foreach (['specialty' => 'Especialidad', 'license_number' => 'Matrícula', 'years_experience' => 'Años de experiencia', 'biography' => 'Presentación'] as $key => $label)
            <div class="field">
                <label for="{{ $key }}">{{ $label }}</label>
                @if ($key === 'biography')
                    <textarea id="{{ $key }}" name="{{ $key }}" maxlength="1000"
                        @if ($errors->has($key)) aria-invalid="true" aria-describedby="{{ $key }}-error" @endif>{{ old($key, $professional->{$key}) }}</textarea>
                @else
                    <input id="{{ $key }}" name="{{ $key }}" type="{{ $key === 'years_experience' ? 'number' : 'text' }}"
                        @if ($key === 'years_experience') min="0" max="60" @else maxlength="{{ $key === 'specialty' ? 100 : 80 }}" @endif
                        value="{{ old($key, $professional->{$key}) }}" required
                        @if ($errors->has($key)) aria-invalid="true" aria-describedby="{{ $key }}-error" @endif>
                @endif
                @error($key)<p role="alert" id="{{ $key }}-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        </div>
        <div class="profile-actions"><button type="submit" class="button button-primary">Guardar cambios</button></div>
    </form>
</div>
<script>
    (() => {
        const input = document.querySelector('#profile-photo');
        const preview = document.querySelector('#profile-photo-preview');
        let localUrl;
        const clear = () => {
            if (localUrl) URL.revokeObjectURL(localUrl);
            preview.removeAttribute('src');
            preview.hidden = true;
        };
        input.addEventListener('change', () => {
            clear();
            const file = input.files[0];
            if (file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 5 * 1024 * 1024) {
                localUrl = URL.createObjectURL(file);
                preview.src = localUrl;
                preview.hidden = false;
            }
        });
        window.addEventListener('pagehide', clear);
    })();
</script>
@endsection
