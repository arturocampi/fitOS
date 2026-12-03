<?php

namespace App\Services;

use App\Domain\Nutrition;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MyFitnessPalCsvParser
{
    /** @param UploadedFile[] $files */
    public function parse(array $files, string $weightUnit, string $timezone): array
    {
        $records = [];
        $reports = [];
        $errors = [];
        $seen = [];
        $repeated = 0;
        $totalRows = 0;
        foreach ($files as $fileIndex => $file) {
            $content = file_get_contents($file->getRealPath());
            if (! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
                throw ValidationException::withMessages(['files' => 'Los CSV deben contener texto UTF-8 válido.']);
            }
            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
            $handle = fopen('php://temp', 'r+');
            fwrite($handle, $content);
            rewind($handle);
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                fclose($handle);
                throw ValidationException::withMessages(['files' => 'Hay un CSV vacío.']);
            }
            $delimiter = collect([',', ';', "\t"])->sortByDesc(fn ($value) => count(str_getcsv($firstLine, $value, '"', '')))->first();
            rewind($handle);
            $headers = array_map(fn ($value) => $this->normalize($value ?? ''), fgetcsv($handle, 0, $delimiter, '"', ''));
            if (count($headers) !== count(array_unique($headers))) {
                fclose($handle);
                throw ValidationException::withMessages(['files' => 'El CSV contiene columnas duplicadas.']);
            }
            $type = $this->type($headers);
            if ($type === null) {
                fclose($handle);
                throw ValidationException::withMessages(['files' => 'No se reconoce el esquema. Usa los CSV de medidas, nutrición o ejercicios de MyFitnessPal en español o inglés.']);
            }
            $rows = 0;
            try {
                while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                    if (count($values) === 1 && trim($values[0] ?? '') === '') {
                        continue;
                    }
                    $rows++;
                    if (++$totalRows > 10000) {
                        throw ValidationException::withMessages(['files' => 'El límite es de 10000 filas por importación. Divide la exportación en intervalos menores.']);
                    }
                    if ($type === 'exercise') {
                        continue;
                    }
                    if (count($values) !== count($headers)) {
                        if (count($errors) < 30) {
                            $errors[] = 'Archivo '.($fileIndex + 1).', fila '.($rows + 1).': número de columnas incorrecto.';
                        }
                        continue;
                    }
                    $data = array_combine($headers, array_map(fn ($value) => trim($value ?? ''), $values));
                    try {
                        $record = $this->record($data, $type, $weightUnit, $timezone);
                        $key = $type.'|'.$record['source_key'];
                        if (isset($seen[$key])) {
                            if ($seen[$key] !== $record) {
                                throw new \InvalidArgumentException('Hay dos valores distintos para la misma fecha y comida o peso.');
                            }
                            $repeated++;
                        } else {
                            $seen[$key] = $record;
                            $records[] = $record;
                        }
                    } catch (\InvalidArgumentException $exception) {
                        if (count($errors) < 30) {
                            $errors[] = 'Archivo '.($fileIndex + 1).', fila '.($rows + 1).': '.$exception->getMessage();
                        }
                    }
                }
            } finally {
                fclose($handle);
            }
            $reports[] = ['type' => $type, 'rows' => $rows, 'ignored' => $type === 'exercise'];
        }
        if ($errors) {
            throw ValidationException::withMessages(['files' => $errors]);
        }
        if (! $records) {
            throw ValidationException::withMessages(['files' => 'No hay pesos ni comidas que importar. El archivo de ejercicios no se importa en este incremento.']);
        }

        return ['records' => $records, 'files' => $reports, 'repeated_rows' => $repeated];
    }

    private function type(array $headers): ?string
    {
        $has = fn (array $keys) => count(array_intersect($keys, $headers)) > 0;
        if (! $has(['fecha', 'date'])) {
            return null;
        }
        if ($has(['comida', 'meal']) && $has(['calorias', 'calories'])) {
            return 'nutrition';
        }
        if ($has(['peso', 'weight', 'weightkg', 'weightlbs'])) {
            return 'weight';
        }
        if ($has(['ejercicio', 'exercise'])) {
            return 'exercise';
        }

        return null;
    }

    private function record(array $data, string $type, string $weightUnit, string $timezone): array
    {
        $date = $this->get($data, ['fecha', 'date']);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new \InvalidArgumentException('La fecha debe ser válida y tener formato YYYY-MM-DD.');
        }
        if ($date < '1900-01-01' || $date > CarbonImmutable::now($timezone)->format('Y-m-d')) {
            throw new \InvalidArgumentException('La fecha está fuera del intervalo permitido o es futura.');
        }
        if ($type === 'weight') {
            if ((array_key_exists('weightkg', $data) && $weightUnit !== 'kg') || (array_key_exists('weightlbs', $data) && $weightUnit !== 'lb')) {
                throw new \InvalidArgumentException('La unidad seleccionada no coincide con la cabecera del peso.');
            }
            $weight = $this->number($this->get($data, ['peso', 'weight', 'weightkg', 'weightlbs']), 3000);
            $kg = $weight === null ? null : round($weight * ($weightUnit === 'lb' ? 0.45359237 : 1), 2);
            if ($kg === null || $kg <= 0 || $kg > 1000) {
                throw new \InvalidArgumentException('El peso debe ser positivo y no superar 1000 kg.');
            }

            return ['type' => 'weight', 'date' => $date, 'source_key' => hash('sha256', 'weight|'.$date), 'weight_kg' => $kg];
        }

        $meal = $this->get($data, ['comida', 'meal']);
        if ($meal === '' || mb_strlen($meal) > 150) {
            throw new \InvalidArgumentException('La comida necesita un nombre de hasta 150 caracteres.');
        }
        $nutrition = [];
        foreach ([
            'energy_kcal' => ['calorias', 'calories'],
            'protein_g' => ['proteinasg', 'proteing', 'protein'],
            'carbohydrates_g' => ['carbohidratosg', 'carbohydratesg', 'carbohydrates'],
            'fat_g' => ['grasag', 'fatg', 'fat'],
            'fiber_g' => ['fibra', 'fibrag', 'fiber', 'fiberg'],
        ] as $field => $keys) {
            $nutrition[$field] = $this->number($this->get($data, $keys), $field === 'energy_kcal' ? 50000 : 5000, Nutrition::FIELDS[$field]);
        }
        if (count(array_filter($nutrition, fn ($value) => $value !== null)) === 0) {
            throw new \InvalidArgumentException('La comida no contiene ningún nutriente conocido.');
        }
        $notes = $this->get($data, ['exportheadersnote', 'notes', 'note', 'notas']);
        if (mb_strlen($notes) > 5000) {
            throw new \InvalidArgumentException('Las notas superan 5000 caracteres.');
        }
        $mealType = match ($this->normalize($meal)) {
            'desayuno', 'breakfast' => 'breakfast',
            'comida', 'almuerzo', 'lunch' => 'lunch',
            'cena', 'dinner' => 'dinner',
            'tentempies', 'tentempie', 'merienda', 'snacks', 'snack' => 'snack',
            default => 'other',
        };

        return [
            'type' => 'nutrition', 'date' => $date,
            'source_key' => hash('sha256', 'nutrition|'.$date.'|'.$this->normalize($meal)),
            'meal_name' => $meal, 'meal_type' => $mealType, 'nutrition' => $nutrition, 'notes' => $notes === '' ? null : $notes,
        ];
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii(trim($value))));
    }

    private function get(array $data, array $keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
        }

        return '';
    }

    private function number(string $value, float $max, int $precision = 3): ?float
    {
        if ($value === '') {
            return null;
        }
        if (! preg_match('/^\d+(?:[.,]\d+)?$/', $value)) {
            throw new \InvalidArgumentException('Hay un número inválido; usa valores positivos sin separadores de miles.');
        }
        $number = (float) str_replace(',', '.', $value);
        if (! is_finite($number) || $number > $max) {
            throw new \InvalidArgumentException('Un valor numérico supera el límite admitido.');
        }

        return round($number, $precision);
    }
}
