<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Reservation;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Carga inicial (últimas 30) para hidratar la UI
        $reservations = Reservation::withCount('passengers')
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return view('dashboard', [
            'reservations' => $reservations,
            'wsUrl'        => env('NODE_WS_URL', 'http://127.0.0.1:3001'),
        ]);
    }
}
