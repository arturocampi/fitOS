<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class ReportPresentation
{
    public const METRICS = [
        'weight_kg' => 'Peso', 'body_fat_percent' => 'Grasa corporal', 'fat_mass_kg' => 'Masa grasa',
        'skeletal_muscle_kg' => 'Músculo esquelético', 'lean_mass_kg' => 'Masa libre de grasa',
        'body_water_kg' => 'Agua corporal', 'basal_metabolic_rate_kcal' => 'Metabolismo basal',
        'visceral_fat_level' => 'Grasa visceral', 'waist_cm' => 'Cintura', 'chest_cm' => 'Pecho',
        'arm_cm' => 'Brazo', 'thigh_cm' => 'Muslo', 'bmi' => 'IMC',
    ];
    public const NUTRIENTS = ['energy_kcal' => ['Energía', 'kcal'], 'protein_g' => ['Proteínas', 'g'], 'carbohydrates_g' => ['Carbohidratos', 'g'], 'fat_g' => ['Grasas', 'g'], 'fiber_g' => ['Fibra', 'g']];
    public const SOURCES = ['manual' => 'Manual', 'inbody' => 'InBody', 'scale' => 'Báscula', 'report' => 'Informe', 'myfitnesspal_csv' => 'MyFitnessPal · CSV'];
    public const KINDS = ['observed' => 'Registrado', 'derived' => 'Derivado', 'estimated' => 'Estimado'];

    public function __construct(private array $report)
    {
    }

    public function title(): string
    {
        return match ($this->report['period']['kind']) {
            'week' => 'Informe semanal', 'month' => 'Informe mensual', default => 'Informe personalizado',
        };
    }

    public function counted(int $count, string $singular, string $plural): string
    {
        return $count.' '.($count === 1 ? $singular : $plural);
    }

    public function date(?string $value, bool $withTime = false): string
    {
        if ($value === null) {
            return '—';
        }
        $format = $this->report['preferences']['date_format'] === 'MM/DD/YYYY' ? 'm/d/Y' : 'd/m/Y';
        $date = CarbonImmutable::parse($value, $this->report['period']['timezone']);
        if ($withTime) {
            $date = $date->setTimezone($this->report['period']['timezone']);
        }

        return $date->format($format.($withTime ? ' H:i' : ''));
    }

    public function unit(string $unit): string
    {
        return $this->report['preferences']['unit_system'] === 'imperial' ? match ($unit) {
            'kg' => 'lb', 'cm' => 'in', 'km' => 'mi', default => $unit,
        } : $unit;
    }

    public function number(int|float|null $value, string $unit = '', bool $suffix = true): string
    {
        if ($value === null) {
            return '—';
        }
        if ($this->report['preferences']['unit_system'] === 'imperial') {
            $value *= match ($unit) {
                'kg' => 2.2046226218, 'cm' => 0.3937007874, 'km' => 0.6213711922, default => 1,
            };
        }
        $precision = $unit === 'g' ? 3 : 2;
        $text = rtrim(rtrim(number_format($value, $precision, ',', '.'), '0'), ',');

        return $text.($unit !== '' && $suffix ? ' '.$this->unit($unit) : '');
    }
}
