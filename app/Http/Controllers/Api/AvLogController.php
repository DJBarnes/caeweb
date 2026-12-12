<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AvLog;
use App\Models\CeasRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** The A/V Log: notes about each room's audio/visual equipment. */
class AvLogController extends Controller
{
    /** Rooms of one type (?type=1..4), for the A/V Log's tabs. */
    public function rooms(Request $request): Collection
    {
        return CeasRoom::where('type', (int) $request->input('type'))->orderBy('name')->get();
    }

    /** A room's notes (?room=<name>). */
    public function index(Request $request): Collection
    {
        return AvLog::where('room_name', (string) $request->input('room'))->orderBy('created_at')->get();
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'room_name' => ['required', 'string', 'exists:ceas_rooms,name'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $entry = AvLog::create($input + ['username' => $request->user()->fullname]);

        return response()->json($entry, 201);
    }
}
