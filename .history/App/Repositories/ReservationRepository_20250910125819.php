<?php

namespace App\Repositories;

use App\Domain\Entities\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;


class ReservationRepository
{
    public function createWithPassengers(array $data): Reservation
    {
        return \DB::transaction(function () use ($data) {
            /** @var Reservation $r */
            $r = Reservation::create([
                'flight_number' => $data['flight_number'],
                'departure_time' => $data['departure_time'],
                'status' => 'PENDING',
            ]);
            foreach ($data['passengers'] ?? [] as $p) {
                $r->passengers()->create($p);
            }
            return $r->load('passengers');
        });
    }


    public function updateStatus(Reservation $r, string $status): Reservation
    {
        $r->update(['status' => $status]);
        return $r->fresh(['passengers']);
    }


    public function filter(?string $status, ?string $from, ?string $to): LengthAwarePaginator
    {
        $q = Reservation::query()->with('passengers');
        if ($status) $q->where('status', $status);
        if ($from) $q->where('departure_time', '>=', $from);
        if ($to) $q->where('departure_time', '<=', $to);
        return $q->orderBy('departure_time', 'desc')->paginate(15);
    }
}
