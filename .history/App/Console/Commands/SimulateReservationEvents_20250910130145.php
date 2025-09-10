/**

Ejecuta: php artisan skylink:simulate --interval=5 (loop infinito) o con --iterations=10

*/

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Domain\Entities\Reservation;
use App\Services\ReservationService;


class SimulateReservationEvents extends Command
{
    protected $signature = 'skylink:simulate {--interval=5} {--iterations=0}';
    protected $description = 'Cada N segundos cambia aleatoriamente estado de una reserva y publica evento';


    public function handle(ReservationService $svc): int
    {
        $i = 0;
        $it = (int)$this->option('iterations');
        $interval = (int)$this->option('interval');
        $statuses = ['CONFIRMED', 'CANCELLED', 'CHECKED_IN'];
        $this->info("Simulando eventos cada {$interval}s...");
        while ($it === 0 || $i < $it) {
            $r = Reservation::inRandomOrder()->first();
            if ($r) {
                $status = $statuses[array_rand($statuses)];
                $svc->setStatus($r, $status);
                $this->line("[emit] reservation.updated id={$r->id} status={$status}");
            }
            sleep($interval);
            $i++;
        }
        return self::SUCCESS;
    }
}
