<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ValidTurnstile implements ValidationRule
{
    private const SITEVERIFY_CODES = [
        'missing-input-secret', 'invalid-input-secret', 'missing-input-response',
        'invalid-input-response', 'bad-request', 'timeout-or-duplicate', 'internal-error',
    ];

    public function __construct(private string $action) {}

    public static function isConfigured(): bool
    {
        $siteKey = config('services.turnstile.site_key');
        $secretKey = config('services.turnstile.secret_key');
        $verifyUrl = config('services.turnstile.verify_url');

        // Cloudflare test responses do not carry the hostname and action required here.
        return filled($siteKey) && is_string($siteKey) && !preg_match('/^[123]x0{20}[A-Z]{2}$/D', $siteKey)
            && filled($secretKey) && is_string($secretKey) && !preg_match('/^[123]x0{31}AA$/D', $secretKey)
            && filled($verifyUrl) && is_string($verifyUrl);
    }
    /**
     * Comprobar el desafío de protección contra bots.
     *
     * @param  Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (! is_string($value) || trim($value) === '' || strlen($value) > 2048) {
            $fail('Completa la verificación de seguridad antes de continuar.');

            return;
        }

        if (!self::isConfigured()) {
            $fail(
                'La verificación de seguridad no está disponible en este entorno. Contacta con soporte.'
            );

            return;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(8)
                ->retry(2, 150, fn (Throwable $error): bool => $error instanceof ConnectionException
                    || ($error instanceof RequestException && $error->response->serverError()), throw: false)
                ->post(config('services.turnstile.verify_url'), [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                    'idempotency_key' => (string) Str::uuid(),
                ]);
        } catch (ConnectionException $error) {
            // Laravel wraps Guzzle transport errors. Retain only the numeric cURL code.
            $transport = preg_match('/^cURL error (\d{1,3}):/', $error->getMessage(), $match)
                ? ['transport_code' => (int) $match[1]] : [];
            $this->diagnose('connection_failure', $transport);
            $fail('No se pudo conectar con el servicio de verificación. Inténtalo nuevamente.');

            return;
        } catch (Throwable) {
            $this->diagnose('client_failure');
            $fail('No fue posible validar la solicitud. Inténtalo nuevamente.');

            return;
        }

        if ($response->json('success') !== true || ! $response->successful()) {
            $codes = array_values(array_filter((array) $response->json('error-codes', []),
                fn ($code) => in_array($code, self::SITEVERIFY_CODES, true)));
            $this->diagnose('rejected', ['http_status' => $response->status(), 'error_codes' => $codes]);
            if (array_intersect($codes, ['missing-input-secret', 'invalid-input-secret', 'bad-request'])) {
                $fail('La verificación de seguridad no está disponible. Contacta con soporte.');
            } elseif ($response->serverError() || $response->status() === 429 || $codes === [] || in_array('internal-error', $codes, true)) {
                $fail('La verificación de seguridad no está disponible. Inténtalo más tarde.');
            } else {
                $fail('La verificación caducó o no es válida. Completa el nuevo desafío.');
            }

            return;
        }

        $action = $response->json('action');
        $hostname = $response->json('hostname');
        if ($action !== $this->action || $hostname !== request()->getHost()) {
            $this->diagnose('metadata_mismatch', [
                'action' => is_string($action) && preg_match('/^[a-z0-9_-]{1,32}$/iD', $action) ? $action : null,
                'hostname' => is_string($hostname) && strlen($hostname) <= 253
                    && (filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || filter_var($hostname, FILTER_VALIDATE_IP))
                    ? $hostname : null,
            ]);
            $fail('La verificación no corresponde a este formulario o dominio. Si el problema continúa, contacta con soporte.');
        }
    }

    private function diagnose(string $result, array $details = []): void
    {
        if (config('services.turnstile.diagnostics')) {
            Log::warning('Turnstile Siteverify', [
                'result' => $result,
                'expected_action' => $this->action,
                'expected_hostname' => request()->getHost(),
            ] + $details);
        }
    }
}
