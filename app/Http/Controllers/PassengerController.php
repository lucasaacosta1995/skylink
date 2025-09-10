<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Passenger;
use App\Domain\Entities\Reservation;
use App\Repositories\PassengerRepository;
use App\Services\PassengerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Throwable;

class PassengerController extends Controller
{
    public function __construct(
        private PassengerRepository $repo,
        private PassengerService $svc
    ) {}

    /**
     * GET /api/passengers?reservation_id=&flight_number=
     */
    public function index(Request $req): JsonResponse
    {
        try {
            $reservationId = $req->query('reservation_id');
            $flightNumber  = $req->query('flight_number');

            $list = $this->repo->list($reservationId, $flightNumber);

            Log::info('passengers.index.ok', [
                'reservation_id' => $reservationId,
                'flight_number'  => $flightNumber,
                'total'          => $list->total(),
                'page'           => $list->currentPage(),
                'ip'             => $req->ip(),
                'user_id'        => $req->user()->id ?? null,
            ]);

            return response()->json($list);
        } catch (Throwable $e) {
            Log::error('passengers.index.error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
                'ip'      => $req->ip(),
                'user_id' => $req->user()->id ?? null,
            ]);

            return response()->json([
                'message' => 'Unexpected error listing passengers.'
            ], 500);
        }
    }

    /**
     * GET /api/passengers/{id}
     */
    public function show(string $id): JsonResponse
    {
        try {
            $p = Passenger::with('reservation')->findOrFail($id);

            Log::info('passengers.show.ok', [
                'passenger_id' => $id,
            ]);

            return response()->json($p);
        } catch (ModelNotFoundException $e) {
            Log::warning('passengers.show.not_found', ['passenger_id' => $id]);

            return response()->json([
                'message' => 'Passenger not found.'
            ], 404);
        } catch (Throwable $e) {
            Log::error('passengers.show.error', [
                'passenger_id' => $id,
                'message'      => $e->getMessage(),
                'trace'        => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Unexpected error getting passenger.'
            ], 500);
        }
    }

    /**
     * GET /api/reservations/{id}/passengers
     */
    public function byReservation(string $id): JsonResponse
    {
        try {
            // Verifica existencia de la reserva (404 si no existe)
            Reservation::findOrFail($id);

            $list = $this->repo->forReservation($id);

            Log::info('passengers.by_reservation.ok', [
                'reservation_id' => $id,
                'total'          => $list->total(),
            ]);

            return response()->json($list);
        } catch (ModelNotFoundException $e) {
            Log::warning('passengers.by_reservation.not_found', [
                'reservation_id' => $id
            ]);

            return response()->json([
                'message' => 'Reservation not found.'
            ], 404);
        } catch (Throwable $e) {
            Log::error('passengers.by_reservation.error', [
                'reservation_id' => $id,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Unexpected error listing passengers for reservation.'
            ], 500);
        }
    }

    /**
     * POST /api/reservations/{id}/passengers
     */
    public function storeForReservation(Request $req, string $id): JsonResponse
    {
        try {
            $data = $req->validate([
                'first_name'      => 'required|string',
                'last_name'       => 'required|string',
                'document_number' => 'nullable|string',
                'email'           => 'nullable|email',
            ]);

            $r = Reservation::findOrFail($id);
            $p = $this->svc->addToReservation($r, $data);

            Log::info('passengers.store.ok', [
                'reservation_id' => $id,
                'passenger_id'   => $p->id,
                'payload_keys'   => array_keys($data),
                'ip'             => $req->ip(),
                'user_id'        => $req->user()->id ?? null,
            ]);

            return response()->json($p, 201);
        } catch (ModelNotFoundException $e) {
            Log::warning('passengers.store.reservation_not_found', [
                'reservation_id' => $id
            ]);

            return response()->json([
                'message' => 'Reservation not found.'
            ], 404);
        } catch (Throwable $e) {
            Log::error('passengers.store.error', [
                'reservation_id' => $id,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Unexpected error creating passenger.'
            ], 500);
        }
    }

    /**
     * PATCH /api/passengers/{id}
     */
    public function update(Request $req, string $id): JsonResponse
    {
        try {
            $data = $req->validate([
                'first_name'      => 'sometimes|required|string',
                'last_name'       => 'sometimes|required|string',
                'document_number' => 'nullable|string',
                'email'           => 'nullable|email',
            ]);

            $p = Passenger::findOrFail($id);
            $p = $this->svc->update($p, $data);

            Log::info('passengers.update.ok', [
                'passenger_id' => $id,
                'payload_keys' => array_keys($data),
                'ip'           => $req->ip(),
                'user_id'      => $req->user()->id ?? null,
            ]);

            return response()->json($p);
        } catch (ModelNotFoundException $e) {
            Log::warning('passengers.update.not_found', ['passenger_id' => $id]);

            return response()->json([
                'message' => 'Passenger not found.'
            ], 404);
        } catch (Throwable $e) {
            Log::error('passengers.update.error', [
                'passenger_id' => $id,
                'message'      => $e->getMessage(),
                'trace'        => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Unexpected error updating passenger.'
            ], 500);
        }
    }

    /**
     * DELETE /api/passengers/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $p = Passenger::findOrFail($id);
            $this->svc->delete($p);

            Log::info('passengers.destroy.ok', [
                'passenger_id' => $id,
            ]);

            return response()->json(['deleted' => true]);
        } catch (ModelNotFoundException $e) {
            Log::warning('passengers.destroy.not_found', ['passenger_id' => $id]);

            return response()->json([
                'message' => 'Passenger not found.'
            ], 404);
        } catch (Throwable $e) {
            Log::error('passengers.destroy.error', [
                'passenger_id' => $id,
                'message'      => $e->getMessage(),
                'trace'        => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Unexpected error deleting passenger.'
            ], 500);
        }
    }
}
