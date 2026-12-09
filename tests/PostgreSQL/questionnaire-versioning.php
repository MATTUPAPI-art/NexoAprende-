<?php

declare(strict_types=1);

use App\Http\Controllers\QuestionnaireAssignmentController;
use App\Http\Controllers\QuestionnaireResponseController;
use App\Http\Controllers\ActivityAssignmentController;
use App\Http\Controllers\ActivityResultController;
use App\Http\Controllers\ProfessionalAccessController;
use App\Http\Controllers\ProfessionalPhotoController;
use App\Http\Controllers\ProfessionalProfileController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\QuestionnaireImageController;
use App\Http\Controllers\QuestionnaireQuestionController;
use App\Models\Questionnaire;
use App\Models\ActivityAssignment;
use App\Models\ProfessionalProfile;
use App\Models\QuestionnaireAssignment;
use App\Models\QuestionnaireVersion;
use App\Models\User;
use App\Services\QuestionnairePublishing;
use App\Services\QuestionnaireAnswers;
use App\Services\QuestionnaireImageService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function verify(bool $condition, string $failure): void
{
    if (!$condition) {
        throw new RuntimeException($failure);
    }
}

function connectToLab(string $schema): void
{
    verify(getenv('LUMINA_PG_DATABASE') === 'lumina_testing', 'Confirma LUMINA_PG_DATABASE=lumina_testing.');
    verify($schema === 'public' || preg_match('/^lumina_check_[0-9a-f]{16}$/D', $schema) === 1, 'Esquema de prueba inválido.');
    $port = filter_var(getenv('LUMINA_PG_PORT'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $user = getenv('LUMINA_PG_USER');
    $password = getenv('LUMINA_PG_PASSWORD');
    verify($port !== false && $user !== false && $user !== '' && $password !== false && $password !== '', 'Faltan variables de la conexión de prueba.');
    config([
        'app.env' => 'testing',
        'cache.default' => 'array',
        'session.driver' => 'array',
        'filesystems.disks.local' => [
            'driver' => 'local',
            'root' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'lumina-versioning-media'.DIRECTORY_SEPARATOR.$schema,
            'throw' => true,
        ],
        'database.default' => 'lumina_lab',
        'database.connections.lumina_lab' => [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'port' => $port,
            'database' => 'lumina_testing',
            'username' => $user,
            'password' => $password,
            'charset' => 'utf8',
            'search_path' => $schema,
        ],
    ]);
    DB::purge('lumina_lab');
    $identity = DB::selectOne('SELECT current_database() AS database, current_schema() AS schema');
    verify($identity->database === 'lumina_testing' && $identity->schema === $schema, 'La base o el esquema efectivos no coinciden.');
    DB::statement("SET statement_timeout = '12s'");
    DB::statement("SET lock_timeout = '9s'");
}

function migrateLab(array $paths): void
{
    $exit = Artisan::call('migrate', ['--database' => 'lumina_lab', '--path' => $paths, '--force' => true]);
    verify($exit === 0, 'Falló migrate en el esquema aislado.');
}

function fixture(string $label, bool $assigned = false): array
{
    $owner = User::factory()->professional()->create();
    $profile = $owner->professionalProfile()->create(['specialty' => 'Apoyo ficticio', 'license_number' => 'TEST-'.$owner->id]);
    $draft = $profile->questionnaires()->create([
        'title' => 'Prueba '.$label,
        'is_active' => true,
        'visibility' => $assigned ? Questionnaire::VISIBILITY_ASSIGNED : Questionnaire::VISIBILITY_PRIVATE,
    ]);
    $question = $draft->questions()->create(['question_text' => 'Pregunta ficticia', 'question_type' => 'written', 'position' => 1]);
    $child = User::factory()->tutor()->create()->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);
    $child->professionals()->attach($profile->id);

    return [$owner, $draft, $question->fresh(), $child];
}

function commandFor(string $action, User $owner, Questionnaire $draft, array $arguments = []): array
{
    return ['name' => $action, 'owner' => $owner->id, 'draft' => $draft->id, 'arguments' => $arguments];
}

function publicationRequest(Questionnaire $draft): array
{
    $draft = $draft->fresh()->load('questions.options');
    return ['manifest' => $draft->draftManifest(), 'lifecycle' => $draft->publicationRevision($draft->latestPublication())];
}

function assignmentRequest(Questionnaire $draft, int $childId): array
{
    return ['child_profile_id' => $childId, 'publication_revision' => publicationRequest($draft)['lifecycle']];
}

function perform(array $command): array
{
    ['name' => $name, 'owner' => $owner, 'draft' => $id, 'arguments' => $arguments] = $command;
    $draft = Questionnaire::findOrFail($id);
    $request = Request::create('/', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], json_encode($arguments, JSON_THROW_ON_ERROR));
    $request->setUserResolver(fn () => User::findOrFail($owner));
    try {
        $publishing = app(QuestionnairePublishing::class);
        return match ($name) {
            'publish' => (function () use ($publishing, $draft, $owner, $arguments): array {
                [$version, $created] = $publishing->publish($draft, $owner, $arguments['manifest'], $arguments['lifecycle']);
                return ['status' => $created ? 201 : 200, 'version' => $version->id];
            })(),
            'archive' => ['status' => 200, 'revision' => $publishing->archive($draft, $arguments['lifecycle'])],
            'assign' => ['status' => app(QuestionnaireAssignmentController::class)->store($request, $id)->getStatusCode()],
            'metadata' => ['status' => app(QuestionnaireController::class)->update($request, $id)->getStatusCode()],
            'question' => ['status' => app(QuestionnaireQuestionController::class)->update($request, $id, $arguments['question'])->getStatusCode()],
            'reorder' => ['status' => app(QuestionnaireQuestionController::class)->reorder($request, $id)->getStatusCode()],
            'remove-image' => ['status' => app(QuestionnaireImageController::class)->destroy($request, $id, $arguments['question'])->getStatusCode()],
            'submit' => ['status' => app(QuestionnaireResponseController::class)->store($request, $arguments['assignment'], app(QuestionnaireAnswers::class))->getStatusCode()],
            'revoke' => ['status' => app(ProfessionalAccessController::class)->destroy($request, $arguments['child_profile_id'], $draft->professional_profile_id)->getStatusCode()],
            'assign-activity' => ['status' => app(ActivityAssignmentController::class)->store($request, $arguments['child_profile_id'])->getStatusCode()],
            'activity-result' => ['status' => app(ActivityResultController::class)->store($request)->getStatusCode()],
            'withdraw-activity' => ['status' => app(ActivityAssignmentController::class)->withdraw($request, $arguments['child_profile_id'], $arguments['activity_assignment_id'])->getStatusCode()],
            'authorize' => ['status' => app(ProfessionalAccessController::class)->store($request, $arguments['child_profile_id'])->getStatusCode()],
            'update-credentials' => ['status' => app(ProfessionalProfileController::class)->update($request)->getStatusCode()],
            'review-credentials' => ['status' => Artisan::call('professional:verification', $arguments) === 0 ? 200 : 409],
            'game-step' => ['status' => app(\App\Http\Controllers\EducationalGameController::class)
                ->step($request, $arguments['child_profile_id'], $arguments['attempt'])->getStatusCode()],
            'accept-autonomy' => (function () use ($owner, $arguments): array {
                app(\App\Services\StudentAutonomy::class)->decide(User::findOrFail($owner), $arguments['transfer'], 'accept');
                return ['status' => 200];
            })(),
        };
    } catch (ValidationException $error) {
        return ['status' => 422, 'fields' => array_keys($error->errors())];
    } catch (ModelNotFoundException $error) {
        return ['status' => 404];
    } catch (HttpResponseException $error) {
        return ['status' => $error->getResponse()->getStatusCode()];
    } catch (HttpExceptionInterface $error) {
        return ['status' => $error->getStatusCode()];
    }
}

function race(string $schema, string $label, array $first, array $second, array $statuses, ?array $consent = null, ?Closure $gate = null): array
{
    $pipes = [];
    $worker = proc_open([PHP_BINARY, __FILE__, '--worker', $schema], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    verify(is_resource($worker), 'No se pudo iniciar el segundo proceso.');
    try {
        DB::beginTransaction();
        if ($gate !== null) {
            $gate();
        } elseif ($consent === null) {
            Questionnaire::findOrFail($first['draft'])->lockForMutation();
        } else {
            if ($first['name'] === 'activity-result' || $second['name'] === 'activity-result') {
                \App\Models\ChildProfile::query()->lock('for no key update')->findOrFail($consent[1]);
            }
            ActivityAssignment::ensureConsent($consent[0], $consent[1], true);
        }
        fwrite($pipes[0], json_encode($second, JSON_THROW_ON_ERROR));
        fclose($pipes[0]);
        $pid = filter_var(trim((string) fgets($pipes[1])), FILTER_VALIDATE_INT);
        verify($pid !== false, 'El segundo proceso no confirmó su sesión PostgreSQL.');
        $deadline = microtime(true) + 5;
        do {
            DB::selectOne('SELECT pg_stat_clear_snapshot()');
            $wait = DB::selectOne("SELECT CASE WHEN pg_backend_pid() = ANY(pg_blocking_pids(?))
                AND wait_event_type = 'Lock' AND lower(query) LIKE '%for%update%' THEN 1 ELSE 0 END AS confirmed
                FROM pg_stat_activity WHERE pid = ?", [$pid, $pid]);
            if ((int) ($wait->confirmed ?? 0) === 1) {
                break;
            }
            usleep(20000);
        } while (microtime(true) < $deadline);
        verify((int) ($wait->confirmed ?? 0) === 1, 'Sin espera de bloqueo observada para '.$label);
        $left = perform($first);
        verify($left['status'] === $statuses[0], 'Primer resultado inesperado para '.$label);
        DB::commit();
        $right = json_decode((string) fgets($pipes[1]), true, flags: JSON_THROW_ON_ERROR);
        verify(($right['status'] ?? null) === $statuses[1], 'Segundo resultado inesperado para '.$label.': '.json_encode($right));
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        proc_close($worker);
    }
    echo 'APROBADO · '.$label." · espera observada en pg_blocking_pids\n";
    return [$left, $right];
}

function expectSqlState(array|string $state, callable $operation): void
{
    try {
        $operation();
    } catch (QueryException $error) {
        $actual = $error->errorInfo[0] ?? $error->getCode();
        verify(in_array($actual, (array) $state, true), 'SQLSTATE inesperado en la restricción de integridad: '.$actual);
        return;
    }
    throw new RuntimeException('PostgreSQL aceptó una operación incompatible.');
}

try {
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (($argv[1] ?? null) === '--worker') {
        connectToLab($argv[2] ?? '');
        echo DB::selectOne('SELECT pg_backend_pid() AS pid')->pid."\n";
        flush();
        $command = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
        echo json_encode(perform($command), JSON_THROW_ON_ERROR)."\n";
        exit(0);
    }

    connectToLab('public');
    $existing = DB::selectOne("SELECT count(*) AS total FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
        WHERE c.relkind IN ('r', 'p', 'f', 'v', 'm') AND n.nspname NOT IN ('pg_catalog','information_schema')
        AND n.nspname NOT LIKE 'pg_toast%' AND n.nspname !~ '^lumina_check_[0-9a-f]{16}$'");
    verify((int) $existing->total === 0, 'La base contiene objetos ajenos al ensayo. Se requieren una base y un esquema dedicados.');
    $schema = 'lumina_check_'.bin2hex(random_bytes(8));
    DB::statement('CREATE SCHEMA '.$schema);
    connectToLab($schema);
    echo 'Base efectiva: lumina_testing · PostgreSQL '.DB::selectOne('SHOW server_version')->server_version.' · esquema '.$schema."\n";

    $versionPath = 'database/migrations/2026_11_30_220104_create_questionnaire_versions.php';
    $predecessors = array_values(array_filter(glob('database/migrations/*.php'), fn ($path) => strcmp($path, $versionPath) < 0));
    verify(count($predecessors) === 17, 'Cambió el conjunto de migraciones anterior a 1.5.');
    migrateLab($predecessors);
    [, $legacy, , $legacyChild] = fixture('histórica', true);
    $assignment = $legacy->assignments()->create([
        'child_profile_id' => $legacyChild->id,
        'assigned_at' => '2026-01-10 11:00:00',
        'completed_at' => '2026-01-11 11:00:00',
    ]);
    migrateLab([$versionPath]);
    verify(Questionnaire::versioningAvailable() && $assignment->fresh()->questionnaire_version_id === null, 'El esquema alteró la asignación antigua.');
    $publishing = app(QuestionnairePublishing::class);
    $expected = $publishing->fingerprint($legacy->fresh()->load('questions.options'));
    verify(Artisan::call('questionnaires:transition', ['questionnaire' => (string) $legacy->id]) === 0
        && $assignment->fresh()->questionnaire_version_id === null, 'La inspección de transición escribió datos.');
    $transition = ['questionnaire' => (string) $legacy->id, '--apply' => true];
    verify(Artisan::call('questionnaires:transition', $transition + ['--expected' => str_repeat('0', 64)]) === 1
        && $assignment->fresh()->questionnaire_version_id === null, 'Se aceptó una captura obsoleta.');
    verify(Artisan::call('questionnaires:transition', $transition + ['--expected' => $expected]) === 0, 'La transición no pudo vincular la captura.');
    verify($publishing->transitionLegacyAssignments($legacy, $expected) === 0, 'El reintento de transición duplicó la captura.');
    $captured = $assignment->fresh();
    verify($captured->version?->origin === QuestionnaireVersion::LEGACY_ASSIGNMENT && $captured->version->published_at === null
        && $captured->assigned_at->format('Y-m-d H:i:s') === '2026-01-10 11:00:00'
        && $captured->completed_at->format('Y-m-d H:i:s') === '2026-01-11 11:00:00', 'La transición alteró procedencia o fechas.');
    echo "APROBADO · 17 migraciones previas, migración 1.5 y transición de una asignación preexistente\n";

    [$owner, $draft, , $child] = fixture('publicar y asignar', true);
    expectSqlState('23503', fn () => $draft->assignments()->create([
        'child_profile_id' => $child->id, 'questionnaire_version_id' => $captured->version->id, 'assigned_at' => now(),
    ]));
    expectSqlState(['23001', '23503'], fn () => DB::table('questionnaires')->where('id', $legacy->id)->delete());
    $duplicate = (array) DB::table('questionnaire_versions')->where('id', $captured->version->id)->first();
    unset($duplicate['id']);
    expectSqlState('23505', fn () => DB::table('questionnaire_versions')->insert($duplicate));
    echo "APROBADO · vínculo del mismo cuestionario, historial protegido y numeración única\n";

    [$publication] = race($schema, 'publicar → intentar asignar sin confirmar versión', commandFor('publish', $owner, $draft, publicationRequest($draft)),
        commandFor('assign', $owner, $draft, ['child_profile_id' => $child->id]), [201, 409]);
    verify($draft->assignments()->count() === 0
        && perform(commandFor('assign', $owner, $draft, assignmentRequest($draft, $child->id)))['status'] === 302, 'Falló la confirmación de la publicación vigente.');
    verify($draft->assignments()->sole()->questionnaire_version_id === $publication['version'], 'La asignación quedó vinculada a otra versión.');

    [$owner, $draft] = fixture('doble publicación');
    $publish = commandFor('publish', $owner, $draft, publicationRequest($draft));
    [$left, $right] = race($schema, 'publicar → repetir publicación', $publish, $publish, [201, 200]);
    verify($left['version'] === $right['version'] && $draft->versions()->count() === 1, 'Una publicación concurrente creó copias.');

    [$owner, $draft] = fixture('editar encabezado');
    $publish = commandFor('publish', $owner, $draft, publicationRequest($draft));
    $edit = commandFor('metadata', $owner, $draft, ['revision' => $draft->metadataRevision(), 'title' => 'Encabezado actualizado', 'is_active' => true]);
    race($schema, 'editar encabezado → publicar revisión anterior', $edit, $publish, [200, 409]);
    verify($draft->versions()->count() === 0, 'Se publicó contenido desactualizado.');

    [$owner, $draft, $question] = fixture('editar pregunta');
    $edit = commandFor('question', $owner, $draft, ['question' => $question->id, 'revision' => $question->editorRevision(),
        'question_text' => 'Pregunta editada después', 'question_type' => 'written', 'options' => []]);
    race($schema, 'publicar → editar pregunta', commandFor('publish', $owner, $draft, publicationRequest($draft)), $edit, [201, 200]);
    verify($draft->latestPublication()->snapshot['questions'][0]['text'] === 'Pregunta ficticia'
        && $question->fresh()->question_text === 'Pregunta editada después', 'La edición alteró el snapshot.');

    [$owner, $draft, $question, $child] = fixture('archivar y asignar', true);
    verify(perform(commandFor('publish', $owner, $draft, publicationRequest($draft)))['status'] === 201, 'No se preparó la publicación.');
    $archive = commandFor('archive', $owner, $draft, publicationRequest($draft));
    $assign = commandFor('assign', $owner, $draft, ['child_profile_id' => $child->id]);
    [, $right] = race($schema, 'archivar → asignar', $archive, $assign, [200, 422]);
    verify($right['fields'] === ['child_profile_id'] && $draft->assignments()->count() === 0, 'Se asignó después del archivo.');

    [$owner, $draft, , $child] = fixture('asignar y archivar', true);
    verify(perform(commandFor('publish', $owner, $draft, publicationRequest($draft)))['status'] === 201, 'No se preparó la publicación.');
    $assign = commandFor('assign', $owner, $draft, assignmentRequest($draft, $child->id));
    $archive = commandFor('archive', $owner, $draft, publicationRequest($draft));
    race($schema, 'asignar → archivar', $assign, $archive, [302, 200]);
    verify($draft->fresh()->archived_at !== null && $draft->assignments()->sole()->questionnaire_version_id === $draft->latestPublication()->id,
        'El archivo no conservó la asignación concurrente.');

    [$owner, $draft, $question, $child] = fixture('asignar y editar', true);
    verify(perform(commandFor('publish', $owner, $draft, publicationRequest($draft)))['status'] === 201, 'No se preparó la publicación.');
    $assign = commandFor('assign', $owner, $draft, assignmentRequest($draft, $child->id));
    $edit = commandFor('question', $owner, $draft, ['question' => $question->id, 'revision' => $question->editorRevision(),
        'question_text' => 'Cambio bloqueado', 'question_type' => 'written', 'options' => []]);
    [, $right] = race($schema, 'asignar → editar pregunta', $assign, $edit, [302, 422]);
    verify($right['fields'] === ['questionnaire'] && $question->fresh()->question_text === 'Pregunta ficticia', 'Cambió una pregunta asignada.');

    [$owner, $draft, $question] = fixture('reordenar');
    $next = $draft->questions()->create(['question_text' => 'Segunda pregunta ficticia', 'question_type' => 'written', 'position' => 2]);
    $order = commandFor('reorder', $owner, $draft, ['ids' => [$next->id, $question->id], 'structure_revision' => $draft->editorStructure()['revision']]);
    race($schema, 'reordenar → publicar orden anterior', $order, commandFor('publish', $owner, $draft, publicationRequest($draft)), [200, 409]);
    verify($draft->editorStructure()['ids'] === [$next->id, $question->id], 'No se preservó el nuevo orden.');

    [$owner, $draft, $question] = fixture('retirar imagen');
    $asset = 'questionnaires/images/'.Str::uuid().'.webp';
    $image = imagecreatetruecolor(2, 2);
    ob_start();
    imagewebp($image);
    $bytes = ob_get_clean();
    Storage::disk('local')->put($asset, $bytes);
    $question->update(['image_path' => $asset]);
    $remove = commandFor('remove-image', $owner, $draft, ['question' => $question->id, 'revision' => $question->editorRevision()]);
    race($schema, 'publicar → retirar imagen del borrador', commandFor('publish', $owner, $draft, publicationRequest($draft)), $remove, [201, 200]);
    $copy = $draft->latestPublication()->image_paths['q-'.$question->id];
    verify($question->fresh()->image_path === null && Storage::disk('local')->missing($asset)
        && $copy !== $asset && Storage::disk('local')->get($copy) === $bytes, 'Se perdió la imagen histórica.');

    $beforeProfiles = ProfessionalProfile::count();
    $blockMigrations = glob('database/migrations/2026_12_01_13000*.php');
    verify(count($blockMigrations) === 3, 'Faltan migraciones del Bloque 03.');
    migrateLab($blockMigrations);
    verify(QuestionnaireAssignment::responsesAvailable() && ActivityAssignment::available() && ProfessionalProfile::identityAvailable()
        && ProfessionalProfile::whereNotNull('public_id')->distinct()->count('public_id') === $beforeProfiles,
        'El Bloque 03 no conservó los perfiles existentes con códigos únicos.');
    echo "APROBADO · tres migraciones del Bloque 03 y generación de identificadores en perfiles preexistentes\n";

    [$owner, $draft, $question, $child] = fixture('respuesta duplicada', true);
    verify(perform(commandFor('publish', $owner, $draft, publicationRequest($draft)))['status'] === 201, 'Faltó la publicación.');
    verify(perform(commandFor('assign', $owner, $draft, assignmentRequest($draft, $child->id)))['status'] === 302, 'Faltó la asignación.');
    $assignment = $draft->assignments()->sole();
    $submit = commandFor('submit', $child->user, $draft, ['assignment' => $assignment->id, 'answers' => [$question->id => 'Respuesta ficticia']]);
    race($schema, 'responder → reintentar la misma respuesta', $submit, $submit, [302, 302]);
    verify($assignment->response()->count() === 1 && $assignment->fresh()->isCompleted(), 'Se duplicó o perdió la respuesta.');

    [$owner, $draft, $question, $child] = fixture('revocar antes de responder', true);
    verify(perform(commandFor('publish', $owner, $draft, publicationRequest($draft)))['status'] === 201, 'Faltó la publicación.');
    verify(perform(commandFor('assign', $owner, $draft, assignmentRequest($draft, $child->id)))['status'] === 302, 'Faltó la asignación.');
    $assignment = $draft->assignments()->sole();
    $submit = commandFor('submit', $child->user, $draft, ['assignment' => $assignment->id, 'answers' => [$question->id => 'Respuesta ficticia']]);
    $revoke = commandFor('revoke', $child->user, $draft, ['child_profile_id' => $child->id]);
    race($schema, 'revocar consentimiento → responder', $revoke, $submit, [302, 404], [$draft->professional_profile_id, $child->id]);
    verify($assignment->response()->count() === 0, 'La revocación no impidió el envío concurrente.');

    [$owner, $draft, , $child] = fixture('asignación de actividad');
    $assignActivity = commandFor('assign-activity', $owner, $draft, ['child_profile_id' => $child->id, 'activity_code' => 'attention-dogs']);
    race($schema, 'asignar actividad → repetir asignación', $assignActivity, $assignActivity, [302, 302], [$draft->professional_profile_id, $child->id]);
    $activity = ActivityAssignment::where('child_profile_id', $child->id)->sole();
    $activityResult = commandFor('activity-result', $child->user, $draft, [
        'child_profile_id' => $child->id, 'activity_assignment_id' => $activity->id, 'activity_code' => 'attention-dogs',
        'correct_answers' => 3, 'errors' => 1, 'duration_seconds' => 30, 'level' => 1,
    ]);
    race($schema, 'guardar resultado → repetir resultado', $activityResult, $activityResult, [201, 200], [$draft->professional_profile_id, $child->id]);
    verify($activity->fresh()->wasCompleted() && $child->activityResults()->count() === 1, 'Se duplicó o perdió el resultado.');

    verify(perform($assignActivity)['status'] === 302, 'No se preparó la segunda asignación.');
    $pending = ActivityAssignment::where('child_profile_id', $child->id)->whereNull('completed_at')->sole();
    $withdraw = commandFor('withdraw-activity', $owner, $draft, ['child_profile_id' => $child->id, 'activity_assignment_id' => $pending->id]);
    $finish = $activityResult;
    $finish['arguments']['activity_assignment_id'] = $pending->id;
    race($schema, 'retirar actividad → finalizar', $withdraw, $finish, [302, 404], [$draft->professional_profile_id, $child->id]);
    verify($pending->fresh()->withdrawn_at !== null && !$pending->fresh()->wasCompleted() && $child->activityResults()->count() === 1,
        'Se guardó un resultado para una actividad retirada.');

    verify(perform($assignActivity)['status'] === 302, 'No se preparó la tercera asignación.');
    $pending = ActivityAssignment::where('child_profile_id', $child->id)->whereNull('completed_at')->whereNull('withdrawn_at')->sole();
    $withdraw['arguments']['activity_assignment_id'] = $pending->id;
    $finish['arguments']['activity_assignment_id'] = $pending->id;
    race($schema, 'finalizar actividad → retirar', $finish, $withdraw, [201, 409], [$draft->professional_profile_id, $child->id]);
    verify($pending->fresh()->withdrawn_at === null && $pending->fresh()->wasCompleted() && $child->activityResults()->count() === 2,
        'El retiro afectó a una actividad completada.');

    $professional = $owner->professionalProfile()->firstOrFail();
    $credentialGate = fn () => ProfessionalProfile::query()->lockForUpdate()->findOrFail($professional->id);
    $professional->forceFill(['verification_requested_at' => now()])->save();
    $review = commandFor('review-credentials', $owner, $draft, [
        'publicId' => $professional->public_id, '--decision' => 'approve', '--expected' => $professional->fresh()->verificationRevision(),
    ]);
    $editCredentials = commandFor('update-credentials', $owner, $draft, [
        'specialty' => 'Área ficticia revisada', 'license_number' => 'TEST-NUEVA', 'years_experience' => 3,
    ]);
    race($schema, 'cambiar credenciales → aprobar solicitud anterior', $editCredentials, $review, [302, 409], gate: $credentialGate);
    verify(!$professional->fresh()->verified && $professional->fresh()->verification_requested_at === null, 'Se aprobaron credenciales distintas de las revisadas.');

    $professional->refresh()->forceFill(['verification_requested_at' => now()])->save();
    $review['arguments']['--expected'] = $professional->fresh()->verificationRevision();
    $editCredentials['arguments']['license_number'] = 'TEST-POSTERIOR';
    race($schema, 'aprobar credenciales → cambiar matrícula', $review, $editCredentials, [200, 302], gate: $credentialGate);
    verify(!$professional->fresh()->verified && $professional->fresh()->verification_reviewed_at === null, 'El cambio conservó la aprobación anterior.');

    $childGate = fn () => $child->newQuery()->lock('for no key update')->findOrFail($child->id);
    migrateLab(['database/migrations/2026_12_02_100001_add_scoped_professional_consents.php']);
    // Availability checks the suspension column and the professional's private photo before acquiring the profile lock.
    migrateLab(['database/migrations/2026_12_07_140004_add_administration_controls.php']);
    $photo = Request::create('/', 'POST', [], [], [
        'image' => UploadedFile::fake()->image('perfil-ficticio.jpg', 40, 40),
    ]);
    $photo->setUserResolver(fn () => $owner);
    app(ProfessionalPhotoController::class)->store($photo, app(QuestionnaireImageService::class));
    $authorize = commandFor('authorize', $child->user, $draft, [
        'child_profile_id' => $child->id, 'public_id' => $professional->public_id, 'consent' => 1, 'allow_progress' => 1,
    ]);
    $revoke = commandFor('revoke', $child->user, $draft, ['child_profile_id' => $child->id]);
    race($schema, 'revocar vínculo → solicitar consentimiento nuevo', $revoke, $authorize, [302, 302], gate: $childGate);
    $pending = fn () => \App\Models\ProfessionalConsent::where('child_profile_id', $child->id)
        ->where('professional_profile_id', $professional->id)->where('status', 'pending')->count();
    verify($pending() === 1 && !$child->professionals()->whereKey($professional->id)->exists(), 'La solicitud debe esperar aceptación.');
    perform($revoke);
    race($schema, 'solicitar consentimiento nuevo → revocar', $authorize, $revoke, [302, 302], gate: $childGate);
    verify($pending() === 0 && !$child->professionals()->whereKey($professional->id)->exists(), 'La revocación no retiró la solicitud concurrente.');

    [$owner, $draft, , $child] = fixture('versión visible en asignaciones', true);
    verify(perform(commandFor('publish', $owner, $draft, publicationRequest($draft)))['status'] === 201, 'Faltó la primera publicación.');
    $expected = $draft->fresh()->publicationRevision($draft->latestPublication());
    $draft->update(['description' => 'Contenido ficticio de la segunda versión']);
    $assignOld = commandFor('assign', $owner, $draft, ['child_profile_id' => $child->id, 'publication_revision' => $expected]);
    race($schema, 'publicar versión nueva → asignar mediante formulario antiguo',
        commandFor('publish', $owner, $draft, publicationRequest($draft)), $assignOld, [201, 409]);
    verify($draft->assignments()->count() === 0 && $draft->latestPublication()->number === 2, 'Se asignó otra versión desde el formulario antiguo.');

    if (in_array('--account-security', $argv, true) || in_array('--platform', $argv, true)) {
        $accountsBefore = User::count();
        migrateLab(['database/migrations/2026_12_01_140001_add_two_factor_columns_to_users.php']);
        verify(User::supportsTwoFactor() && User::count() === $accountsBefore && User::whereNotNull('two_factor_secret')->count() === 0,
            'La migración de MFA modificó cuentas existentes.');
        echo "APROBADO · migración de MFA nullable aplicada sobre cuentas ficticias sin activación automática\n";
    }
    if (in_array('--family', $argv, true) || in_array('--platform', $argv, true)) {
        $profilesBefore = \App\Models\ChildProfile::count();
        migrateLab(['database/migrations/2026_12_02_100002_add_weekly_activity_routines.php']);
        verify(\App\Models\ChildProfile::supportsRoutines() && \App\Models\ChildProfile::count() === $profilesBefore
            && \App\Models\ChildProfile::whereNotNull('routine_activity')->count() === 0,
            'La migración de rutinas modificó los perfiles existentes.');
        echo "APROBADO · las migraciones familiares preservan los perfiles y permiten consentimiento por alcance\n";
    }
    if (in_array('--platform', $argv, true)) {
        $profilesBefore = \App\Models\ChildProfile::count();
        $accountsBefore = User::count();
        migrateLab(glob('database/migrations/2026_12_07_14000*.php'));
        verify(DB::table('migrations')->count() === 28 && \App\Models\ChildProfile::count() === $profilesBefore
            && User::count() === $accountsBefore && User::whereNotNull('suspended_at')->count() === 0
            && \App\Models\ChildProfile::whereNotNull('autonomous_at')->count() === 0,
            'Las migraciones nuevas modificaron el acceso heredado.');

        [$owner, $draft, , $child] = fixture('partida y titularidad', true);
        $tutor = $child->user;
        $child->update(['age' => 18]);
        $cards = app(\App\Services\EducationalLevels::class)->build('attention-dogs', 1, 'adolescente', 42)['cards'];
        $run = new \App\Models\EducationalGameAttempt;
        $run->forceFill(['child_profile_id' => $child->id, 'game' => 'attention-dogs', 'level' => 1,
            'stage' => 'adolescente', 'version' => 1, 'cards' => $cards, 'step' => 3, 'correct' => 3])->save();
        $step = commandFor('game-step', $tutor, $draft, ['child_profile_id' => $child->id, 'attempt' => $run->id,
            'step' => 3, 'action' => 'answer', 'choice' => $cards[3]['answer']]);
        $profileGate = fn () => \App\Models\ChildProfile::lockOwned($child->id, $tutor->id);
        race($schema, 'finalizar nivel → repetir última respuesta', $step, $step, [302, 302], gate: $profileGate);
        verify($child->activityResults()->count() === 1 && $run->fresh()->finished_at, 'El reintento duplicó resultados.');

        $recipient = User::factory()->tutor()->create();
        $autonomy = app(\App\Services\StudentAutonomy::class);
        $autonomy->offer($child->id, $recipient->id);
        $transfer = DB::table('student_autonomy_transfers')->where('child_profile_id', $child->id)->value('id');
        $autonomy->decide($tutor, $transfer, 'confirm');
        race($schema, 'transferir perfil → escritura del tutor anterior', commandFor('accept-autonomy', $recipient, $draft, ['transfer' => $transfer]),
            $step, [200, 404], gate: $profileGate);
        verify($child->fresh()->user_id === $recipient->id && $child->professionals()->count() === 0
            && $child->activityResults()->count() === 1, 'La transferencia no preservó el historial o conservó permisos antiguos.');
        echo "APROBADO · 28 migraciones y compatibilidad de accesos de la plataforma\n";
    }
} catch (Throwable $failure) {
    $detail = $failure instanceof RuntimeException && get_class($failure) === RuntimeException::class
        ? ': '.$failure->getMessage() : '';
    fwrite(STDERR, 'Ensayo detenido. '.get_class($failure).' ('.$failure->getCode().')'.$detail."\n");
    exit(1);
}
