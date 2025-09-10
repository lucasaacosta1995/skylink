<?php
namespace App\Services;
use Illuminate\Support\Facades\Redis;


class EventPublisher
{
public function publish(string $channel, array $payload): void
{
Redis::publish($channel, json_encode($payload));
}
}