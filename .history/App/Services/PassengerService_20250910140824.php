<?php
namespace App\Services;

use App\Domain\Entities\Passenger;
use App\Domain\Entities\Reservation;
use App\Repositories\PassengerRepository;

class PassengerService
{
    public function __construct(
        private PassengerRepository $repo,
        private EventPublisher $publisher
    ) {}

    public function addToReservation(Reservation $r, array $data): Passenger
    {
        $p = $this->repo->createForReservation($r, $data);

        // Emitimos un 'reservation.updated' para que el dashboard se refresque
        $r = $r->fresh(['passengers']);
        $this->publisher->publish(env('SKYLINK_EVENTS_CHANNEL','skylink.events'), [
            'event' => 'reservation.updated',
            'data'  => [
                'id'         => $r->id,
                'status'     => $r->status,
                'flight_number' => $r->flight_number,
                'departure_time'=> $r->departure_time,
                'passengers' => $r->passengers->toArray()
            ],
        ]);

        return $p;
    }

    public function update(Passenger $p, array $data): Passenger
    {
        $p = $this->repo->update($p, $data);

        // Opcional: refrescar reserva en dashboard
        $r = $p->reservation()->with('passengers')->first();
        if ($r) {
            $this->publisher->publish(env('SKYLINK_EVENTS_CHANNEL','skylink.events'), [
                'event' => 'reservation.updated',
                'data'  => [
                    'id' => $r->id,
                    'status' => $r->status,
                    'flight_number' => $r->flight_number,
                    'departure_time'=> $r->departure_time,
                    'passengers' => $r->passengers->toArray()
                ],
            ]);
        }

        return $p;
    }

    public function delete(Passenger $p): void
    {
        $r = $p->reservation;
        $this->repo->delete($p);

        if ($r) {
            $r->load('passengers');
            $this->publisher->publish(env('SKYLINK_EVENTS_CHANNEL','skylink.events'), [
                'event' => 'reservation.updated',
                'data'  => [
                    'id' => $r->id,
                    'status' => $r->status,
                    'flight_number' => $r->flight_number,
                    'departure_time'=> $r->departure_time,
                    'passengers' => $r->passengers->toArray()
                ],
            ]);
        }
    }
}
