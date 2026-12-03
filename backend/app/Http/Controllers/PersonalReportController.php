<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonalReportRequest;
use App\Services\PersonalReportPdf;
use App\Services\PersonalReportService;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PersonalReportController extends Controller
{
    public function summary(PersonalReportRequest $request, PersonalReportService $service)
    {
        return ['data' => $service->build($request->user(), $request->validated())];
    }

    public function pdf(PersonalReportRequest $request, PersonalReportService $service, PersonalReportPdf $pdf)
    {
        $report = $service->build($request->user(), $request->validated());
        if ($request->filled('expected_digest') && ! hash_equals($report['digest'], $request->input('expected_digest'))) {
            throw new ConflictHttpException('Los datos o preferencias del informe han cambiado. Genera una nueva vista previa antes de descargar.');
        }
        $name = 'fitos-informe-'.$report['period']['from'].'_'.$report['period']['to'].'.pdf';

        return response($pdf->render($report), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
