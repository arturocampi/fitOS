<?php

namespace App\Http\Controllers;

use App\Models\NutritionMealSummary;
use Illuminate\Support\Facades\Gate;

class NutritionMealSummaryController extends Controller
{
    public function destroy(NutritionMealSummary $summary)
    {
        Gate::authorize('delete', $summary);
        $summary->delete();

        return response()->noContent();
    }
}
