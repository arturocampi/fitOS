<?php

namespace App\Data;

final readonly class MeasurementExtraction
{
    public function __construct(
        public string $template,
        public ?string $measuredLocal,
        public array $values,
        public array $evidence,
        public array $warnings,
    ) {
    }
}
