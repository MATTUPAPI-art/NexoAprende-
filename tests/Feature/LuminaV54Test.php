<?php

namespace Tests\Feature;

use App\Http\Middleware\RequirePrivilegedMfa;
use App\Models\ProfessionalConsent;
use App\Models\User;
use App\Services\LearningRewards;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LuminaV54Test extends TestCase
{
    use RefreshDatabase;

    public function test_message_permission_is_explicit_private_encrypted_and_revocable(): void
    {
        $this->withoutMiddleware(RequirePrivilegedMfa::class);
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 11]);
        $actor = User::factory()->professional()->create();
        $professional = $actor->professionalProfile()->create(['specialty' => 'Educación', 'license_number' => 'V54-FICTICIA']);
        $professional->forceFill(['verified' => true])->save();
        $profile->professionals()->attach($professional->id, ['allow_progress' => true]);
        ProfessionalConsent::create(['child_profile_id' => $profile->id, 'professional_profile_id' => $professional->id,
            'status' => 'active', 'allow_progress' => true, 'allow_questionnaires' => false]);
        $enable = route('educational-messages.enable', [$profile, $professional]);
        $this->actingAs($actor)->get(route('educational-messages.index'))->assertDontSee($profile->name);
        $this->actingAs($tutor)->post($enable, ['permission' => '1'])->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => time()])->post($enable)->assertSessionHasErrors('permission');
        $this->post($enable, ['permission' => '1'])->assertRedirect();
        $id = DB::table('educational_conversations')->value('id');
        $thread = route('educational-messages.show', $id);
        $this->post($enable, ['permission' => '1'])->assertRedirect($thread);
        $this->assertDatabaseCount('educational_conversations', 1);
        $message = 'Observación ficticia <script>sin HTML</script>';
        $this->actingAs($actor)->post($thread, ['kind' => 'observation', 'message' => $message])->assertRedirect($thread);
        $this->assertStringNotContainsString($message, DB::table('educational_messages')->value('body'));
        $this->get(route('notifications.index'))->assertDontSee('Nuevo mensaje educativo');
        $this->actingAs($tutor)->get(route('notifications.index'))->assertSee('Nuevo mensaje educativo · Sin leer')->assertDontSee($message);
        $this->get(route('child-profiles.professionals.presentation', [$profile, $professional]))->assertSee($thread)->assertDontSee('Habilitar conversación');
        $this->assertSame(1, app(\App\Services\EducationalInbox::class)->unreadCounts($tutor)['message_threads']);
        $this->actingAs($tutor)->get($thread)->assertOk()->assertSee($message)->assertDontSee($message, false);
        $this->get(route('notifications.index'))->assertSee('Nuevo mensaje educativo · Leída');
        $this->assertSame(0, app(\App\Services\EducationalInbox::class)->unreadCounts($tutor)['message_threads']);
        $notice = DB::table('educational_notifications')->where('user_id', $tutor->id)->where('event_key', 'like', 'message:%')->value('id');
        $this->actingAs(User::factory()->create())->get($thread)->assertNotFound();
        $this->actingAs($tutor)->withSession(['student.supervision' => ['tutor' => $tutor->id, 'profile' => $profile->id]])
            ->get($thread)->assertForbidden();
        session()->forget('student.supervision');
        $this->actingAs($tutor)->delete(route('child-profiles.professionals.destroy', [$profile, $professional]))->assertRedirect();
        $this->get(route('notifications.index'))->assertDontSee('Nuevo mensaje educativo');
        $this->post(route('notifications.open', $notice))->assertNotFound();
        $this->actingAs($actor)->get($thread)->assertNotFound();
        $this->post($thread, ['kind' => 'message', 'message' => 'Ya no se admite'])->assertNotFound();
        $this->assertDatabaseCount('educational_messages', 1);
    }

    public function test_rewards_only_mutate_the_active_profile_and_charge_once(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 9]);
        $this->assertTrue(LearningRewards::earn($profile->id, 'example', 20));
        $this->assertFalse(LearningRewards::earn($profile->id, 'example', 20));
        $route = route('student.rewards');
        $input = ['theme' => 'night', 'reward' => 'bosque'];
        $this->actingAs($tutor)->put($route, $input)->assertNotFound();
        $this->post(route('student.start', $profile))->assertRedirect();
        $this->put($route, $input)->assertRedirect(route('student.supervised'));
        $this->put($route, $input)->assertRedirect(route('student.supervised'));
        $this->put($route, ['theme' => 'night', 'reward' => 'distintivo'])->assertSessionHasErrors('reward');
        $summary = LearningRewards::summary($profile->id);
        $this->assertSame(5, $summary['balance']);
        $this->assertSame(10, $summary['next_cost']);
        $this->assertSame(1, $summary['streak']);
        $this->assertSame(['bosque'], $summary['unlocks']);
        $this->assertSame([], $summary['equipped']);
        $this->get(route('student.supervised'))->assertOk()->assertSee('5 puntos')->assertSee('Foxy')->assertDontSee('Escríbele a Foxy');
    }

    public function test_student_display_name_is_cosmetic_and_survives_reward_changes(): void
    {
        $tutor = User::factory()->tutor()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Nombre administrativo ficticio', 'age' => 9]);
        $sibling = $tutor->childProfiles()->create(['name' => 'Otro perfil ficticio', 'age' => 7]);
        LearningRewards::earn($profile->id, 'alias-fixture', 15);
        $input = ['student_avatar' => 'robot', 'student_display' => 'default', 'student_display_name' => 'Luna Azul',
            'name' => 'Nombre manipulado', 'age' => 18, 'user_id' => $sibling->id];
        $this->actingAs($tutor)->put(route('student.preferences'), $input)->assertNotFound();
        $this->post(route('student.start', $profile))->assertRedirect();
        $this->put(route('student.preferences'), $input)->assertRedirect(route('student.supervised'));
        $this->get(route('student.supervised'))->assertOk()->assertSee('Luna Azul');
        $this->put(route('student.rewards'), ['theme' => 'night', 'reward' => 'foxy-outfit-artist'])->assertRedirect();
        $summary = LearningRewards::summary($profile->id);
        $this->assertSame('Luna Azul', $summary['display_name']);
        $this->assertSame(['foxy_outfit' => 'foxy-outfit-artist'], $summary['equipped']);
        $this->assertSame(0, $summary['balance']);
        $this->assertNull(LearningRewards::summary($sibling->id)['display_name']);
        $this->assertDatabaseHas('child_profiles', ['id' => $profile->id, 'name' => 'Nombre administrativo ficticio', 'age' => 9,
            'user_id' => $tutor->id, 'student_avatar' => 'robot']);
        $this->putJson(route('student.preferences'), array_replace($input, ['student_display_name' => '<script>']))->assertUnprocessable();
        $this->put(route('student.preferences'), array_replace($input, ['student_display_name' => '']))->assertRedirect();
        $this->assertNull(LearningRewards::summary($profile->id)['display_name']);
        $this->assertSame($summary['equipped'], LearningRewards::summary($profile->id)['equipped']);
    }

    public function test_foxy_outfits_charge_once_and_remain_equipped_for_only_the_active_profile(): void
    {
        $tutor = User::factory()->tutor()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 9]);
        $other = $tutor->childProfiles()->create(['name' => 'Otro perfil ficticio', 'age' => 11]);
        LearningRewards::earn($profile->id, 'outfit-test', 50);
        $outfits = array_filter(LearningRewards::REWARDS, fn ($reward) => $reward[0] === 'foxy_outfit');
        $this->assertCount(6, $outfits);
        foreach (array_keys($outfits) as $key) {
            $this->assertNotNull(\App\Services\LuminaAssets::path($key));
        }
        $route = route('student.rewards');
        $this->actingAs($tutor)->post(route('student.start', $profile))->assertRedirect();
        $this->put($route, ['theme' => 'night', 'reward' => 'distintivo'])->assertRedirect();
        $first = ['theme' => 'day', 'reward' => 'foxy-outfit-astronaut'];
        $second = ['theme' => 'day', 'reward' => 'foxy-outfit-scholar'];
        $this->put($route, $first)->assertRedirect();
        $this->put($route, $first)->assertRedirect();
        $this->assertSame(15, LearningRewards::summary($profile->id)['balance']);
        $this->put($route, $second)->assertRedirect();
        $this->put($route, ['theme' => 'day', 'reward' => 'foxy-outfit-wizard', 'balance' => 999])->assertSessionHasErrors('reward');
        $this->assertSame(['foxy' => 'distintivo', 'foxy_outfit' => 'foxy-outfit-scholar'], LearningRewards::summary($profile->id)['equipped']);
        $this->get(route('student.supervised'))->assertOk()->assertSee('foxy/outfits/scholar.png');
        $this->put($route, ['theme' => 'day', 'reward' => LearningRewards::REMOVE_OUTFIT])->assertRedirect();
        $this->assertSame(['foxy' => 'distintivo'], LearningRewards::summary($profile->id)['equipped']);
        $this->put($route, $first)->assertRedirect();
        $this->assertSame(0, LearningRewards::summary($profile->id)['balance']);
        $this->assertSame([], LearningRewards::summary($other->id)['equipped']);
        $this->assertDatabaseCount('learning_point_events', 4);
    }

    public function test_platform_help_works_offline_and_recognizes_only_a_first_educational_goal(): void
    {
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 9]);
        $question = ['question' => '¿Cuántos juegos hay en Lúmina?', 'bonus_profile' => $profile->id];
        $this->actingAs($tutor)->post(route('foxy.chat'), $question)->assertOk()->assertSee('Sopa de letras')->assertSee('50 niveles');
        $this->assertSame(0, LearningRewards::summary($profile->id)['balance']);

        LearningRewards::recognizeLevel($profile->id, 'word-search', 1);
        $this->travel(1)->days();
        LearningRewards::recognizeLevel($profile->id, 'word-search', 1);
        $this->assertSame(3, LearningRewards::summary($profile->id)['balance']);
        $this->assertSame(2, LearningRewards::summary($profile->id)['streak']);
        $this->post(route('foxy.chat'), $question)->assertOk()->assertSee('Foxy reconoció el objetivo educativo');
        $this->post(route('foxy.chat'), $question)->assertOk()->assertDontSee('Foxy reconoció el objetivo educativo');
        $this->assertSame(4, LearningRewards::summary($profile->id)['balance']);
    }

    public function test_asset_manifest_resolves_existing_catalog_ids_and_uses_fallbacks_for_missing_files(): void
    {
        $manifest = json_decode(file_get_contents(public_path('assets/lumina/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $ids = array_column($manifest, 'id');
        $this->assertSame([], array_diff(array_keys(\App\Services\StudentExperience::AVATARS), $ids));
        $this->assertSame([], array_diff(array_keys(LearningRewards::REWARDS), $ids));
        $this->assertSame('assets/lumina/foxy/foxy-chat.png', \App\Services\LuminaAssets::path('foxy', 'chat'));
        $this->assertNull(\App\Services\LuminaAssets::path('recurso-inexistente'));
    }
}
