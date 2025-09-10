<?php
namespace App\Repositories;

use App\Domain\Entities\Passenger;
use App\Domain\Entities\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PassengerRepository
{
    public function list(?string $reservationId = null, ?string $flightNumber = null): LengthAwarePaginator
    {
        $q = Passenger::query()->with('reservation:id,flight_number,departure_time,status');

        if ($reservationId) {
            $q->where('reservation_id', $reservationId);
        }

        if ($flightNumber) {
            $q->whereHas('reservation', fn($r) => $r->where('flight_number', $flightNumber));
        }

        return $q->orderByDesc('created_at')->paginate(15);
    }

    public function forReservation(string $reservationId): LengthAwarePaginator
    {
        return Passenger::where('reservation_id', $reservationId)
            ->orderBy('last_name')
            ->paginate(30);
    }

    public function createForReservation(Reservation $reservation, array $data): Passenger
    {
        return $reservation->passengers()->create($data);
    }

    public function update(Passenger $p, array $data): Passenger
    {
        $p->update($data);
        return $p;
    }

    public function delete(Passenger $p): void
    {
        $p->delete();
    }
}
