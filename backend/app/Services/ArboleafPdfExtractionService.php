<?php

namespace App\Services;

use App\Contracts\MeasurementExtractionService;
use App\Data\MeasurementExtraction;
use App\Models\MeasurementDocument;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ArboleafPdfExtractionService implements MeasurementExtractionService
{
    private float $deadline = 0;

    public function __construct(private ArboleafReportParser $parser)
    {
    }

    public function extract(MeasurementDocument $document): MeasurementExtraction
    {
        $this->deadline = microtime(true) + 40;
        if ($document->mime_type !== 'application/pdf') {
            throw ValidationException::withMessages(['document' => 'La lectura de esta plantilla requiere un PDF. Para imágenes, utiliza la transcripción manual.']);
        }
        $path = Storage::disk('private')->path($document->storage_path);
        if (! is_file($path) || ! hash_equals($document->sha256, hash_file('sha256', $path))) {
            throw ValidationException::withMessages(['document' => 'El archivo no está disponible o ha cambiado. Vuelve a subirlo.']);
        }
        if (! function_exists('imagecrop') || ! is_executable('/usr/bin/pdfimages') || ! is_executable('/usr/bin/tesseract')) {
            throw ValidationException::withMessages(['document' => 'El servidor necesita Poppler, Tesseract (spa+eng) y PHP GD para leer este PDF. Usa Docker actualizado o la transcripción manual.']);
        }
        $directory = sys_get_temp_dir().'/fitos-extraction-'.Str::uuid();
        mkdir($directory, 0700);
        try {
            $list = $this->process(['pdfimages', '-f', '1', '-l', '1', '-list', $path], 8);
            $images = [];
            foreach (preg_split('/\R/', $list) as $line) {
                if (preg_match('/^\s*1\s+(\d+)\s+image\s+(\d+)\s+(\d+)\s/', $line, $parts)) {
                    $images[] = ['index' => (int) $parts[1], 'width' => (int) $parts[2], 'height' => (int) $parts[3]];
                }
            }
            if (count($images) !== 1 || $images[0]['width'] * $images[0]['height'] > 10000000
                || $images[0]['width'] < 900 || $images[0]['height'] < 1500
                || abs($images[0]['width'] / $images[0]['height'] - 0.60) > 0.04) {
                throw ValidationException::withMessages(['document' => 'El PDF no tiene la imagen y proporciones de la plantilla Arboleaf compatible. Usa la transcripción manual.']);
            }
            $this->process(['pdfimages', '-f', '1', '-l', '1', '-png', $path, $directory.'/page'], 12);
            $imagePath = $directory.'/page-000.png';
            $size = is_file($imagePath) ? getimagesize($imagePath) : false;
            if (! $size || $size[0] !== $images[0]['width'] || $size[1] !== $images[0]['height']) {
                throw ValidationException::withMessages(['document' => 'No se pudo recuperar la imagen del informe. Usa la transcripción manual.']);
            }
            $image = imagecreatefrompng($imagePath);
            try {
                $layout = $this->process(['tesseract', $imagePath, 'stdout', '-l', 'spa+eng', '--psm', '11'], 15);
                $cells = [];
                foreach (ArboleafReportParser::REGIONS as $field => [$x, $y, $width, $height]) {
                    $crop = imagecrop($image, ['x' => (int) round($x * $size[0]), 'y' => (int) round($y * $size[1]), 'width' => (int) round($width * $size[0]), 'height' => (int) round($height * $size[1])]);
                    $cropPath = $directory.'/'.$field.'.png';
                    imagepng($crop, $cropPath);
                    imagedestroy($crop);
                    $cells[$field] = trim($this->process(['tesseract', $cropPath, 'stdout', '-l', 'eng', '--psm', '7', '-c', 'tessedit_char_whitelist='.($field === 'date' ? '0123456789/: ' : '0123456789.,')], 4));
                }

                return $this->parser->parse($layout, $cells);
            } finally {
                imagedestroy($image);
            }
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private function process(array $arguments, int $timeout): string
    {
        $process = new Process($arguments, null, ['OMP_THREAD_LIMIT' => '1']);
        $process->setTimeout(min($timeout, max(0.1, $this->deadline - microtime(true))));
        try {
            $process->run();
        } catch (ProcessTimedOutException $exception) {
            throw ValidationException::withMessages(['document' => 'La lectura del PDF superó el tiempo permitido. Usa la transcripción manual o un PDF más sencillo.']);
        }
        if (! $process->isSuccessful()) {
            throw ValidationException::withMessages(['document' => 'No se pudo procesar el PDF localmente. Puede estar dañado, protegido o no ser compatible. Usa la transcripción manual.']);
        }

        return $process->getOutput();
    }
}
