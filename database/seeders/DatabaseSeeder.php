<?php

namespace Database\Seeders;

use App\Models\{Service, ServiceVariant, ServiceSchedule, Booking, User};
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $atv = Service::create(['name' => 'Поездка на квадроцикле']);
        $enduro = Service::create(['name' => 'Тур на эндуро']);

        $atv30 = ServiceVariant::create([
            'service_id' => $atv->id,
            'name' => '30 минут',
            'duration_minutes' => 30,
        ]);
        $atv60 = ServiceVariant::create([
            'service_id' => $atv->id,
            'name' => '60 минут',
            'duration_minutes' => 60,
        ]);
        $enduro60 = ServiceVariant::create([
            'service_id' => $enduro->id,
            'name' => '60 минут',
            'duration_minutes' => 60,
        ]);
        $enduro120 = ServiceVariant::create([
            'service_id' => $enduro->id,
            'name' => '120 минут',
            'duration_minutes' => 120,
        ]);

        foreach ([$atv30, $atv60, $enduro60, $enduro120] as $variant) {
            for ($weekday = 1; $weekday <= 6; $weekday++) {
                ServiceSchedule::create([
                    'service_variant_id' => $variant->id,
                    'weekday' => $weekday,
                    'start_time' => '10:00:00',
                    'end_time' => '20:00:00',
                ]);
            }
        }

        $year = (int) now('Europe/Moscow')->year;
        $d16 = Carbon::create($year, 10, 16, 0, 0, 0, 'Europe/Moscow')->toDateString();
        $d17 = Carbon::create($year, 10, 17, 0, 0, 0, 'Europe/Moscow')->toDateString();

        $makeBooking = function (ServiceVariant $variant, string $date, string $start) {
            $duration = $variant->duration_minutes + 30;
            $startC = Carbon::parse($date.' '.$start, 'Europe/Moscow');
            $endC = (clone $startC)->addMinutes($duration);
            Booking::create([
                'service_variant_id' => $variant->id,
                'customer_name' => 'Seed',
                'customer_phone' => '+7 900 000-00-00',
                'date' => $date,
                'start_time' => $startC->format('H:i:s'),
                'end_time' => $endC->format('H:i:s'),
            ]);
        };

        $makeBooking($atv30, $d16, '13:00');
        $makeBooking($atv30, $d16, '16:00');
        $makeBooking($atv30, $d17, '10:00');
        $makeBooking($atv30, $d17, '11:00');
        $makeBooking($atv30, $d17, '13:00');
        $makeBooking($atv30, $d17, '18:00');

        $makeBooking($atv60, $d16, '10:00');

        $makeBooking($enduro60, $d16, '10:00');
        $makeBooking($enduro60, $d16, '11:30');
        $makeBooking($enduro60, $d16, '18:30');

        $makeBooking($enduro120, $d17, '14:00');
    }
}
