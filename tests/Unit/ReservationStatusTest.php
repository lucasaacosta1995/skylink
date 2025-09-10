<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\ReservationService;
use App\Repositories\ReservationRepository;
use App\Services\EventPublisher;
use App\Domain\Entities\Reservation;


class ReservationServiceTest extends TestCase
{
    use RefreshDatabase;


    public function test_create_reservation_sets_pending_and_publishes_event(): void
    {
        $publisher = $this->createMock(EventPublisher::class);
        $publisher->expects($this->once())->method('publish');
        $svc = new ReservationService(new ReservationRepository, $publisher);


        $r = $svc->create([
            'flight_number' => 'SKY123',
            'departure_time' => now()->addDay()->toDateTimeString(),
            'passengers' => [['first_name' => 'A', 'last_name' => 'B']]
        ]);


        $this->assertEquals('PENDING', $r->status);
        $this->assertCount(1, $r->passengers);
        $this->assertDatabaseHas('reservations', ['id' => $r->id]);
    }
}
