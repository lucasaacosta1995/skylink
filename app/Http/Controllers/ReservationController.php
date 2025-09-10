<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Throwable;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $svc) {}

    /**
     * POST /api/reservations
     */
    public function store(Request $req): JsonResponse
    {
        // Validación primero (422 automática si falla)
        $data = $req->validate([
            'flight_number'                => 'required|string|max:12',
            'departure_time'               => 'required|date',
            'passengers'                   => 'array',
            'passengers.*.first_name'      => 'required|string',
            'passengers.*.last_name'       => 'required|string',
            'passengers.*.document_number' => 'nullable|string',
            'passengers.*.email'           => 'nullable|email',
        ]);

        try {
            // Normalizar datetime a formato MySQL
            $data['departure_time'] = Carbon::parse($data['departure_time'])
                ->timezone(config('app.timezone'))
                ->format('Y-m-d H:i:s');

            $r = $this->svc->create($data);

            Log::info('reservations.store.ok', [
                'reservation_id' => $r->id ?? null,
                'flight_number'  => $data['flight_number'],
                'departure_time' => $data['departure_time'],
                'passengers'     => is_array($data['passengers'] ?? null) ? count($data['passengers']) : 0,
                'ip'             => $req->ip(),
                'user_id'        => $req->user()->id ?? null,
            ]);

            return response()->json($r, 201);
        } catch (Throwable $e) {
            Log::error('reservations.store.error', [
                'flight_number'  => $data['flight_number'] ?? null,
                'departure_time' => $data['departure_time'] ?? null,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
                'ip'             => $req->ip(),
                'user_id'        => $req->user()->id ?? null,
            ]);

            return response()->json([
                'message' => 'Unexpected error creating reservation.'
            ], 500);
        }
    }

    /**
     * PATCH /api/reservations/{id}/status
     */
    public function updateStatus(Request $req, string $id): JsonResponse
    {
        // Validación primero (422 automática si falla)
        $payload = $req->validate([
            'status' => 'required|in:PENDING,CONFIRMED,CANCELLED,CHECKED_IN'
        ]);

        try {
            $r = Reservation::with('passengers')->findOrFail($id);
            $r = $this->svc->setStatus($r, $payload['status']);

            Log::info('reservations.update_status.ok', [
                'reservation_id' => $id,
                'status'         => $payload['status'],
                'ip'             => $req->ip(),
                'user_id'        => $req->user()->id ?? null,
            ]);

            return response()->json($r);
        } catch (ModelNotFoundException $e) {
            Log::warning('reservations.update_status.not_found', [
                'reservation_id' => $id
            ]);

            return response()->json([
                'message' => 'Reservation not found.'
            ], 404);
        } catch (Throwable $e) {
            Log::error('reservations.update_status.error', [
                'reservation_id' => $id,
                'status'         => $payload['status'] ?? null,
                'message'        => $e->getMessage(),
                'trace'          => $e->getTraceAsString(),
                'ip'             => $req->ip(),
                'user_id'        => $req->user()->id ?? null,
            ]);

            return response()->json([
                'message' => 'Unexpected error updating reservation status.'
            ], 500);
        }
    }

    /**
     * GET /api/reservations?status=&from=&to=
     */
    public function index(Request $req): JsonResponse
    {
        // Validar filtros opcionales
        $filters = $req->validate([
            'status' => 'nullable|in:PENDING,CONFIRMED,CANCELLED,CHECKED_IN',
            'from'   => 'nullable|date',
            'to'     => 'nullable|date',
        ]);

        try {
            $repo = app(\App\Repositories\ReservationRepository::class);
            $list = $repo->filter($filters['status'] ?? null, $filters['from'] ?? null, $filters['to'] ?? null);

            Log::info('reservations.index.ok', [
                'status' => $filters['status'] ?? null,
                'from'   => $filters['from'] ?? null,
                'to'     => $filters['to'] ?? null,
                'total'  => $list->total(),
                'page'   => $list->currentPage(),
                'ip'     => $req->ip(),
                'user_id'=> $req->user()->id ?? null,
            ]);

            return response()->json($list);
        } catch (Throwable $e) {
            Log::error('reservations.index.error', [
                'status'  => $filters['status'] ?? null,
                'from'    => $filters['from'] ?? null,
                'to'      => $filters['to'] ?? null,
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
                'ip'      => $req->ip(),
                'user_id' => $req->user()->id ?? null,
            ]);

            return response()->json([
                'message' => 'Unexpected error listing reservations.'
            ], 500);
        }
    }
}
