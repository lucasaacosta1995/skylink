<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Passenger;
use App\Domain\Entities\Reservation;
use App\Repositories\PassengerRepository;
use App\Services\PassengerService;
use Illuminate\Http\Request;

class PassengerController extends Controller
{
    public function __construct(
        private PassengerRepository $repo,
        private PassengerService $svc
    ) {}

    // GET /api/passengers?reservation_id=&flight_number=
    public function index(Request $req)
    {
        $list = $this->repo->list(
            $req->query('reservation_id'),
            $req->query('flight_number')
        );
        return response()->json($list);
    }

    // GET /api/passengers/{id}
    public function show(string $id)
    {
        $p = Passenger::with('reservation')->findOrFail($id);
        return response()->json($p);
    }

    // GET /api/reservations/{id}/passengers
    public function byReservation(string $id)
    {
        Reservation::findOrFail($id); // 404 si no existe
        $list = $this->repo->forReservation($id);
        return response()->json($list);
    }

    // POST /api/reservations/{id}/passengers
    public function storeForReservation(Request $req, string $id)
    {
        $data = $req->validate([
            'first_name'      => 'required|string',
            'last_name'       => 'required|string',
            'document_number' => 'nullable|string',
            'email'           => 'nullable|email',
        ]);

        $r = Reservation::findOrFail($id);
        $p = $this->svc->addToReservation($r, $data);

        return response()->json($p, 201);
    }

    // PATCH /api/passengers/{id}
    public function update(Request $req, string $id)
    {
        $data = $req->validate([
            'first_name'      => 'sometimes|required|string',
            'last_name'       => 'sometimes|required|string',
            'document_number' => 'nullable|string',
            'email'           => 'nullable|email',
        ]);

        $p = Passenger::findOrFail($id);
        $p = $this->svc->update($p, $data);

        return response()->json($p);
    }

    // DELETE /api/passengers/{id}
    public function destroy(string $id)
    {
        $p = Passenger::findOrFail($id);
        $this->svc->delete($p);
        return response()->json(['deleted' => true]);
    }
}
