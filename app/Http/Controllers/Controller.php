<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\{Service, ServiceVariant, ServiceSchedule, Booking};
use Inertia\Inertia;
use Carbon\Carbon;

abstract class Controller
{
    
    public function index()
    {
        $services = Service::with('variants:id,service_id,name,duration_minutes')->get(['id','name']);
        return Inertia::render('Booking/Index', [
            'services' => $services,
        ]);
    }

    public function week(Request $request)
    {
        $date = Carbon::parse($request->query('date', now()->toDateString()), 'Europe/Moscow');
        $startOfWeek = (clone $date)->startOfWeek(Carbon::MONDAY);
        $days = [];
        for ($i=0; $i<7; $i++) {
            $d = (clone $startOfWeek)->addDays($i);
            $days[] = [
                'date' => $d->toDateString(),
                'weekday' => (int) $d->dayOfWeek,
                'isSunday' => $d->isSunday(),
            ];
        }
        return response()->json($days);
    }

    public function slots(Request $request, ServiceVariant $variant)
    {
        $date = Carbon::parse($request->query('date'), 'Europe/Moscow');
        if ($date->isSunday()) {
            return response()->json([]);
        }
        $weekday = $date->dayOfWeekIso; 
        if ($weekday === 7) { 
            return response()->json([]);
        }
        $schedule = ServiceSchedule::where('service_variant_id', $variant->id)
            ->where('weekday', $weekday)
            ->first();
        if (!$schedule) {
            return response()->json([]);
        }
        $slotLength = $variant->duration_minutes + 30;
        $start = Carbon::parse($date->toDateString().' '.$schedule->start_time, 'Europe/Moscow');
        $end = Carbon::parse($date->toDateString().' '.$schedule->end_time, 'Europe/Moscow');
        $bookings = Booking::where('service_variant_id', $variant->id)
            ->whereDate('date', $date->toDateString())
            ->get(['start_time','end_time']);

        $slots = [];
        for ($t = clone $start; $t->lt($end); $t->addMinutes($slotLength)) {
            $slotStart = clone $t;
            $slotEnd = (clone $slotStart)->addMinutes($slotLength);
            if ($slotEnd->gt($end)) { break; }
            $overlap = $bookings->first(function ($b) use ($slotStart, $slotEnd, $date) {
                $bStart = Carbon::parse($date->toDateString().' '.$b->start_time, 'Europe/Moscow');
                $bEnd = Carbon::parse($date->toDateString().' '.$b->end_time, 'Europe/Moscow');
                return $slotStart->lt($bEnd) && $slotEnd->gt($bStart);
            });
            if (!$overlap) {
                $slots[] = $slotStart->format('H:i');
            }
        }
        return response()->json($slots);
    }

    public function book(Request $request, ServiceVariant $variant)
    {
        $data = $request->validate([
            'date' => ['required','date'],
            'time' => ['required'],
            'customer_name' => ['required','string','max:255'],
            'customer_phone' => ['required','string','max:255'],
        ]);
        $date = Carbon::parse($data['date'], 'Europe/Moscow');
        if ($date->isSunday()) {
            return response()->json(['message' => 'В воскресенье недоступно'], 422);
        }
        $weekday = $date->dayOfWeekIso;
        if ($weekday === 7) {
            return response()->json(['message' => 'В воскресенье недоступно'], 422);
        }
        $schedule = ServiceSchedule::where('service_variant_id', $variant->id)
            ->where('weekday', $weekday)->first();
        if (!$schedule) {
            return response()->json(['message' => 'Нет расписания'], 422);
        }
        $slotLength = $variant->duration_minutes + 30;
        $startTime = Carbon::parse($data['date'].' '.$data['time'], 'Europe/Moscow');
        $endTime = (clone $startTime)->addMinutes($slotLength);
        $windowStart = Carbon::parse($data['date'].' '.$schedule->start_time, 'Europe/Moscow');
        $windowEnd = Carbon::parse($data['date'].' '.$schedule->end_time, 'Europe/Moscow');
        if ($startTime->lt($windowStart) || $endTime->gt($windowEnd)) {
            return response()->json(['message' => 'Вне рабочего времени'], 422);
        }

        return DB::transaction(function () use ($variant, $date, $startTime, $endTime, $data) {
            $existing = Booking::where('service_variant_id', $variant->id)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->get();
            $overlap = $existing->first(function ($b) use ($date, $startTime, $endTime) {
                $bStart = Carbon::parse($date->toDateString().' '.$b->start_time, 'Europe/Moscow');
                $bEnd = Carbon::parse($date->toDateString().' '.$b->end_time, 'Europe/Moscow');
                return $startTime->lt($bEnd) && $endTime->gt($bStart);
            });
            if ($overlap) {
                return response()->json(['message' => 'Слот уже занят'], 409);
            }
            $booking = Booking::create([
                'service_variant_id' => $variant->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'date' => $date->toDateString(),
                'start_time' => $startTime->format('H:i:s'),
                'end_time' => $endTime->format('H:i:s'),
            ]);
            return response()->json(['id' => $booking->id]);
        });
    }
}
