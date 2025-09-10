<?php

namespace App\Repositories;

use App\Domain\Entities\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Throwable;

class ReservationRepository
{
    /**
     * Crea una reserva y sus pasajeros en una transacción.
     *
     * @param  array  $data  flight_number, departure_time (Y-m-d H:i:s), passengers[]
     * @throws Throwable
     */
    public function createWithPassengers(array $data): Reservation
    {
        try {
            $res = DB::transaction(function () use ($data) {
                /** @var Reservation $r */
                $r = Reservation::create([
                    'flight_number'  => $data['flight_number'],
                    'departure_time' => $data['departure_time'],
                    'status'         => 'PENDING',
                ]);

                // Inserción eficiente en lote (si hay pasajeros)
                if (!empty($data['passengers']) && is_array($data['passengers'])) {
                    $r->passengers()->createMany($data['passengers']);
                }

                return $r->load('passengers');
            });

            Log::info('repo.reservation.create.ok', [
                'reservation_id' => $res->id,
                'flight_number'  => $res->flight_number,
                'departure_time' => $res->departure_time,
                'passengers'     => $res->passengers->count(),
            ]);

            return $res;
        } catch (Throwable $e) {
            Log::error('repo.reservation.create.error', [
                'flight_number'  => $data['flight_number'] ?? null,
                'departure_time' => $data['departure_time'] ?? null,
                'passengers_len' => isset($data['passengers']) && is_array($data['passengers']) ? count($data['passengers']) : 0,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Actualiza el estado de una reserva y devuelve la entidad refrescada con pasajeros.
     *
     * @throws Throwable
     */
    public function updateStatus(Reservation $r, string $status): Reservation
    {
        try {
            $prev = $r->getOriginal('status');
            $r->status = $status;
            $r->save();

            $fresh = $r->fresh(['passengers']);

            Log::info('repo.reservation.update_status.ok', [
                'reservation_id' => $r->id,
                'from'           => $prev,
                'to'             => $status,
                'passengers'     => $fresh?->passengers?->count(),
            ]);

            return $fresh;
        } catch (Throwable $e) {
            Log::error('repo.reservation.update_status.error', [
                'reservation_id' => $r->id ?? null,
                'to'             => $status,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Filtro de reservas con paginación y orden por departure_time DESC.
     * Acepta filtros opcionales: status, from, to (fechas parseables).
     *
     * @throws Throwable
     */
    public function filter(?string $status, ?string $from, ?string $to): LengthAwarePaginator
    {
        // Normalizamos fechas si vienen en ISO/otros formatos
        $fromDt = $from ? Carbon::parse($from)->format('Y-m-d H:i:s') : null;
        $toDt   = $to   ? Carbon::parse($to)->format('Y-m-d H:i:s')   : null;

        try {
            $q = Reservation::query()->with('passengers')
                ->when($status, fn($q) => $q->where('status', $status))
                ->when($fromDt, fn($q) => $q->where('departure_time', '>=', $fromDt))
                ->when($toDt,   fn($q) => $q->where('departure_time', '<=', $toDt));

            // Usa índice compuesto (status, departure_time) cuando corresponde.
            $page = $q->orderBy('departure_time', 'desc')->paginate(15);

            Log::info('repo.reservation.filter.ok', [
                'status' => $status,
                'from'   => $fromDt,
                'to'     => $toDt,
                'total'  => $page->total(),
                'page'   => $page->currentPage(),
            ]);

            return $page;
        } catch (Throwable $e) {
            Log::error('repo.reservation.filter.error', [
                'status'  => $status,
                'from'    => $from,
                'to'      => $to,
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
