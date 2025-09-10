<?php
namespace App\Repositories;

use App\Domain\Entities\Passenger;
use App\Domain\Entities\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Throwable;

class PassengerRepository
{
    /**
     * Lista pasajeros con filtros opcionales.
     *
     * @param  string|null  $reservationId
     * @param  string|null  $flightNumber
     */
    public function list(?string $reservationId = null, ?string $flightNumber = null): LengthAwarePaginator
    {
        try {
            $q = Passenger::query()->with('reservation:id,flight_number,departure_time,status');

            if ($reservationId) {
                $q->where('reservation_id', $reservationId);
            }

            if ($flightNumber) {
                $q->whereHas('reservation', fn($r) => $r->where('flight_number', $flightNumber));
            }

            $page = $q->orderByDesc('created_at')->paginate(15);

            Log::info('repo.passenger.list.ok', [
                'reservation_id' => $reservationId,
                'flight_number'  => $flightNumber,
                'total'          => $page->total(),
                'page'           => $page->currentPage(),
            ]);

            return $page;
        } catch (Throwable $e) {
            Log::error('repo.passenger.list.error', [
                'reservation_id' => $reservationId,
                'flight_number'  => $flightNumber,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
            ]);
            throw $e; // Propagamos para que la capa superior decida
        }
    }

    /**
     * Lista pasajeros por reserva (paginado).
     */
    public function forReservation(string $reservationId): LengthAwarePaginator
    {
        try {
            $page = Passenger::where('reservation_id', $reservationId)
                ->orderBy('last_name')
                ->paginate(30);

            Log::info('repo.passenger.for_reservation.ok', [
                'reservation_id' => $reservationId,
                'total'          => $page->total(),
            ]);

            return $page;
        } catch (Throwable $e) {
            Log::error('repo.passenger.for_reservation.error', [
                'reservation_id' => $reservationId,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Crea un pasajero asociado a una reserva.
     */
    public function createForReservation(Reservation $reservation, array $data): Passenger
    {
        try {
            $p = $reservation->passengers()->create($data);

            Log::info('repo.passenger.create.ok', [
                'reservation_id' => $reservation->id,
                'passenger_id'   => $p->id,
                'payload_keys'   => array_keys($data),
            ]);

            return $p;
        } catch (Throwable $e) {
            Log::error('repo.passenger.create.error', [
                'reservation_id' => $reservation->id ?? null,
                'payload_keys'   => array_keys($data),
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Actualiza un pasajero.
     */
    public function update(Passenger $p, array $data): Passenger
    {
        try {
            $p->fill($data);
            $changed = array_keys($p->getDirty());
            $p->save();

            Log::info('repo.passenger.update.ok', [
                'passenger_id' => $p->id,
                'changed'      => $changed,
            ]);

            return $p;
        } catch (Throwable $e) {
            Log::error('repo.passenger.update.error', [
                'passenger_id' => $p->id ?? null,
                'payload_keys' => array_keys($data),
                'message'      => $e->getMessage(),
                'trace'        => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Elimina un pasajero.
     */
    public function delete(Passenger $p): void
    {
        try {
            $id = $p->id;
            $deleted = $p->delete();

            if ($deleted === false) {
                throw new \RuntimeException('Delete returned false');
            }

            Log::info('repo.passenger.delete.ok', [
                'passenger_id' => $id,
            ]);
        } catch (Throwable $e) {
            Log::error('repo.passenger.delete.error', [
                'passenger_id' => $p->id ?? null,
                'message'      => $e->getMessage(),
                'trace'        => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
