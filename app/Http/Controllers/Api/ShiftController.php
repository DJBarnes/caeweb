<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * "My Hours": clocking in and out, and the logged-in user's shifts.
 *
 * Pay periods are two weeks, Monday to Sunday, starting on even ISO weeks
 * (as in the original).
 */
class ShiftController extends Controller
{
    public function index(Request $request): Collection
    {
        $period = $this->payPeriod();
        $start = CarbonImmutable::parse($request->input('start', $period['start']))->startOfDay();
        $end = CarbonImmutable::parse($request->input('end', $period['end']))->endOfDay();

        return Shift::where('eid', $request->user()->id)
            ->where('clockIn', '>=', $start)
            ->where('clockIn', '<=', $end)
            ->orderBy('clockIn')
            ->get()
            ->map(fn (Shift $shift) => $this->present($shift));
    }

    /** The current pay period's first and last day, as m/d/Y. */
    public function payPeriod(): array
    {
        $today = CarbonImmutable::today();
        $monday = $today->startOfWeek();
        $start = $today->isoWeek() % 2 === 0 ? $monday : $monday->subWeek();

        return ['start' => $start->format('m/d/Y'), 'end' => $start->addDays(13)->format('m/d/Y')];
    }

    public function serverTime(): array
    {
        $now = now();

        return ['date' => $now->format('Y-m-d H:i:s.u'), 'timezone_type' => 3, 'timezone' => $now->tzName];
    }

    public function clockIn(Request $request): array
    {
        $open = Shift::where('eid', $request->user()->id)->whereNull('clockOut')->first();
        abort_if($open !== null, 422, 'You are already clocked in.');

        $shift = Shift::create(['eid' => $request->user()->id, 'clockIn' => now()->format('Y-m-d H:i:s')]);

        return $this->present($shift);
    }

    public function clockOut(Request $request): array
    {
        $shift = Shift::where('eid', $request->user()->id)->whereNull('clockOut')->findOrFail($request->input('id'));
        $shift->update(['clockOut' => now()->format('Y-m-d H:i:s')]);

        return $this->present($shift);
    }

    /** A shift as the page expects it, with its length as "HH:MM" in timeRec. */
    private function present(Shift $shift): array
    {
        $data = $shift->toArray();
        $data['clockOut'] ??= '0000-00-00 00:00:00';

        if ($shift->clockOut === null) {
            $data['timeRec'] = 'N/A';
        } else {
            $minutes = (int) CarbonImmutable::parse($shift->clockIn)->diffInMinutes(CarbonImmutable::parse($shift->clockOut));
            $data['timeRec'] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $data;
    }
}
