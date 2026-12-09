<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FoxyConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_uses_stage_bound_tips_and_keeps_outfits_and_chat_scoped(): void
    {
        Http::preventStrayRequests();
        config(['foxy.ollama' => false]);
        $tutor = User::factory()->tutor()->create();
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 7]);
        $sibling = $tutor->childProfiles()->create(['name' => 'Otro perfil ficticio', 'age' => 16]);
        $adult = $tutor->childProfiles()->create(['name' => 'Perfil autónomo ficticio', 'age' => 18]);
        $adult->forceFill(['autonomous_at' => now()])->save();
        foreach ([$child, $adult] as $profile) {
            \App\Services\LearningRewards::earn($profile->id, 'fixture-outfit', 15);
            \App\Services\LearningRewards::customize($profile, 'system', 'foxy-outfit-astronaut');
        }
        $this->actingAs($tutor)->postJson(route('foxy.chat'), ['question' => 'Sugiere una actividad breve de lectura.'])->assertOk()->assertJsonPath('status', 'offline');
        $this->get(route('foxy.show', ['student_profile' => $adult->id]))->assertOk()->assertSee('foxy/outfits/astronaut.png');
        $this->get(route('student.own', $adult))->assertOk()->assertSee('data-foxy-outfit', false);
        $this->get(route('foxy.show', ['student_profile' => $child->id]))->assertNotFound();
        $this->get(route('foxy.show'))->assertOk()->assertDontSee('foxy/outfits/astronaut.png');
        $this->postJson(route('foxy.student'), ['topic' => 'rest'])->assertForbidden();
        $this->post(route('student.start', $child))->assertRedirect();
        $this->get(route('student.supervised'))->assertOk()->assertSee('data-foxy-outfit', false)->assertSee('name="question"', false);
        $this->postJson(route('foxy.student'), ['topic' => 'rest'])->assertOk()->assertJsonFragment(['text' => 'Sí. Suelta la pantalla, descansa y vuelve cuando estés listo.']);
        $this->postJson(route('foxy.student'), ['topic' => 'rest', 'question' => 'Texto libre'])->assertUnprocessable();
        $this->postJson(route('foxy.student'), ['question' => '¿Puedo descansar?'])->assertOk()
            ->assertJsonPath('status', 'guide')->assertJsonPath('question', '¿Puedo tomar una pausa?');
        $this->postJson(route('foxy.student'), ['question' => 'Texto ajeno al catálogo'])->assertOk()->assertJsonPath('status', 'restricted');
        $this->get(route('student.supervised'))->assertSee('¿Puedo tomar una pausa?')->assertDontSee('Texto ajeno al catálogo');
        $this->postJson(route('foxy.student'), ['topic' => 'start', 'student_profile' => $sibling->id])->assertUnprocessable();
        $this->postJson(route('foxy.chat'), ['question' => 'Sugiere una lectura'])->assertForbidden();
        $this->post(route('student.leave'), ['password' => 'password'])->assertRedirect();
        $this->post(route('student.start', $sibling))->assertRedirect();
        $this->get(route('student.supervised'))->assertOk()->assertDontSee('data-foxy-outfit', false)
            ->assertDontSee('Suelta la pantalla, descansa y vuelve cuando estés listo.');
        $this->postJson(route('foxy.student'), ['topic' => 'rest'])->assertJsonFragment(['text' => 'Haz una pausa y retoma el objetivo cuando te sea útil. El tiempo no define tu avance.']);
        Http::assertNothingSent();
    }

    public function test_adult_can_send_written_questions_get_context_and_reset(): void
    {
        config(['foxy.ollama' => true, 'foxy.model' => 'llama3.2:3b']);
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:11434/api/tags' => Http::response(['models' => [['name' => 'llama3.2:3b']]]),
            'http://127.0.0.1:11434/api/chat' => Http::response(['message' => ['content' => '{"kind":"educational","answer":"Prueba una lectura breve en dos partes."}']]),
        ]);
        $user = User::factory()->create();
        $question = '¿Cómo practico la lectura en intervalos cortos?';
        $this->actingAs($user)->get(route('foxy.show'))->assertSee('name="question"', false);
        $this->post(route('foxy.chat'), compact('question'))->assertRedirect(route('foxy.show').'#conversation');
        $this->get(route('foxy.show'))->assertOk()->assertSee($question)->assertSee('Prueba una lectura breve');
        for ($number = 1; $number <= 3; $number++) {
            $this->post(route('foxy.chat'), ['question' => 'Dame otro ejercicio educativo, ejemplo '.$number])->assertRedirect();
        }
        $this->get(route('foxy.show'))->assertDontSee($question)->assertSee('ejemplo 3');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/chat')
            && count($request['messages']) === 4 && str_contains($request->body(), 'Prueba una lectura breve')
            && !str_contains($request->body(), $user->email));
        $this->delete(route('foxy.reset'))->assertRedirect(route('foxy.show'));
        $this->get(route('foxy.show'))->assertDontSee('ejemplo 3');
    }

    public function test_adult_privacy_refusal_offline_and_supervision(): void
    {
        config(['foxy.ollama' => true, 'foxy.model' => 'llama3.2:3b']);
        Http::fake(['http://127.0.0.1:11434/api/tags' => Http::failedConnection()]);
        $user = User::factory()->create();
        $child = $user->childProfiles()->create(['name' => 'Perfil ficticio de prueba', 'age' => 8]);
        $this->actingAs($user)->post(route('foxy.chat'), ['question' => '¿Qué diagnóstico tiene?'])->assertSee('evaluación, diagnóstico o tratamiento');
        $this->post(route('foxy.chat'), ['question' => 'El correo es prueba@lumina.example'])->assertSee('Reformula la pregunta');
        Http::assertNothingSent();
        $this->post(route('foxy.chat'), ['question' => 'Sugiere una rutina de lectura.'])->assertSee('Foxy no puede responder por ahora');
        $this->post(route('student.start', $child))->assertRedirect();
        $this->post(route('foxy.chat'), ['question' => 'Dame un ejercicio de lectura'])->assertForbidden();
    }

    public function test_local_knowledge_is_shared_by_both_chats_and_scoped_to_the_profile(): void
    {
        Http::fake();
        $tutor = User::factory()->tutor()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil autónomo ficticio', 'age' => 18]);
        $profile->forceFill(['autonomous_at' => now()])->save();
        $scope = ['student_profile' => $profile->id];

        $this->actingAs($tutor)->postJson(route('foxy.chat'), ['question' => 'Hola'])
            ->assertOk()->assertJsonPath('status', 'guide');
        $this->postJson(route('foxy.chat', $scope), ['question' => 'Qué es Lúmina'])
            ->assertOk()->assertJsonPath('status', 'guide');
        $this->get(route('foxy.show'))->assertSee('¡Hola! Soy Foxy.')->assertDontSee('Qué es Lúmina');
        $this->get(route('dashboard'))->assertSee('¡Hola! Soy Foxy.');
        $this->get(route('foxy.show', $scope))->assertSee('Qué es Lúmina')->assertDontSee('¡Hola! Soy Foxy.');
        $this->get(route('student.own', $profile))->assertSee('Qué es Lúmina');

        $this->delete(route('foxy.reset', $scope))->assertRedirect(route('foxy.show', $scope));
        $this->get(route('student.own', $profile))->assertDontSee('Qué es Lúmina');
        $this->get(route('foxy.show'))->assertSee('¡Hola! Soy Foxy.');
        Http::assertNothingSent();
    }
}
