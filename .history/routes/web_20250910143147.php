<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;

Route::get('/', [DashboardController::class,'index'])->name('dashboard');



Route::get('/dashboard/reservations/{id}', function(string $id){
    return Reservation::with('passengers')->findOrFail($id);
})->name('api.dashboard.reservation');