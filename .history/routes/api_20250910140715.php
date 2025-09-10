<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\PassengerController;

Route::post('/reservations', [ReservationController::class,'store']);
Route::patch('/reservations/{id}/status', [ReservationController::class,'updateStatus']);
Route::get('/reservations', [ReservationController::class,'index']);

// Pasajeros (CRUD + listados)
Route::get('/passengers', [PassengerController::class,'index']); // ?reservation_id=&flight_number=
Route::get('/passengers/{id}', [PassengerController::class,'show']);
Route::patch('/passengers/{id}', [PassengerController::class,'update']);
Route::delete('/passengers/{id}', [PassengerController::class,'destroy']);

// Por reserva (lista + alta)
Route::get('/reservations/{id}/passengers', [PassengerController::class,'byReservation']);
Route::post('/reservations/{id}/passengers', [PassengerController::class,'storeForReservation']);

// Endpoint interno para el dashboard (detalle con pasajeros)
Route::get('/dashboard/reservations/{id}', function(string $id){
    return \App\Models\Reservation::with('passengers')->findOrFail($id);
});
