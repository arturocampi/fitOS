<?php

namespace App\Contracts;

use App\Data\MeasurementExtraction;
use App\Models\MeasurementDocument;

interface MeasurementExtractionService
{
    public function extract(MeasurementDocument $document): MeasurementExtraction;
}
