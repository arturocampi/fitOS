<?php

namespace App\Services;

use App\Data\MeasurementExtraction;
use App\Domain\Metrics;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ArboleafReportParser
{
    /** Regiones relativas a la imagen exportada, no al papel ni a los márgenes del PDF. */
    public const REGIONS = [
        'date' => [0.815, 0.061, 0.180, 0.022],
        'weight_kg' => [0.465, 0.223, 0.080, 0.024],
        'fat_mass_kg' => [0.120, 0.246, 0.075, 0.025],
        'lean_mass_kg' => [0.400, 0.189, 0.065, 0.026],
        'skeletal_muscle_kg' => [0.790, 0.363, 0.080, 0.026],
        'basal_metabolic_rate_kcal' => [0.790, 0.305, 0.085, 0.026],
        'body_fat_percent' => [0.110, 0.566, 0.430, 0.020],
        'visceral_fat_level' => [0.110, 0.601, 0.430, 0.022],
        'water_liters' => [0.120, 0.139, 0.075, 0.025],
    ];

    public function parse(string $layoutText, array $cells): MeasurementExtraction
    {
        $normalized = strtolower(Str::ascii($layoutText));
        foreach (['composicion', 'corporal', 'bmr', 'lbm', 'visceral', 'pbf'] as $anchor) {
            if (! str_contains($normalized, $anchor)) {
                throw ValidationException::withMessages(['document' => 'El PDF no coincide con la plantilla de composición corporal Arboleaf compatible. Puedes transcribir sus datos manualmente.']);
            }
        }
        $values = array_fill_keys(array_keys(Metrics::UNITS), null);
        $evidence = [];
        $warnings = ['Los datos proceden de OCR local. Comprueba todos los valores y la fecha con el PDF antes de confirmar.'];
        foreach (array_keys(Metrics::UNITS) as $field) {
            if (! isset(self::REGIONS[$field])) {
                continue;
            }
            $text = trim($cells[$field] ?? '');
            $value = $this->number($text);
            $max = match ($field) {
                'body_fat_percent' => 100,
                'basal_metabolic_rate_kcal' => 15000,
                default => 1000,
            };
            if ($value === null || $value > $max || ($field !== 'body_fat_percent' && $value <= 0)) {
                $warnings[] = 'No se pudo leer de forma inequívoca '.$this->label($field).'. Revisa ese campo.';
                continue;
            }
            $values[$field] = $value;
            $evidence[$field] = ['text' => $text, 'unit' => Metrics::UNITS[$field], 'status' => 'review_required'];
        }
        $date = $this->date($cells['date'] ?? '');
        if ($date === null) {
            $warnings[] = 'No se pudo leer una fecha y hora válidas. Introduce las de la medición; no uses la fecha de subida.';
        } else {
            $evidence['measured_at'] = ['text' => trim($cells['date']), 'unit' => null, 'status' => 'review_required'];
        }
        $water = $this->number(trim($cells['water_liters'] ?? ''));
        if ($water !== null) {
            $evidence['body_water_kg'] = ['text' => $water.' L', 'unit' => 'L', 'status' => 'unit_mismatch'];
        }
        $warnings[] = 'El informe expresa el agua corporal en litros. No se ha convertido a kg; el campo de agua queda vacío.';
        $warnings[] = 'Se leen los campos compatibles de la primera página. No se importan diagnósticos, recomendaciones, objetivos, datos de perfil ni análisis segmentarios.';
        if ($values['weight_kg'] !== null) {
            foreach (['fat_mass_kg', 'lean_mass_kg', 'skeletal_muscle_kg'] as $field) {
                if ($values[$field] !== null && $values[$field] > $values['weight_kg']) {
                    $warnings[] = 'La lectura de '.$this->label($field).' supera el peso. Revisa ambos datos.';
                    $values[$field] = null;
                    $evidence[$field]['status'] = 'inconsistent';
                }
            }
        }
        if ($values['weight_kg'] !== null && $values['fat_mass_kg'] !== null && $values['lean_mass_kg'] !== null
            && abs($values['fat_mass_kg'] + $values['lean_mass_kg'] - $values['weight_kg']) > 0.5) {
            $warnings[] = 'Peso, masa grasa y masa libre de grasa no cuadran entre sí. Revisa estas lecturas; no se han ajustado automáticamente.';
        }
        if (! collect($values)->contains(fn ($value) => $value !== null)) {
            throw ValidationException::withMessages(['document' => 'No se pudieron extraer métricas válidas. Usa la transcripción manual.']);
        }

        return new MeasurementExtraction('arboleaf_composition_es_v1', $date, $values, $evidence, $warnings);
    }

    private function number(string $text): ?float
    {
        // Solo se acepta una cifra completa. No se adivinan caracteres ni rangos.
        if (! preg_match('/^\d+(?:[.,]\d{1,2})?$/', $text)) {
            return null;
        }

        return (float) str_replace(',', '.', $text);
    }

    private function date(string $text): ?string
    {
        if (! preg_match('/^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/', trim($text), $parts)
            || ! checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])
            || (int) $parts[3] < 1900 || (int) $parts[4] > 23 || (int) $parts[5] > 59) {
            return null;
        }

        return $parts[3].'-'.$parts[2].'-'.$parts[1].'T'.$parts[4].':'.$parts[5];
    }

    private function label(string $field): string
    {
        return match ($field) {
            'weight_kg' => 'peso', 'fat_mass_kg' => 'masa grasa', 'lean_mass_kg' => 'masa libre de grasa',
            'skeletal_muscle_kg' => 'músculo esquelético', 'body_fat_percent' => 'grasa corporal',
            'basal_metabolic_rate_kcal' => 'metabolismo basal', 'visceral_fat_level' => 'grasa visceral',
            default => $field,
        };
    }
}
