<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Questionnaire;
use App\Models\ProfessionalProfile;
use App\Services\QuestionnairePublishing;
use Illuminate\Support\Facades\DB;

Artisan::command('lumina:demo-v57', function (\App\Services\UniversityDemoUpgrade $demo): int {
    $demo->runV57();
    $this->info('Demo V5.7 lista con las tres escenas ilustradas.');
    return 0;
})->purpose('Preparar las partidas ilustradas en el SQLite ficticio');

Artisan::command('lumina:demo-v55', function (\App\Services\UniversityDemoUpgrade $demo): int {
    $demo->runV55();
    $this->info('Demo V5.5 lista con el siguiente nivel de Sopa de letras y su reconocimiento educativo.');
    return 0;
})->purpose('Actualizar la demo ficticia conservando sus partidas y permisos');

Artisan::command('lumina:demo-v54', function (\App\Services\UniversityDemoUpgrade $demo): int {
    $demo->runV54();
    $this->info('Demo V5.4 lista: partidas, puntos y conversación ficticia.');
    return 0;
})->purpose('Ampliar el SQLite ficticio de demostración con V5.4');

Artisan::command('lumina:demo-v53', function (\App\Services\UniversityDemoUpgrade $demo): int {
    $demo->run();
    $this->info('Demo V5.3 lista: plantilla, cuestionario, avisos, revisión de niveles y resultados de partidas ficticias.');
    return 0;
})->purpose('Ampliar el SQLite ficticio de demostración sin restablecerlo');

Artisan::command('lumina:demo', function (\Database\Seeders\UniversityDemoSeeder $demo): int {
    if (!app()->environment('demo')) {
        $this->error('Este comando requiere el entorno demo aislado.');
        return 1;
    }
    $password = $this->secret('Contraseña temporal compartida por las cuatro cuentas ficticias');
    try {
        $demo->run((string) $password);
    } catch (\RuntimeException $error) {
        $this->error('No se pudo preparar la demo. Verifica la base vacía, las migraciones y la longitud de la contraseña.');
        return 1;
    }
    $this->info('Demo preparada. Configura MFA para administración y profesional desde sus sesiones.');

    return 0;
})->purpose('Preparar cuentas y perfiles ficticios en una base de demostración dedicada');

Artisan::command('admin:provision-first {account} {--verified}', function (): int {
    $id = (string) $this->argument('account');
    if (!ctype_digit($id) || !$this->option('verified') || !\Illuminate\Support\Facades\Schema::hasTable('administrative_events')) {
        $this->error('Verifica la cuenta operativa y activa el esquema antes de provisionar.');
        return 1;
    }
    $created = DB::transaction(function () use ($id): bool {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::select('select pg_advisory_xact_lock(619028014)');
        }
        $account = \App\Models\User::query()->lockForUpdate()->find($id);
        if (!$account?->isTutor() || !$account->hasVerifiedEmail() || $account->isSuspended() || $account->childProfiles()->exists()
            || $account->professionalProfile()->exists() || \App\Models\User::where('role', 'admin')->exists()) {
            return false;
        }
        $account->forceFill(['role' => 'admin', 'access_revision' => (int) $account->access_revision + 1,
            'remember_token' => \Illuminate\Support\Str::random(60)])->save();
        DB::table('administrative_events')->insert(['action' => 'admin.provision', 'subject' => 'user:'.$account->id, 'created_at' => now()]);

        return true;
    });
    $created ? $this->info('Cuenta operativa habilitada. Configura MFA en el próximo acceso.')
        : $this->error('La cuenta no es apta o ya existe un administrador.');
    return $created ? 0 : 1;
})->purpose('Provisionar la primera cuenta administrativa verificada');

Artisan::command('students:offer-autonomy {profile} {recipient} {--verified}', function (\App\Services\StudentAutonomy $autonomy): int {
    $profile = (string) $this->argument('profile');
    $recipient = (string) $this->argument('recipient');
    if (!$this->option('verified') || !ctype_digit($profile) || !ctype_digit($recipient) || !$autonomy::available()) {
        $this->error('Se requiere esquema activo y verificación de identidad, titularidad y edad por el operador.');
        return 1;
    }
    try {
        $autonomy->offer((int) $profile, (int) $recipient);
    } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
        $this->error('El perfil o la cuenta no cumple las condiciones, o existe una solicitud vigente.');
        return 1;
    }
    $this->info('Solicitud disponible para confirmación de ambas cuentas.');
    return 0;
})->purpose('Habilitar el traspaso después de comprobar la titularidad y mayoría de edad');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('professional:verification {publicId} {--decision=} {--expected=}', function (): int {
    $code = strtolower((string) $this->argument('publicId'));
    $decision = $this->option('decision');
    $expected = $this->option('expected');
    if (!ProfessionalProfile::identityAvailable() || !preg_match('/^[a-f0-9]{24}$/D', $code)
        || ($decision !== null && (!in_array($decision, ['approve', 'reject'], true)
            || !is_string($expected) || !preg_match('/^[a-f0-9]{64}$/D', $expected)))) {
        $this->error('Identificador, esquema o parámetros de verificación inválidos.');
        return 1;
    }
    return DB::transaction(function () use ($code, $decision, $expected): int {
        $profile = ProfessionalProfile::query()->where('public_id', $code)->lockForUpdate()->first();
        if (!$profile || ($decision !== null && (!$profile->verification_requested_at || !hash_equals($profile->verificationRevision(), $expected)))) {
            $this->error('No se encontró una solicitud vigente que coincida.');
            return 1;
        }
        if ($decision !== null) {
            $profile->forceFill([
                'verified' => $decision === 'approve',
                'verification_requested_at' => null,
                'verification_reviewed_at' => now(),
            ])->save();
        }
        $this->info($profile->verificationLabel());
        if ($profile->verification_requested_at) $this->line($profile->verificationRevision());
        return 0;
    });
})->purpose('Inspeccionar o resolver una solicitud después de comprobar credenciales');

Artisan::command('questionnaires:transition {questionnaire} {--apply} {--expected=}', function (QuestionnairePublishing $publishing): int {
    if (!Questionnaire::versioningAvailable()) {
        $this->error('El esquema de versiones no está disponible.');
        return 1;
    }
    $id = (string) $this->argument('questionnaire');
    $questionnaire = ctype_digit($id) ? Questionnaire::with('questions.options')->find($id) : null;
    if (!$questionnaire) {
        $this->error('El cuestionario no existe.');
        return 1;
    }
    $pending = $questionnaire->assignments()->whereNull('questionnaire_version_id')->count();
    $this->line('Asignaciones sin versión: '.$pending);
    $this->line('Huella del borrador: '.$publishing->fingerprint($questionnaire));
    if (!$this->option('apply')) {
        return 0;
    }
    $expected = $this->option('expected');
    if (!is_string($expected) || !preg_match('/^[a-f0-9]{64}$/D', $expected)) {
        $this->error('Indica la huella de una inspección revisada mediante --expected.');
        return 1;
    }
    try {
        $this->info('Asignaciones vinculadas: '.$publishing->transitionLegacyAssignments($questionnaire, $expected));
    } catch (Illuminate\Validation\ValidationException $error) {
        $this->error($error->getMessage());
        return 1;
    }
    return 0;
})->purpose('Inspeccionar o vincular explícitamente asignaciones antiguas de un cuestionario');
