<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;


class ReservationController extends Controller
{
    public function __construct(private ReservationService $svc) {}


    public function store(Request $req)
    {
        $data = $req->validate([
            'flight_number' => 'required|string|max:12',
            'departure_time' => 'required|date',
            'passengers'    => 'array',
            'passengers.*.first_name' => 'required|string',
            'passengers.*.last_name'  => 'required|string',
            'passengers.*.document_number' => 'nullable|string',
            'passengers.*.email' => 'nullable|email',
        ]);

        $data['departure_time'] = Carbon::parse($data['departure_time'])
            ->timezone(config('app.timezone'))   // opcional, si querés guardar en zona local
            ->format('Y-m-d H:i:s');
        $r = $this->svc->create($data);
        return response()->json($r, 201);
    }


    public function updateStatus(Request $req, string $id)
    {
        $payload = $req->validate(['status' => 'required|in:PENDING,CONFIRMED,CANCELLED,CHECKED_IN']);
        $r = Reservation::with('passengers')->findOrFail($id);
        $r = $this->svc->setStatus($r, $payload['status']);
        return response()->json($r);
    }


    public function index(Request $req)
    {
        $list = app(\App\Repositories\ReservationRepository::class)
            ->filter($req->query('status'), $req->query('from'), $req->query('to'));
        return response()->json($list);
    }
}
