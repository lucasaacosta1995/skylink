<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\PassengerController;


Route::post('/reservations', [ReservationController::class,'store']);
Route::patch('/reservations/{id}/status', [ReservationController::class,'updateStatus']);
Route::get('/reservations', [ReservationController::class,'index']);
Route::get('/passengers/{id}', [PassengerController::class,'show']);