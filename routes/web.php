<?php

use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ActivityResultController;
use App\Http\Controllers\ChildProfileController;
use App\Http\Controllers\ProfessionalAccessController;
use App\Http\Controllers\ProfessionalProfileController;
use App\Http\Controllers\QuestionnaireController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuestionnaireQuestionController;
use App\Http\Controllers\QuestionnairePublicationController;
use App\Http\Controllers\QuestionnaireResponseController;
use App\Http\Controllers\ActivityAssignmentController;
use App\Http\Controllers\QuestionnaireAssignmentController;
use App\Http\Controllers\QuestionnaireImageController;
use App\Http\Controllers\QuestionOptionImageController;
/*
|--------------------------------------------------------------------------
| Página pública
|--------------------------------------------------------------------------
*/

Route::view('/', 'home')
    ->name('inicio');

/*
|--------------------------------------------------------------------------
| Registro profesional
|--------------------------------------------------------------------------
*/

Route::middleware(['guest', \App\Http\Middleware\AccountProtection::class])->group(function () {
    Route::post('/acceso/cancelar-verificacion', function (\Illuminate\Http\Request $request) {
        $request->session()->forget('login');
        $request->session()->regenerate(true);

        return redirect()->route('login');
    })->name('account.challenge.cancel');

    /*
    |--------------------------------------------------------------------------
    | Registro profesional
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/registro-profesional',
        [ProfessionalProfileController::class, 'create']
    )->name('professional.register');

    Route::post(
        '/registro-profesional',
        [ProfessionalProfileController::class, 'store']
    )->middleware('throttle:5,5,professional-registration')->name('professional.register.store');

    /*
    |--------------------------------------------------------------------------
    | Autenticación con Google para padres y tutores
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/auth/google',
        [GoogleAuthController::class, 'redirect']
    )
        ->middleware('throttle:10,1,google-start')
        ->name('auth.google.redirect');

        Route::get(
    '/auth/google/profesional',
    [GoogleAuthController::class, 'redirectProfessional']
)
    ->middleware('throttle:10,1,google-start')
    ->name('auth.google.professional.redirect');

    Route::get(
        '/registro/google/completar',
        [GoogleAuthController::class, 'showCompletion']
    )->name('auth.google.complete');

    Route::post(
        '/registro/google/completar',
        [GoogleAuthController::class, 'storeCompletion']
    )
        ->middleware('throttle:5,1,google-completion')
        ->name('auth.google.complete.store');
});

Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware([\App\Http\Middleware\AccountProtection::class, 'throttle:10,1,google-callback'])
    ->name('auth.google.callback');

Route::middleware(['auth', 'verified', \App\Http\Middleware\AccountProtection::class, \App\Http\Middleware\RequirePrivilegedMfa::class.':setup'])->group(function (): void {
    Route::view('/cuenta/seguridad', 'auth.account-security', ['showFactors' => false])->name('account.security');
    Route::view('/cuenta/seguridad/verificacion', 'auth.account-security', ['showFactors' => true])
        ->middleware('password.confirm')->name('account.two-factor');
    Route::get('/cuenta/seguridad/vincular-google', [GoogleAuthController::class, 'redirectLink'])
        ->middleware(['password.confirm', 'throttle:5,1,google-link'])->name('account.google.link');
    Route::post('/cuenta/seguridad/cerrar-otras-sesiones', [\App\Http\Controllers\AccountSecurityController::class, 'closeOtherSessions'])
        ->middleware('throttle:5,5,other-sessions')->name('account.sessions.close');
});
/*
|--------------------------------------------------------------------------
| Área privada
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', \App\Http\Middleware\RequirePrivilegedMfa::class, \App\Http\Middleware\PrivatePanel::class])->group(function () {
    Route::get('/cuenta/perfil', [\App\Http\Controllers\DashboardPreferencesController::class, 'show'])->name('adult-profile.show');
    Route::put('/cuenta/perfil', [\App\Http\Controllers\DashboardPreferencesController::class, 'update'])->name('adult-profile.update');
    Route::put('/modo-supervisado/fondo', [\App\Http\Controllers\DashboardPreferencesController::class, 'student'])->name('student.background');
    Route::put('/mi-perfil/{childProfile}/fondo', [\App\Http\Controllers\DashboardPreferencesController::class, 'student'])
        ->whereNumber('childProfile')->name('student.own.background');
    Route::prefix('mensajes-educativos')->name('educational-messages.')->controller(\App\Http\Controllers\EducationalMessagingController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/perfiles/{childProfile}/{professional}', 'enable')->whereNumber(['childProfile', 'professional'])->middleware(['password.confirm', 'throttle:10,1'])->name('enable');
        Route::get('/{thread}', 'show')->whereNumber('thread')->name('show');
        Route::post('/{thread}', 'send')->whereNumber('thread')->middleware('throttle:15,1')->name('send');
        Route::delete('/{thread}', 'close')->whereNumber('thread')->name('close');
    });
    Route::prefix('notificaciones')->controller(\App\Http\Controllers\EducationalInboxController::class)->group(function (): void {
        Route::get('/', 'index')->name('notifications.index');
        Route::post('/leer-todas', 'markAll')->name('notifications.read-all');
        Route::post('/{notification}', 'open')->whereNumber('notification')->name('notifications.open');
    });
    Route::prefix('panel-profesional/plantillas')->controller(\App\Http\Controllers\ProfessionalTemplateController::class)->group(function (): void {
        Route::get('/', 'index')->name('professional.templates.index');
        Route::get('/revisar/{questionnaire}', 'review')->whereNumber('questionnaire')->name('professional.templates.review');
        Route::post('/revisar/{questionnaire}', 'publish')->whereNumber('questionnaire')->middleware('throttle:8,1,template-publish')->name('professional.templates.publish');
        Route::get('/{template}', 'show')->whereNumber('template')->name('professional.templates.show');
        Route::post('/{template}/copia', 'copy')->whereNumber('template')->middleware('throttle:10,1,template-copy')->name('professional.templates.copy');
        Route::delete('/{template}', 'withdraw')->whereNumber('template')->name('professional.templates.withdraw');
        Route::get('/{template}/medios/{asset}', 'media')->whereNumber('template')->where('asset','file-[0-9]+')->name('professional.templates.media');
    });
    Route::prefix('administracion')->middleware(\App\Http\Middleware\Administrator::class)
        ->controller(\App\Http\Controllers\AdministrationController::class)->group(function (): void {
            Route::get('/', 'index')->name('admin.dashboard');
            Route::get('/niveles', [\App\Http\Controllers\EducationalLevelAdminController::class, 'show'])->name('admin.levels');
            Route::middleware(['password.confirm', 'throttle:30,1,admin-operations'])->group(function (): void {
                Route::post('/niveles', [\App\Http\Controllers\EducationalLevelAdminController::class, 'save'])->name('admin.levels.save');
                Route::put('/cuentas/{user}', 'account')->whereNumber('user')->name('admin.account');
                Route::put('/verificaciones/{professional}', 'verify')->whereNumber('professional')->name('admin.verify');
                Route::post('/autonomia', 'offerAutonomy')->name('admin.autonomy.offer');
                Route::put('/actividades/{activity}', 'activity')->name('admin.activity');
                Route::post('/incidencias', 'incident')->name('admin.incident.open');
                Route::put('/incidencias/{incident}', 'incident')->whereNumber('incident')->name('admin.incident.close');
            });
        });
    Route::get('/panel/estado-consentimiento', function (\Illuminate\Http\Request $request) {
        return response()->json(['state' => \App\Http\Middleware\PrivatePanel::consentState(
            $request->user(), $request->attributes->get('supervised_profile')?->id,
        )]);
    })->middleware('throttle:90,1,consent-state')->name('private-consent.state');
    Route::controller(\App\Http\Controllers\SupervisedStudentController::class)->group(function (): void {
        Route::post('/perfiles/{childProfile}/modo-supervisado', 'start')->whereNumber('childProfile')->name('student.start');
        Route::get('/modo-supervisado', 'show')->name('student.supervised');
        Route::get('/modo-supervisado/salida', 'exitForm')->name('student.exit');
        Route::put('/modo-supervisado/preferencias', 'preferences')->name('student.preferences');
        Route::put('/modo-supervisado/recompensas', 'rewards')->name('student.rewards');
        Route::get('/mi-perfil/{childProfile}', 'own')->whereNumber('childProfile')->name('student.own');
        Route::put('/mi-perfil/{childProfile}/preferencias', 'preferences')->whereNumber('childProfile')->name('student.own.preferences');
        Route::put('/mi-perfil/{childProfile}/recompensas', 'rewards')->whereNumber('childProfile')->name('student.own.rewards');
        Route::post('/modo-supervisado/salir', 'leave')->middleware('throttle:5,5,student-leave')->name('student.leave');
    });
    Route::get('/autonomia', [\App\Http\Controllers\StudentAutonomyController::class, 'index'])->name('student.autonomy');
    Route::get('/ayuda', [\App\Http\Controllers\FoxyController::class, 'show'])->name('foxy.show');
    Route::post('/ayuda', [\App\Http\Controllers\FoxyController::class, 'help'])->middleware('throttle:8,1,foxy')->name('foxy.help');
    Route::post('/ayuda/conversacion', [\App\Http\Controllers\FoxyController::class, 'chat'])->middleware('throttle:6,1,foxy-chat')->block(45, 5)->name('foxy.chat');
    Route::delete('/ayuda/conversacion', [\App\Http\Controllers\FoxyController::class, 'reset'])->block(45, 5)->name('foxy.reset');
    Route::post('/ayuda/estudiante', [\App\Http\Controllers\FoxyController::class, 'student'])->middleware('throttle:12,1,foxy-student')->block(10, 5)->name('foxy.student');
    Route::controller(\App\Http\Controllers\EducationalGameController::class)->prefix('perfiles/{childProfile}/juegos')->whereNumber('childProfile')->group(function (): void {
        Route::get('/', 'index')->name('student.games.index');
        Route::post('/', 'start')->middleware('throttle:30,1,game-start')->name('student.games.start');
        Route::get('/{attempt}', 'show')->whereNumber('attempt')->name('student.games.show');
        Route::post('/{attempt}', 'step')->whereNumber('attempt')->middleware('throttle:120,1,game-step')->name('student.games.step');
    });
    Route::post('/autonomia/{transfer}', [\App\Http\Controllers\StudentAutonomyController::class, 'decide'])
        ->whereNumber('transfer')->middleware('throttle:5,5,autonomy')->name('student.autonomy.decide');
    Route::get('/perfiles/{childProfile}/rutina', [ChildProfileController::class, 'routine'])
        ->whereNumber('childProfile')->name('child-profiles.routine');
    Route::put('/perfiles/{childProfile}/rutina', [ChildProfileController::class, 'updateRoutine'])
        ->whereNumber('childProfile')->name('child-profiles.routine.update');
    Route::get('/panel-profesional/solicitudes', [ProfessionalAccessController::class, 'invitations'])->name('professional.invitations');
    Route::post('/panel-profesional/solicitudes/{consent}', [ProfessionalAccessController::class, 'decide'])
        ->whereNumber('consent')->middleware('throttle:20,1,consent-decision')->name('professional.invitations.decide');
    Route::controller(ActivityAssignmentController::class)->group(function (): void {
        Route::get('/perfiles/{childProfile}/actividades-asignadas', 'index')->whereNumber('childProfile')->name('activity-assignments.index');
        Route::post('/panel-profesional/perfiles/{childProfile}/actividades', 'store')->whereNumber('childProfile')->middleware('throttle:20,1')->name('professional.activity-assignments.store');
        Route::delete('/panel-profesional/perfiles/{childProfile}/actividades/{assignment}', 'withdraw')->whereNumber(['childProfile', 'assignment'])->name('professional.activity-assignments.withdraw');
    });
    Route::controller(ProfessionalProfileController::class)->group(function (): void {
        Route::get('/panel-profesional/perfil', 'edit')->name('professional.profile.edit');
        Route::put('/panel-profesional/perfil', 'update')->name('professional.profile.update');
        Route::post('/panel-profesional/perfil/verificacion', 'requestVerification')->middleware('throttle:5,1')->name('professional.profile.verification');
    });
    Route::controller(\App\Http\Controllers\ProfessionalPhotoController::class)->group(function (): void {
        Route::get('/panel-profesional/perfil/fotografia', 'show')->name('professional.profile.photo.show');
        Route::post('/panel-profesional/perfil/fotografia', 'store')->middleware('throttle:8,1,professional-photo')->name('professional.profile.photo.store');
        Route::delete('/panel-profesional/perfil/fotografia', 'destroy')->name('professional.profile.photo.destroy');
        Route::patch('/panel-profesional/perfil/fotografia/visibilidad', 'sharing')->name('professional.profile.photo.sharing');
    });
    Route::controller(QuestionnaireResponseController::class)->group(function (): void {
        Route::get('/perfiles/{childProfile}/cuestionarios', 'index')->whereNumber('childProfile')->name('assigned-questionnaires.index');
        Route::get('/asignaciones/cuestionarios/{assignment}', 'show')->whereNumber('assignment')->name('assigned-questionnaires.show');
        Route::post('/asignaciones/cuestionarios/{assignment}', 'store')->whereNumber('assignment')->middleware('throttle:15,1')->name('assigned-questionnaires.store');
        Route::get('/asignaciones/cuestionarios/{assignment}/medios/{asset}', 'image')->whereNumber('assignment')->where('asset', '[qo]-[0-9]+')->name('assigned-questionnaires.image');
        Route::get('/panel-profesional/respuestas/{assignment}', 'result')->whereNumber('assignment')->name('professional.questionnaires.results.show');
    });
    /*
    |--------------------------------------------------------------------------
    | Paneles
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/panel',
        [ChildProfileController::class, 'index']
    )->name('dashboard');

    Route::get(
        '/panel-profesional',
        [ProfessionalProfileController::class, 'dashboard']
    )->name('professional.dashboard');

    /*
    |--------------------------------------------------------------------------
    | Perfiles infantiles
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/perfiles/crear',
        [ChildProfileController::class, 'create']
    )->name('child-profiles.create');

    Route::post(
        '/perfiles',
        [ChildProfileController::class, 'store']
    )->name('child-profiles.store');

    Route::get(
        '/perfiles/{childProfile}/editar',
        [ChildProfileController::class, 'edit']
    )->name('child-profiles.edit');

    Route::put(
        '/perfiles/{childProfile}',
        [ChildProfileController::class, 'update']
    )->name('child-profiles.update');

    Route::get(
        '/perfiles/{childProfile}/eliminar',
        [ChildProfileController::class, 'confirmDestroy']
    )->name('child-profiles.delete');

    Route::delete(
        '/perfiles/{childProfile}',
        [ChildProfileController::class, 'destroy']
    )->name('child-profiles.destroy');

    /*
    |--------------------------------------------------------------------------
    | Actividades infantiles
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/perfiles/{childProfile}/actividades/atencion',
        [ChildProfileController::class, 'activity']
    )->name('child-profiles.activities.attention');

    Route::get(
        '/perfiles/{childProfile}/actividades/memoria',
        [ChildProfileController::class, 'memoryActivity']
    )->name('child-profiles.activities.memory');

    Route::get(
        '/perfiles/{childProfile}/actividades/lectura',
        [ChildProfileController::class, 'readingActivity']
    )->name('child-profiles.activities.reading');

    /*
    |--------------------------------------------------------------------------
    | Resultados y progreso
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/resultados-actividad',
        [ActivityResultController::class, 'store']
    )->name('activity-results.store');

    Route::get(
        '/perfiles/{childProfile}/progreso',
        [ActivityResultController::class, 'index']
    )->name('child-profiles.progress');

    /*
    |--------------------------------------------------------------------------
    | Autorizaciones profesionales
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/perfiles/{childProfile}/profesionales',
        [ProfessionalAccessController::class, 'manage']
    )->middleware('throttle:30,1')->name('child-profiles.professionals');

    Route::post(
        '/perfiles/{childProfile}/profesionales',
        [ProfessionalAccessController::class, 'store']
    )->name('child-profiles.professionals.store');

    Route::delete(
        '/perfiles/{childProfile}/profesionales/{professionalProfile}',
        [ProfessionalAccessController::class, 'destroy']
    )->name('child-profiles.professionals.destroy');
    Route::get('/perfiles/{childProfile}/profesionales/{professionalProfile}/presentacion', [ProfessionalAccessController::class, 'presentation'])
        ->whereNumber(['childProfile', 'professionalProfile'])->name('child-profiles.professionals.presentation');
    Route::get('/perfiles/{childProfile}/profesionales/{professionalProfile}/fotografia', [\App\Http\Controllers\ProfessionalPhotoController::class, 'linked'])
        ->whereNumber(['childProfile', 'professionalProfile'])->name('child-profiles.professionals.photo');
    Route::patch('/perfiles/{childProfile}/profesionales/{professionalProfile}/permisos', [ProfessionalAccessController::class, 'restrict'])
        ->whereNumber(['childProfile', 'professionalProfile'])->name('child-profiles.professionals.restrict');

    Route::get(
        '/panel-profesional/perfiles/{childProfile}/progreso',
        [ProfessionalAccessController::class, 'progress']
    )->name('professional.child-profiles.progress');

    /*
    |--------------------------------------------------------------------------
    | Cuestionarios profesionales
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/panel-profesional/cuestionarios',
        [QuestionnaireController::class, 'index']
    )->name('professional.questionnaires.index');

    Route::get(
        '/panel-profesional/cuestionarios/crear',
        [QuestionnaireController::class, 'create']
    )->name('professional.questionnaires.create');

    Route::post(
        '/panel-profesional/cuestionarios',
        [QuestionnaireController::class, 'store']
    )->name('professional.questionnaires.store');

    Route::get(
        '/panel-profesional/cuestionarios/{questionnaire}/editar',
        [QuestionnaireController::class, 'edit']
    )->name('professional.questionnaires.edit');

    Route::put(
        '/panel-profesional/cuestionarios/{questionnaire}',
        [QuestionnaireController::class, 'update']
    )->name('professional.questionnaires.update');

    Route::delete(
        '/panel-profesional/cuestionarios/{questionnaire}',
        [QuestionnaireController::class, 'destroy']
    )->name('professional.questionnaires.destroy');
    Route::post(
    '/panel-profesional/cuestionarios/{questionnaire}/preguntas',
    [QuestionnaireQuestionController::class, 'store']
)->name('professional.questionnaires.questions.store');

Route::put(
    '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}',
    [QuestionnaireQuestionController::class, 'update']
)->name('professional.questionnaires.questions.update');

Route::delete(
    '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}',
    [QuestionnaireQuestionController::class, 'destroy']
)->name('professional.questionnaires.questions.destroy');

    Route::put(
        '/panel-profesional/cuestionarios/{questionnaire}/orden-de-preguntas',
        [QuestionnaireQuestionController::class, 'reorder']
    )->name('professional.questionnaires.questions.reorder');

    Route::post(
        '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}/duplicar',
        [QuestionnaireQuestionController::class, 'duplicate']
    )->name('professional.questionnaires.questions.duplicate');
    Route::post(
        '/panel-profesional/cuestionarios/{questionnaire}/asignaciones',
        [QuestionnaireAssignmentController::class, 'store']
    )->name(
        'professional.questionnaires.assignments.store'
    );

    Route::delete(
        '/panel-profesional/cuestionarios/{questionnaire}'
        .'/asignaciones/{assignment}',
        [QuestionnaireAssignmentController::class, 'destroy']
    )->name(
        'professional.questionnaires.assignments.destroy'
    );
    /*
    |--------------------------------------------------------------------------
    | Imágenes de preguntas
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}/imagen',
        [QuestionnaireImageController::class, 'store']
    )
        ->middleware('throttle:20,1')
        ->name('professional.questionnaires.questions.image.store');

    Route::get(
        '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}/imagen',
        [QuestionnaireImageController::class, 'show']
    )->name('professional.questionnaires.questions.image.show');

    Route::delete(
        '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}/imagen',
        [QuestionnaireImageController::class, 'destroy']
    )->name('professional.questionnaires.questions.image.destroy');
        /*
    |--------------------------------------------------------------------------
    | Imágenes de opciones de respuesta
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}/opciones/{option}/imagen',
        [QuestionOptionImageController::class, 'store']
    )
        ->middleware('throttle:20,1')
        ->name('professional.questionnaires.questions.options.image.store');

    Route::get(
        '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}/opciones/{option}/imagen',
        [QuestionOptionImageController::class, 'show']
    )->name('professional.questionnaires.questions.options.image.show');

    Route::delete(
        '/panel-profesional/cuestionarios/{questionnaire}/preguntas/{question}/opciones/{option}/imagen',
        [QuestionOptionImageController::class, 'destroy']
    )->name('professional.questionnaires.questions.options.image.destroy');
        Route::get(
        '/panel-profesional/cuestionarios/{questionnaire}/editor',
        [QuestionnaireController::class, 'builder']
    )->name('professional.questionnaires.builder');

    Route::prefix('/panel-profesional/cuestionarios/{questionnaire}')
        ->name('professional.questionnaires.')
        ->controller(QuestionnairePublicationController::class)
        ->group(function (): void {
            Route::get('/vista-previa', 'preview')->name('preview');
            Route::get('/versiones', 'history')->name('versions.index');
            Route::get('/respuestas', [QuestionnaireResponseController::class, 'results'])->name('responses.index');
            Route::post('/versiones', 'store')->middleware('throttle:10,1')->name('versions.store');
            Route::post('/archivar', 'archive')->middleware('throttle:10,1')->name('archive');
            Route::get('/versiones/{version}', 'show')->whereNumber('version')->name('versions.show');
            Route::get('/versiones/{version}/imagen/{asset}', 'image')->whereNumber('version')
                ->where('asset', '[qo]-[0-9]+')->name('versions.image');
        });
    });
