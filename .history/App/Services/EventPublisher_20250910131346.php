<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

class EventPublisher
{
    public function publish(string $channel, array $payload): void
    {
        $url = env('NODE_HTTP_INGEST', 'http://127.0.0.1:3001/ingest');
        Http::post($url, $payload);
    }
}
