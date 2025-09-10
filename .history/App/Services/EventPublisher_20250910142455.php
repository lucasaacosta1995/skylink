<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class EventPublisher
{
    /**
     * Publica un evento al servicio realtime (HTTP ingest).
     * - Soft-fail: si falla el envío, se loguea pero NO se lanza excepción (no bloquea el flujo de negocio).
     */
    public function publish(string $channel, array $payload): void
    {
        $url = env('NODE_HTTP_INGEST', 'http://127.0.0.1:3001/ingest');

        try {
            $response = Http::timeout(3)
                ->retry(2, 200) // 2 reintentos con backoff corto
                ->withHeaders([
                    'X-Channel' => $channel,
                    'X-App'     => config('app.name', 'SkyLink'),
                ])
                ->post($url, [
                    // Incluimos el canal por si el server lo quisiera usar
                    'channel' => $channel,
                    ...$payload,
                ]);

            if ($response->successful()) {
                Log::info('publisher.http.ok', [
                    'url'     => $url,
                    'channel' => $channel,
                    'event'   => $payload['event'] ?? null,
                ]);
            } else {
                Log::warning('publisher.http.failed', [
                    'url'        => $url,
                    'channel'    => $channel,
                    'status'     => $response->status(),
                    'body'       => $response->body(),
                    'event'      => $payload['event'] ?? null,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('publisher.http.error', [
                'url'     => $url,
                'channel' => $channel,
                'event'   => $payload['event'] ?? null,
                'message' => $e->getMessage(),
            ]);
            // soft-fail: NO re-lanzamos
        }
    }
}
