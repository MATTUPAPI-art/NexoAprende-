<?php

namespace Tests\Feature;

use App\Http\Middleware\RequirePrivilegedMfa;
use App\Models\ActivityAssignment;
use App\Models\EducationalGameAttempt;
use App\Models\EducationalLevelRevision;
use App\Models\ProfessionalTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LuminaV53Test extends TestCase
{
    use RefreshDatabase;

    public function test_demo_upgrade_uses_game_rules_and_is_idempotent(): void
    {
        app(\Database\Seeders\UniversityDemoSeeder::class)->run('ficticia-de-verificacion');
        $upgrade = app(\App\Services\UniversityDemoUpgrade::class);
        $upgrade->run();
        $upgrade->run();
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('professional_templates', 1);
        $this->assertDatabaseCount('questionnaire_assignments', 1);
        $this->assertDatabaseCount('educational_level_revisions', 1);
        $this->assertDatabaseCount('activity_results', 2);
        $this->assertDatabaseHas('activity_results', ['level' => 2, 'completed' => true]);
        $this->assertGreaterThan(0, DB::table('educational_notifications')->count());
    }

    public function test_return_uses_the_authorized_panel_for_each_session(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 9]);
        $map = route('student.games.index', $profile);
        $this->actingAs($tutor)->get($map)->assertOk()->assertViewHas('returnUrl', route('dashboard'));
        $this->post(route('student.start', $profile))->assertRedirect(route('student.supervised'));
        $this->get($map)->assertOk()->assertViewHas('returnUrl', route('student.supervised'));
        $this->get(route('dashboard'))->assertRedirect(route('student.supervised'));
    }

    public function test_template_publication_explicit_media_independent_copy_and_withdrawal(): void
    {
        Storage::fake('local');
        $author = $this->professional();
        $recipient = $this->professional();
        $unverified = $this->professional(false);
        $draft = $author->professionalProfile->questionnaires()->create(['title' => 'Lectura de ejemplo']);
        $source = 'questionnaires/images/'.\Illuminate\Support\Str::uuid().'.webp';
        Storage::disk('local')->put($source, 'synthetic media');
        $draft->questions()->create(['question_text' => 'Lee el ejemplo.', 'question_type' => 'written', 'position' => 1, 'image_path' => $source]);
        $review = $this->actingAs($author)->get(route('professional.templates.review', $draft))->assertOk();
        $revision = $review->viewData('revision');
        $publish = route('professional.templates.publish', $draft);
        $this->post($publish, compact('revision'))->assertSessionHasErrors('confirmed');
        $this->post($publish, ['confirmed' => 1, 'revision' => $revision])->assertRedirect();
        $without = ProfessionalTemplate::firstOrFail();
        $this->assertSame([], $without->assets);
        $this->delete(route('professional.templates.withdraw', $without))->assertRedirect();
        $this->post($publish, ['confirmed' => 1, 'images' => 1, 'revision' => $revision])->assertRedirect();
        $template = ProfessionalTemplate::latest('id')->firstOrFail();
        $show = route('professional.templates.show', $template);
        $media = route('professional.templates.media', [$template, 'file-1']);
        $this->actingAs($unverified)->get($show)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($media)->assertNotFound();
        $this->actingAs($recipient)->get($show)->assertOk()->assertSee('Lectura de ejemplo');
        $this->get($media)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post(route('professional.templates.copy', $template))->assertRedirect();
        $copy = $recipient->professionalProfile->questionnaires()->firstOrFail();
        $this->assertSame('private', $copy->visibility);
        $this->assertNotSame($template->assets['file-1'], $copy->questions()->first()->image_path);
        $this->actingAs($author)->delete(route('professional.templates.withdraw', $template))->assertRedirect();
        $this->actingAs($recipient)->get($media)->assertNotFound();
        $this->post(route('professional.templates.copy', $template))->assertNotFound();
        Storage::disk('local')->assertExists($copy->questions()->first()->image_path);
    }

    public function test_inbox_persists_read_state_and_rechecks_role_and_revocation(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Estudiante ficticio', 'age' => 9]);
        $professional = $this->professional()->professionalProfile;
        $profile->professionals()->attach($professional->id);
        ActivityAssignment::create(['child_profile_id' => $profile->id, 'professional_profile_id' => $professional->id, 'activity_code' => 'memory-pairs']);
        $this->actingAs($tutor)->get(route('dashboard'))->assertSee('Notificaciones, 1 sin leer');
        $this->get(route('notifications.index'))->assertSee('Actividad asignada')->assertSee('1 sin leer.');
        $id = DB::table('educational_notifications')->value('id');
        $open = route('notifications.open', $id);
        $this->actingAs(User::factory()->create())->post($open)->assertNotFound();
        $this->actingAs($tutor)->post($open)->assertRedirect(route('activity-assignments.index', $profile));
        $this->get(route('notifications.index'))->assertSee('0 sin leer.');
        $this->get(route('dashboard'))->assertSee('Notificaciones, 0 sin leer');
        $this->assertDatabaseCount('educational_notifications', 1);
        $profile->professionals()->detach($professional->id);
        $this->post($open)->assertNotFound();
    }

    public function test_operator_revision_controls_new_attempt_without_regrading_open_run(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()])->save();
        $tutor = User::factory()->create();
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 9]);
        $key = ['game' => 'attention-dogs', 'stage' => 'preadolescente', 'level' => 1];
        $this->actingAs($admin)->withSession(['auth.mfa_proof' => RequirePrivilegedMfa::proof($admin), 'auth.password_confirmed_at' => now()->timestamp]);
        $this->get(route('admin.levels', $key))->assertOk();
        $data = $key + ['enabled' => 1, 'instructions' => 'Consigna ficticia', 'questions' => 4, 'options' => 3, 'passing' => 75, 'revision' => 0];
        $this->post(route('admin.levels.save'), $data)->assertRedirect();
        $first = EducationalLevelRevision::firstOrFail();
        $args = ['game' => $key['game'], 'level' => 1];
        $this->actingAs($tutor)->post(route('student.games.start', $child), $args)->assertRedirect();
        $run = EducationalGameAttempt::firstOrFail();
        $this->assertSame($first->id, $run->educational_level_revision_id);
        $this->actingAs($admin)->post(route('admin.levels.save'), array_replace($data, ['revision' => $first->id, 'enabled' => 0, 'passing' => 100]))->assertRedirect();
        $this->post(route('admin.levels.save'), $data)->assertConflict();
        $this->actingAs($tutor)->get(route('student.games.index', $child))->assertSee('Continuar nivel 1');
        $this->actingAs($tutor)->get(route('student.games.show', [$child, $run]))->assertSee('Consigna ficticia');
        foreach ($run->cards as $i => $card) {
            $turn = 0;
            $moves = $i === 0 ? [['action' => 'skip'], ['action' => 'next']] : \App\Services\UniversityDemoUpgrade::demonstrationMoves($card);
            foreach ($moves as $move) {
                $this->postJson(route('student.games.step', [$child, $run]), ['step' => $i, 'turn' => $turn++] + $move)->assertOk();
            }
        }
        $this->assertDatabaseHas('activity_results', ['child_profile_id' => $child->id, 'correct_answers' => 3, 'completed' => true]);
        $this->post(route('student.games.start', $child), $args)->assertConflict();
    }

    private function professional(bool $verified = true): User
    {
        $user = User::factory()->professional()->create();
        $user->professionalProfile()->create(['specialty' => 'Educación', 'license_number' => 'V53-FICTICIA-'.$user->id])
            ->forceFill(compact('verified'))->save();

        return $user;
    }
}
