<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Passenger;


class PassengerController extends Controller
{
    public function show(string $id)
    {
        return response()->json(Passenger::findOrFail($id));
    }
}
