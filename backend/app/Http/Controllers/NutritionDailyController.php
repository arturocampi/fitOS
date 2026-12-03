<?php

namespace App\Http\Controllers;

use App\Domain\Nutrition;
use App\Http\Requests\NutritionDailyRequest;
use App\Http\Resources\FoodIntakeResource;
use App\Http\Resources\NutritionTargetResource;
use App\Http\Resources\NutritionMealSummaryResource;
use App\Services\NutritionDiaryService;
use App\Services\NutritionTargetService;

class NutritionDailyController extends Controller
{
    public function __construct(
        private NutritionDiaryService $diary,
        private NutritionTargetService $targets
    ) {
    }

    public function __invoke(NutritionDailyRequest $request)
    {
        $date = $request->validated('date');
        $intakes = $this->diary->forDay($request->user(), $date);
        $importedMeals = $request->user()->nutritionMealSummaries()->where('consumed_on', $date)->orderBy('id')->get();
        $summary = $this->diary->totals($intakes, $importedMeals);
        $target = $this->targets->forDate($request->user(), $date);
        $targetValues = $target
            ? collect(array_keys(Nutrition::FIELDS))->mapWithKeys(
                fn ($field) => [$field => $target->{$field} === null ? null : (float) $target->{$field}]
            )->all()
            : null;

        return ['data' => [
            'date' => $date,
            'timezone' => $request->user()->profile?->timezone ?? 'Europe/Madrid',
            'intakes' => FoodIntakeResource::collection($intakes),
            'imported_meals' => NutritionMealSummaryResource::collection($importedMeals),
            'nutrition_totals' => $summary['values'],
            'nutrition_completeness' => $summary['completeness'],
            'data_complete' => $summary['data_complete'],
            'target' => $target ? new NutritionTargetResource($target) : null,
            'comparison' => $this->diary->comparison($summary['values'], $targetValues),
        ]];
    }
}
