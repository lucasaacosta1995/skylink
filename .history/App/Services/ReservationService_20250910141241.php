<?php

namespace App\Services;

use App\Domain\Entities\Reservation;
use App\Domain\Entities\Notification;
use App\Repositories\ReservationRepository;


class ReservationService
{
    public function __construct(
        private ReservationRepository $repo,
        private EventPublisher $publisher
    ) {}


    public function create(array $data): Reservation
    {
        $r = $this->repo->createWithPassengers($data);
        Notification::create(['type' => 'reservation.created', 'payload' => ['id' => $r->id]]);
        $this->publisher->publish(config('database.redis.options.channel', env('SKYLINK_EVENTS_CHANNEL', 'skylink.events')), [
            'event' => 'reservation.created',
            'data' => $r->toArray(),
        ]);
        return $r;
    }


    /**
     * 
     */
    public function setStatus(Reservation $r, string $status): Reservation
    {
        $r = $this->repo->updateStatus($r, $status);
        Notification::create(['type' => 'reservation.updated', 'payload' => ['id' => $r->id, 'status' => $r->status]]);
        $this->publisher->publish(env('SKYLINK_EVENTS_CHANNEL', 'skylink.events'), [
            'event' => 'reservation.updated',
            'data' => [
                'id' => $r->id,
                'status' => $r->status,
                'passengers' => $r->passengers->toArray()
            ],
        ]);
        return $r;
    }
}
