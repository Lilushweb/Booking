<?php

namespace Tests\Feature;

use App\Models\{Service, ServiceVariant, ServiceSchedule, Booking};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $service = Service::create(['name' => 'Test Service']);
        $v30 = ServiceVariant::create(['service_id' => $service->id, 'name' => '30', 'duration_minutes' => 30]);
        $v60 = ServiceVariant::create(['service_id' => $service->id, 'name' => '60', 'duration_minutes' => 60]);
        foreach ([$v30, $v60] as $v) {
            for ($weekday = 1; $weekday <= 6; $weekday++) {
                ServiceSchedule::create([
                    'service_variant_id' => $v->id,
                    'weekday' => $weekday,
                    'start_time' => '10:00:00',
                    'end_time' => '20:00:00',
                ]);
            }
        }
    }

    public function test_week_endpoint_returns_seven_days(): void
    {
        $resp = $this->getJson('/api/week?date=2025-10-16');
        $resp->assertOk();
        $days = $resp->json();
        $this->assertCount(7, $days);
        $this->assertArrayHasKey('isSunday', $days[0]);
    }

    public function test_slots_respect_schedule_and_existing_bookings(): void
    {
        $variant = ServiceVariant::first();
        $date = '2025-10-16'; 
        Booking::create([
            'service_variant_id' => $variant->id,
            'customer_name' => 'A',
            'customer_phone' => '1',
            'date' => $date,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
        ]);

        $resp = $this->getJson('/api/variants/'.$variant->id.'/slots?date='.$date);
        $resp->assertOk();
        $slots = $resp->json();
        $this->assertNotContains('13:00', $slots);
        $this->assertContains('12:00', $slots);
        $this->assertContains('14:00', $slots);
    }

    public function test_slots_blocked_on_sunday(): void
    {
        $variant = ServiceVariant::first();
        $resp = $this->getJson('/api/variants/'.$variant->id.'/slots?date=2025-10-19');
        $resp->assertOk()->assertExactJson([]);
    }

    public function test_booking_success(): void
    {
        $variant = ServiceVariant::first();
        $payload = [
            'date' => '2025-10-16',
            'time' => '10:00',
            'customer_name' => 'John',
            'customer_phone' => '123',
        ];
        $resp = $this->postJson('/api/variants/'.$variant->id.'/book', $payload);
        $resp->assertOk();
        $this->assertDatabaseHas('bookings', [
            'service_variant_id' => $variant->id,
            'date' => '2025-10-16',
            'start_time' => '10:00:00',
        ]);
    }

    public function test_booking_conflict_returns_409(): void
    {
        $variant = ServiceVariant::first();
        Booking::create([
            'service_variant_id' => $variant->id,
            'customer_name' => 'A',
            'customer_phone' => '1',
            'date' => '2025-10-16',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00', 
        ]);
        $payload = [
            'date' => '2025-10-16',
            'time' => '10:00',
            'customer_name' => 'John',
            'customer_phone' => '123',
        ];
        $this->postJson('/api/variants/'.$variant->id.'/book', $payload)->assertStatus(409);
    }

    public function test_booking_rejects_outside_working_window(): void
    {
        $variant = ServiceVariant::first();
        $payload = [
            'date' => '2025-10-16',
            'time' => '09:00', 
            'customer_name' => 'John',
            'customer_phone' => '123',
        ];
        $this->postJson('/api/variants/'.$variant->id.'/book', $payload)->assertStatus(422);
    }

    public function test_booking_rejects_sunday(): void
    {
        $variant = ServiceVariant::first();
        $payload = [
            'date' => '2025-10-19', 
            'time' => '10:00',
            'customer_name' => 'John',
            'customer_phone' => '123',
        ];
        $this->postJson('/api/variants/'.$variant->id.'/book', $payload)->assertStatus(422);
    }
}


