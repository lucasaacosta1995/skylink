<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;


class ReservationStatusTest extends TestCase
{
    use RefreshDatabase;


    public function test_change_status_endpoint(): void
    {
        $r = \App\Domain\Entities\Reservation::create([
            'flight_number' => 'SKY999',
            'departure_time' => now(),
            'status' => 'PENDING'
        ]);
        $resp = $this->patchJson("/api/reservations/{$r->id}/status", ['status' => 'CONFIRMED']);
        $resp->assertOk()->assertJsonPath('status', 'CONFIRMED');
    }
}
