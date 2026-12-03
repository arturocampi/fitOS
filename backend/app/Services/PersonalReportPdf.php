<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PersonalReportPdf
{
    public function render(array $report): string
    {
        $cache = storage_path('framework/cache/report-fonts');
        File::ensureDirectoryExists($cache, 0700);
        $temporary = sys_get_temp_dir().'/fitos-report-'.Str::uuid();
        mkdir($temporary, 0700);
        try {
            $options = new Options();
            $options->setDefaultFont('DejaVu Sans');
            $options->setIsRemoteEnabled(false);
            $options->setIsPhpEnabled(false);
            $options->setIsJavascriptEnabled(false);
            $options->setAllowedProtocols(['file://']);
            $options->setChroot(base_path('vendor/dompdf/dompdf/lib/fonts'));
            $options->setFontCache($cache);
            $options->setTempDir($temporary);
            $pdf = new Dompdf($options);
            $pdf->setPaper('A4');
            $pdf->loadHtml(view('reports.personal', ['report' => $report, 'present' => new ReportPresentation($report)])->render(), 'UTF-8');
            $pdf->render();
            $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
            $pdf->getCanvas()->page_text(42, 810, 'FitOS · Informe personal                         {PAGE_NUM} / {PAGE_COUNT}', $font, 8, [0.32, 0.39, 0.47]);

            return $pdf->output();
        } finally {
            File::deleteDirectory($temporary);
        }
    }
}
