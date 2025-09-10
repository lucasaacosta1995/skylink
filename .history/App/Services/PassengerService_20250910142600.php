<?php
namespace App\Services;

use App\Domain\Entities\Passenger;
use App\Domain\Entities\Reservation;
use App\Repositories\PassengerRepository;
use Illuminate\Support\Facades\Log;
use Throwable;

class PassengerService
{
    public function __construct(
        private PassengerRepository $repo,
        private EventPublisher $publisher
    ) {}

    /**
     * Agrega un pasajero y emite reservation.updated
     * @throws Throwable
     */
    public function addToReservation(Reservation $r, array $data): Passenger
    {
        try {
            $p = $this->repo->createForReservation($r, $data);

            $r = $r->fresh(['passengers']);
            $this->publisher->publish(env('SKYLINK_EVENTS_CHANNEL','skylink.events'), [
                'event' => 'reservation.updated',
                'data'  => [
                    'id'             => $r->id,
                    'status'         => $r->status,
                    'flight_number'  => $r->flight_number,
                    'departure_time' => $r->departure_time,
                    'passengers'     => $r->passengers->toArray(),
                ],
            ]);

            Log::info('service.passenger.add.ok', [
                'reservation_id' => $r->id,
                'passenger_id'   => $p->id,
            ]);

            return $p;
        } catch (Throwable $e) {
            Log::error('service.passenger.add.error', [
                'reservation_id' => $r->id ?? null,
                'payload_keys'   => array_keys($data),
                'message'        => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Actualiza pasajero y (opcional) emite reservation.updated
     * @throws Throwable
     */
    public function update(Passenger $p, array $data): Passenger
    {
        try {
            $p = $this->repo->update($p, $data);

            $r = $p->reservation()->with('passengers')->first();
            if ($r) {
                $this->publisher->publish(env('SKYLINK_EVENTS_CHANNEL','skylink.events'), [
                    'event' => 'reservation.updated',
                    'data'  => [
                        'id'             => $r->id,
                        'status'         => $r->status,
                        'flight_number'  => $r->flight_number,
                        'departure_time' => $r->departure_time,
                        'passengers'     => $r->passengers->toArray(),
                    ],
                ]);
            }

            Log::info('service.passenger.update.ok', [
                'passenger_id'   => $p->id,
                'reservation_id' => $r->id ?? null,
            ]);

            return $p;
        } catch (Throwable $e) {
            Log::error('service.passenger.update.error', [
                'passenger_id' => $p->id ?? null,
                'message'      => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Elimina pasajero y emite reservation.updated
     * @throws Throwable
     */
    public function delete(Passenger $p): void
    {
        $r = $p->reservation;

        try {
            $this->repo->delete($p);

            if ($r) {
                $r->load('passengers');
                $this->publisher->publish(env('SKYLINK_EVENTS_CHANNEL','skylink.events'), [
                    'event' => 'reservation.updated',
                    'data'  => [
                        'id'             => $r->id,
                        'status'         => $r->status,
                        'flight_number'  => $r->flight_number,
                        'departure_time' => $r->departure_time,
                        'passengers'     => $r->passengers->toArray(),
                    ],
                ]);
            }

            Log::info('service.passenger.delete.ok', [
                'passenger_id'   => $p->id ?? null,
                'reservation_id' => $r->id ?? null,
            ]);
        } catch (Throwable $e) {
            Log::error('service.passenger.delete.error', [
                'passenger_id'   => $p->id ?? null,
                'reservation_id' => $r->id ?? null,
                'message'        => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
