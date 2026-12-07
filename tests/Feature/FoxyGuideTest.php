<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FoxyGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_reviewed_options_leave_the_server_and_only_reviewed_text_is_rendered(): void
    {
        config(['foxy.ollama' => true, 'foxy.model' => 'llama3.2:3b']);
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:11434/api/tags' => Http::response(['models' => [['name' => 'llama3.2:3b']]]),
            'http://127.0.0.1:11434/api/generate' => Http::response(['response' => '{"tip":"pause","text":"contenido inventado"}']),
        ]);
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('foxy.help'), ['scenario' => 'routine', 'message' => 'texto de prueba no permitido'])
            ->assertOk()->assertSee('Acuerda pausas')->assertDontSee('contenido inventado');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/generate')
            && !str_contains($request->body(), $user->email) && !str_contains($request->body(), 'texto de prueba no permitido'));
        $this->postJson(route('foxy.help'), ['scenario' => 'pregunta libre'])->assertUnprocessable();
        Http::assertSentCount(2);
    }

    public function test_outage_uses_reviewed_fallback_and_supervision_cannot_call_ollama(): void
    {
        config(['foxy.ollama' => true, 'foxy.model' => 'llama3.2:3b']);
        Http::fake(['http://127.0.0.1:11434/api/tags' => Http::failedConnection()]);
        $user = User::factory()->create();
        $profile = $user->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 8]);
        $this->actingAs($user)->post(route('foxy.help'), ['scenario' => 'routine'])->assertOk()->assertSee('meta semanal');
        $this->post(route('student.start', $profile));
        $this->post(route('foxy.help'), ['scenario' => 'routine'])->assertForbidden();
        $this->get(route('student.supervised'))->assertOk()->assertSee('Foxy')->assertDontSee('Abrir ayuda de Lúmina');
    }
}
