<?php

namespace Tests\Support;

use App\Services\ArboleafReportParser;

/** Documento sintético de pruebas: no contiene datos personales ni una captura real. */
class ArboleafPdfFixture
{
    public static function pdf(): string
    {
        $width = 2100;
        $height = 3500;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        $black = imagecolorallocate($image, 0, 0, 0);
        self::text($image, 'Analisis de composicion corporal', 50, 60, 3);
        foreach (['BMR' => [1450, 1050], 'LBM' => [1450, 1200], 'PBF' => [45, 1900], 'Grasa visceral' => [45, 2060]] as $text => [$x, $y]) {
            self::text($image, $text, $x, $y, 2);
        }
        foreach (self::cells() as $field => $value) {
            [$x, $y, $w, $h] = ArboleafReportParser::REGIONS[$field];
            self::text($image, $value, (int) ($x * $width) + 8, (int) ($y * $height + 8), 2);
        }
        ob_start();
        imagejpeg($image, null, 100);
        $jpeg = ob_get_clean();
        imagedestroy($image);
        $drawing = 'q 500 0 0 800 40 20 cm /Im1 Do Q';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /XObject << /Im1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /XObject /Subtype /Image /Width '.$width.' /Height '.$height.' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($jpeg).">>\nstream\n".$jpeg."\nendstream",
            '<< /Length '.strlen($drawing).">>\nstream\n".$drawing."\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }

    public static function cells(): array
    {
        return [
            'date' => '15/01/2026 08:45', 'weight_kg' => '86.4', 'fat_mass_kg' => '19.44',
            'lean_mass_kg' => '66.96', 'skeletal_muscle_kg' => '36.2', 'basal_metabolic_rate_kcal' => '1800',
            'body_fat_percent' => '22.5', 'visceral_fat_level' => '8', 'water_liters' => '49.2',
        ];
    }

    private static function text(\GdImage $image, string $text, int $x, int $y, int $scale): void
    {
        $width = strlen($text) * imagefontwidth(5);
        $height = imagefontheight(5);
        $label = imagecreatetruecolor($width, $height);
        imagefill($label, 0, 0, imagecolorallocate($label, 255, 255, 255));
        imagestring($label, 5, 0, 0, $text, imagecolorallocate($label, 0, 0, 0));
        imagecopyresized($image, $label, $x, $y, 0, 0, $width * $scale, $height * $scale, $width, $height);
        imagedestroy($label);
    }
}
