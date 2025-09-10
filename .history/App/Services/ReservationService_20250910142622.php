<?php

namespace App\Services;

use App\Domain\Entities\Reservation;
use App\Domain\Entities\Notification;
use App\Repositories\ReservationRepository;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReservationService
{
    public function __construct(
        private ReservationRepository $repo,
        private EventPublisher $publisher
    ) {}

    /**
     * Crea reserva (+ pasajeros), persiste notificación y publica evento.
     * @throws Throwable
     */
    public function create(array $data): Reservation
    {
        try {
            $r = $this->repo->createWithPassengers($data);

            Notification::create([
                'type'    => 'reservation.created',
                'payload' => ['id' => $r->id],
            ]);

            $channel = env('SKYLINK_EVENTS_CHANNEL', 'skylink.events');
            $this->publisher->publish($channel, [
                'event' => 'reservation.created',
                'data'  => $r->toArray(),
            ]);

            Log::info('service.reservation.create.ok', [
                'reservation_id' => $r->id,
                'passengers'     => $r->passengers->count(),
            ]);

            return $r;
        } catch (Throwable $e) {
            Log::error('service.reservation.create.error', [
                'flight_number'  => $data['flight_number'] ?? null,
                'departure_time' => $data['departure_time'] ?? null,
                'message'        => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Cambia estado, persiste notificación y publica evento.
     * @throws Throwable
     */
    public function setStatus(Reservation $r, string $status): Reservation
    {
        try {
            $r = $this->repo->updateStatus($r, $status);

            Notification::create([
                'type'    => 'reservation.updated',
                'payload' => ['id' => $r->id, 'status' => $r->status],
            ]);

            $channel = env('SKYLINK_EVENTS_CHANNEL', 'skylink.events');
            $this->publisher->publish($channel, [
                'event' => 'reservation.updated',
                'data'  => [
                    'id'         => $r->id,
                    'status'     => $r->status,
                    'passengers' => $r->passengers->toArray(),
                ],
            ]);

            Log::info('service.reservation.set_status.ok', [
                'reservation_id' => $r->id,
                'status'         => $r->status,
            ]);

            return $r;
        } catch (Throwable $e) {
            Log::error('service.reservation.set_status.error', [
                'reservation_id' => $r->id ?? null,
                'to'             => $status,
                'message'        => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
