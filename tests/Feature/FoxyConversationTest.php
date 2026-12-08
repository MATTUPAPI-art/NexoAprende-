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
}
