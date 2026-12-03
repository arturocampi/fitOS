<?php

namespace Tests\Unit;

use App\Models\BodyMeasurement;
use App\Services\MeasurementService;
use PHPUnit\Framework\TestCase;

class MeasurementServiceTest extends TestCase
{
    public function test_estimates_preserve_observations_and_nulls(): void
    {
        $service = new MeasurementService();
        $m = new BodyMeasurement(['weight_kg' => 80, 'body_fat_percent' => 20]);
        $data = $service->metrics($m, 200);
        $this->assertEquals(20, $data['bmi']['value']);
        $this->assertEquals(16, $data['fat_mass_kg']['value']);
        $this->assertSame('estimated', $data['fat_mass_kg']['kind']);
        $this->assertEquals(64, $data['lean_mass_kg']['value']);
        $m->fat_mass_kg = 17;
        $this->assertEquals(17, $service->metrics($m, null)['fat_mass_kg']['value']);
        $this->assertSame('observed', $service->metrics($m, null)['fat_mass_kg']['kind']);
        $this->assertNull($service->metrics(new BodyMeasurement(), null)['weight_kg']['value']);
        $this->assertNull($service->metrics($m, 0)['bmi']['value']);
    }

    public function test_differences_handle_zero_null_and_percentage_points(): void
    {
        $s = new MeasurementService();
        $a = $s->metrics(new BodyMeasurement(['weight_kg' => 80, 'body_fat_percent' => 0]), null);
        $b = $s->metrics(new BodyMeasurement(['weight_kg' => 78, 'body_fat_percent' => 2]), null);
        $diff = $s->differences($a, $b);
        $this->assertEquals(-2, $diff['weight_kg']['absolute']);
        $this->assertEquals(-2.5, $diff['weight_kg']['relative_percent']);
        $this->assertSame('pp', $diff['body_fat_percent']['unit']);
        $this->assertNull($diff['body_fat_percent']['relative_percent']);
        $this->assertNull($diff['waist_cm']['absolute']);
    }
}
