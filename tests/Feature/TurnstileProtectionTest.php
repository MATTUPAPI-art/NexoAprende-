<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class TurnstileProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ]);
    }

    public function test_tutor_registration_displays_turnstile(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-security-widget data-action="signup_tutor"', false)
            ->assertDontSee('class="cf-turnstile"', false)
            ->assertSee('test-site-key', false);
    }

    public function test_cloudflare_test_credentials_fail_closed_with_a_configuration_message(): void
    {
        Http::fake();
        config(['services.turnstile.site_key' => '1x'.str_repeat('0', 20).'AA']);
        $this->get(route('register'))->assertOk()
            ->assertSee('La verificación de seguridad no está disponible')
            ->assertDontSee('data-security-check', false);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Persona ficticia',
            'email' => 'sin-widget@example.test',
            'password' => 'Clave-ficticia-2026',
            'password_confirmation' => 'Clave-ficticia-2026',
            'cf-turnstile-response' => 'fixture-token',
        ])->assertSessionHasErrors([
            'cf-turnstile-response' => 'La verificación de seguridad no está disponible en este entorno. Contacta con soporte.',
        ]);
        Http::assertNothingSent();
        $this->assertDatabaseMissing('users', ['email' => 'sin-widget@example.test']);
    }

    public function test_professional_registration_displays_turnstile(): void
    {
        $this->get(route('professional.register'))
            ->assertOk()
            ->assertSee('data-security-widget data-action="signup_professional"', false)
            ->assertDontSee('class="cf-turnstile"', false)
            ->assertSee('test-site-key', false);
    }

    public function test_tutor_cannot_register_without_turnstile_token(): void
    {
        $response = $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Tutor sin captcha',
                'email' => 'tutor-sin-captcha@example.com',
                'password' => 'ClaveSegura123!',
                'password_confirmation' => 'ClaveSegura123!',
            ]);

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseMissing('users', [
            'email' => 'tutor-sin-captcha@example.com',
        ]);
    }

    public function test_professional_cannot_register_without_turnstile_token(): void
    {
        $response = $this->from(route('professional.register'))
            ->post(
                route('professional.register.store'),
                $this->professionalData()
            );

        $response
            ->assertRedirect(route('professional.register'))
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseMissing('users', [
            'email' => 'profesional-turnstile@example.com',
        ]);
    }

    public function test_invalid_turnstile_token_is_rejected(): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $response = $this->from(route('professional.register'))
            ->post(
                route('professional.register.store'),
                array_merge(
                    $this->professionalData(),
                    [
                        'cf-turnstile-response' => 'invalid-test-token',
                    ]
                )
            );

        $response
            ->assertRedirect(route('professional.register'))
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseMissing('users', [
            'email' => 'profesional-turnstile@example.com',
        ]);

        Http::assertSentCount(1);
    }

    public function test_siteverify_http_400_preserves_the_provider_error_without_retrying(): void
    {
        Http::fake(fn () => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-secret', 'unexpected-value'],
        ], 400));
        config(['services.turnstile.diagnostics' => true]);
        Log::spy();

        $this->post(route('professional.register.store'), $this->professionalData() + [
            'cf-turnstile-response' => 'fixture-token',
        ])->assertSessionHasErrors([
            'cf-turnstile-response' => 'La verificación de seguridad no está disponible. Contacta con soporte.',
        ]);

        Http::assertSentCount(1);
        Log::shouldHaveReceived('warning')->once()->with('Turnstile Siteverify', [
            'result' => 'rejected',
            'expected_action' => 'signup_professional',
            'expected_hostname' => parse_url(config('app.url'), PHP_URL_HOST),
            'http_status' => 400,
            'error_codes' => ['invalid-input-secret'],
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'profesional-turnstile@example.com']);
    }

    public function test_siteverify_retries_a_temporary_failure_with_the_same_idempotency_key(): void
    {
        $attempts = [];
        Http::fake(function ($request) use (&$attempts) {
            $attempts[] = $request['idempotency_key'];

            return count($attempts) === 1 ? Http::response('Gateway error', 502) : Http::response([
                'success' => true,
                'action' => 'signup_professional',
                'hostname' => parse_url(config('app.url'), PHP_URL_HOST),
            ]);
        });
        $this->post(route('professional.register.store'), $this->professionalData() + [
            'cf-turnstile-response' => 'fixture-token',
        ])->assertSessionHasNoErrors()->assertRedirect(route('verification.notice'));
        $this->assertCount(2, $attempts);
        $this->assertTrue(\Illuminate\Support\Str::isUuid($attempts[0]));
        $this->assertSame($attempts[0], $attempts[1]);
    }

    public function test_siteverify_connection_failure_is_reported_without_logging_the_exception(): void
    {
        config(['services.turnstile.diagnostics' => true]);
        Log::spy();
        Http::fake(['challenges.cloudflare.com/*' => Http::failedConnection('cURL error 60: Synthetic sensitive exception message')]);

        $this->post(route('professional.register.store'), $this->professionalData() + [
            'cf-turnstile-response' => 'fixture-token',
        ])->assertSessionHasErrors([
            'cf-turnstile-response' => 'No se pudo conectar con el servicio de verificación. Inténtalo nuevamente.',
        ]);

        Log::shouldHaveReceived('warning')->once()->with('Turnstile Siteverify', [
            'result' => 'connection_failure',
            'expected_action' => 'signup_professional',
            'expected_hostname' => parse_url(config('app.url'), PHP_URL_HOST),
            'transport_code' => 60,
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'profesional-turnstile@example.com']);
    }

    public function test_valid_turnstile_token_allows_professional_registration(): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => true,
                'action' => 'signup_professional',
                'hostname' => parse_url(config('app.url'), PHP_URL_HOST),
            ], 200),
        ]);

        $response = $this->post(
            route('professional.register.store'),
            array_merge(
                $this->professionalData(),
                [
                    'cf-turnstile-response' => 'valid-test-token',
                ]
            )
        );

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'profesional-turnstile@example.com',
            'role' => 'professional',
        ]);

        $this->assertDatabaseHas('professional_profiles', [
            'license_number' => 'TURNSTILE-TEST-001',
        ]);

        Http::assertSentCount(1);
    }

    public function test_turnstile_rejects_a_token_for_another_form_or_hostname(): void
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        foreach ([
            ['action' => 'signup_tutor', 'hostname' => $host],
            ['action' => 'signup_professional', 'hostname' => 'otro.example.test'],
        ] as $metadata) {
            Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true] + $metadata)]);
            $this->from(route('professional.register'))->post(route('professional.register.store'), $this->professionalData() + [
                'cf-turnstile-response' => 'fixture-token',
            ])->assertSessionHasErrors('cf-turnstile-response')->assertSessionMissing('_old_input.cf-turnstile-response');
        }
        $this->assertDatabaseMissing('users', ['email' => 'profesional-turnstile@example.com']);
    }

    private function professionalData(): array
    {
        return [
            'name' => 'Profesional Turnstile',
            'email' => 'profesional-turnstile@example.com',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
            'specialty' => 'Psicopedagogía',
            'license_number' => 'TURNSTILE-TEST-001',
            'years_experience' => 5,
            'biography' => 'Perfil utilizado para probar la protección Turnstile.',
        ];
    }
}
