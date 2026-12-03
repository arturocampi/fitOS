<?php

namespace Tests\Unit;

use App\Services\ArboleafReportParser;
use Illuminate\Validation\ValidationException;
use Tests\Support\ArboleafPdfFixture;
use Tests\TestCase;

class ArboleafReportParserTest extends TestCase
{
    private const LAYOUT = 'Análisis de composición corporal BMR LBM PBF Grasa visceral';

    public function test_reads_reported_metrics_without_inventing_water_or_profile_values(): void
    {
        $result = (new ArboleafReportParser())->parse(self::LAYOUT, ArboleafPdfFixture::cells());
        $this->assertSame('2026-01-15T08:45', $result->measuredLocal);
        $this->assertSame(86.4, $result->values['weight_kg']);
        $this->assertSame(36.2, $result->values['skeletal_muscle_kg']);
        $this->assertSame(66.96, $result->values['lean_mass_kg']);
        $this->assertNull($result->values['body_water_kg']);
        $this->assertNull($result->values['waist_cm']);
        $this->assertSame('L', $result->evidence['body_water_kg']['unit']);
        $this->assertSame('unit_mismatch', $result->evidence['body_water_kg']['status']);
        $this->assertArrayNotHasKey('height_cm', $result->values);
    }

    public function test_ambiguous_absent_ranges_and_ocr_glyphs_stay_unknown(): void
    {
        $cells = [...ArboleafPdfFixture::cells(), 'weight_kg' => '8O.4', 'fat_mass_kg' => '15-20', 'lean_mass_kg' => '', 'body_fat_percent' => '0', 'visceral_fat_level' => '2 8', 'skeletal_muscle_kg' => '36,2'];
        $result = (new ArboleafReportParser())->parse(self::LAYOUT, $cells);
        $this->assertNull($result->values['weight_kg']);
        $this->assertNull($result->values['fat_mass_kg']);
        $this->assertNull($result->values['lean_mass_kg']);
        $this->assertNull($result->values['visceral_fat_level']);
        $this->assertSame(0.0, $result->values['body_fat_percent']);
        $this->assertSame(36.2, $result->values['skeletal_muscle_kg']);
        $this->assertGreaterThan(3, count($result->warnings));
    }

    public function test_invalid_dates_limits_and_inconsistent_mass_are_flagged(): void
    {
        $result = (new ArboleafReportParser())->parse(self::LAYOUT, [...ArboleafPdfFixture::cells(), 'date' => '30/02/2026 08:00', 'body_fat_percent' => '101', 'skeletal_muscle_kg' => '90']);
        $this->assertNull($result->measuredLocal);
        $this->assertNull($result->values['body_fat_percent']);
        $this->assertNull($result->values['skeletal_muscle_kg']);
        $this->assertSame('inconsistent', $result->evidence['skeletal_muscle_kg']['status']);
    }

    public function test_unrecognized_layout_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new ArboleafReportParser())->parse('Documento cualquiera', ArboleafPdfFixture::cells());
    }

    public function test_recognized_layout_without_any_valid_metric_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new ArboleafReportParser())->parse(self::LAYOUT, []);
    }
}
