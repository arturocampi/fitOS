<?php

namespace App\Services;

use App\Domain\Nutrition;
use App\Models\Food;
use App\Models\FoodIntake;
use App\Models\FoodIntakeItem;
use App\Models\FoodServing;
use App\Models\MealTemplate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NutritionDiaryService
{
    public function load(FoodIntake $intake): FoodIntake
    {
        return $intake->load('items');
    }

    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = $user->foodIntakes()->getQuery()->with('items');
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        if (! empty($filters['from'])) {
            $query->where('consumed_at', '>=', CarbonImmutable::parse($filters['from'].' 00:00:00', $timezone)->utc());
        }
        if (! empty($filters['to'])) {
            $query->where('consumed_at', '<=', CarbonImmutable::parse($filters['to'].' 23:59:59.999999', $timezone)->utc());
        }
        if (! empty($filters['meal_type'])) {
            $query->where('meal_type', $filters['meal_type']);
        }

        return $query->orderByDesc('consumed_at')->orderByDesc('id');
    }

    public function forDay(User $user, string $date): Collection
    {
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        $start = CarbonImmutable::parse($date.' 00:00:00', $timezone);
        $end = $start->endOfDay();

        return $user->foodIntakes()
            ->with('items')
            ->whereBetween('consumed_at', [$start->utc(), $end->utc()])
            ->orderBy('consumed_at')
            ->orderBy('id')
            ->get();
    }

    public function create(User $user, array $data): FoodIntake
    {
        return DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            return $this->createLocked($user, $data);
        });
    }

    private function createLocked(User $user, array $data): FoodIntake
    {
        if ($existing = $user->foodIntakes()->where('client_request_id', $data['client_request_id'])->first()) {
            return $this->load($existing);
        }

        $sourceType = $data['source_type'];
        $food = $sourceType === 'food' ? $this->ownFood($user, (int) $data['food_id']) : null;
        $meal = $sourceType === 'meal' ? $this->ownMeal($user, (int) $data['meal_template_id']) : null;
        if ($food) {
            $this->validateServing($food, $data['food_serving_id'] ?? null);
        }
        if ($meal && $meal->items->isEmpty()) {
            throw ValidationException::withMessages(['meal_template_id' => 'La comida seleccionada no contiene alimentos.']);
        }

        return DB::transaction(function () use ($user, $data, $sourceType, $food, $meal) {
            $intake = $user->foodIntakes()->create([
                'meal_template_id' => $meal?->id,
                'client_request_id' => $data['client_request_id'],
                'consumed_at' => CarbonImmutable::parse($data['consumed_at'])->utc(),
                'meal_type' => $data['meal_type'],
                'name' => $data['name'] ?? ($sourceType === 'meal' ? $meal?->name : null),
                'notes' => $data['notes'] ?? null,
            ]);

            if ($food) {
                $intake->items()->create($this->snapshot($food, (float) $data['grams'], 1));
            } else {
                foreach ($meal->items as $item) {
                    $intake->items()->create($this->snapshot($item->food, (float) $item->grams, $item->position));
                }
            }

            return $this->load($intake);
        });
    }

    public function update(FoodIntake $intake, array $data): FoodIntake
    {
        if (isset($data['consumed_at'])) {
            $data['consumed_at'] = CarbonImmutable::parse($data['consumed_at'])->utc();
        }
        $intake->update($data);

        return $this->load($intake);
    }

    public function addItem(FoodIntake $intake, array $data): FoodIntakeItem
    {
        $food = $this->ownFood($intake->user, (int) $data['food_id']);
        $this->validateServing($food, $data['food_serving_id'] ?? null);

        return DB::transaction(function () use ($intake, $food, $data) {
            FoodIntake::whereKey($intake->id)->lockForUpdate()->firstOrFail();
            $position = ((int) $intake->items()->max('position')) + 1;

            return $intake->items()->create($this->snapshot($food, (float) $data['grams'], $position));
        });
    }

    public function updateItem(FoodIntakeItem $item, float $grams): FoodIntakeItem
    {
        $item->update(['grams' => $grams]);

        return $item;
    }

    public function deleteItem(FoodIntakeItem $item): void
    {
        DB::transaction(function () use ($item) {
            FoodIntake::whereKey($item->food_intake_id)->lockForUpdate()->firstOrFail();
            if ($item->intake->items()->count() <= 1) {
                throw ValidationException::withMessages([
                    'item' => 'Una ingesta debe conservar al menos un alimento. Elimina la ingesta completa si ya no la necesitas.',
                ]);
            }

            DB::transaction(function () use ($item) {
                $intake = $item->intake;
                $item->delete();
                $this->compact($intake->items()->get());
            });
        });
    }

    public function itemNutrition(FoodIntakeItem $item): array
    {
        return Nutrition::scale($this->snapshotValues($item), (float) $item->grams / 100);
    }

    public function totals(iterable $intakes, iterable $importedMeals = []): array
    {
        $rows = collect($intakes)->flatMap(fn (FoodIntake $intake) => $intake->items)
            ->map(fn (FoodIntakeItem $item) => $this->itemNutrition($item));
        foreach ($importedMeals as $meal) {
            $rows->push(Nutrition::scale($meal->only(array_keys(Nutrition::FIELDS))));
        }

        return Nutrition::totals($rows);
    }

    public function comparison(array $totals, ?array $targets): array
    {
        $comparison = [];
        foreach (Nutrition::FIELDS as $field => $precision) {
            $consumed = $totals[$field];
            $target = $targets[$field] ?? null;
            $comparison[$field] = [
                'consumed' => $consumed,
                'target' => $target,
                'difference' => $consumed === null || $target === null
                    ? null
                    : round((float) $consumed - (float) $target, $precision),
                'percent' => $consumed === null || $target === null || (float) $target === 0.0
                    ? null
                    : round((float) $consumed / (float) $target * 100, 2),
            ];
        }

        return $comparison;
    }

    public function snapshotValues(FoodIntakeItem $item): array
    {
        return collect(array_keys(Nutrition::FIELDS))->mapWithKeys(
            fn ($field) => [$field => $item->{$field.'_per_100g'}]
        )->all();
    }

    private function snapshot(Food $food, float $grams, int $position): array
    {
        $values = [
            'food_id' => $food->id,
            'position' => $position,
            'name_snapshot' => $food->name,
            'brand_snapshot' => $food->brand,
            'grams' => $grams,
        ];
        foreach (array_keys(Nutrition::FIELDS) as $field) {
            $values[$field.'_per_100g'] = $food->{$field};
        }

        return $values;
    }

    private function ownFood(User $user, int $id): Food
    {
        $food = $user->foods()->find($id);
        if (! $food) {
            throw ValidationException::withMessages(['food_id' => 'Selecciona un alimento de tu biblioteca.']);
        }

        return $food;
    }

    private function ownMeal(User $user, int $id): MealTemplate
    {
        $meal = $user->mealTemplates()->with('items.food')->find($id);
        if (! $meal) {
            throw ValidationException::withMessages(['meal_template_id' => 'Selecciona una comida reutilizable propia.']);
        }

        return $meal;
    }

    private function validateServing(Food $food, mixed $servingId): void
    {
        if ($servingId !== null && ! FoodServing::query()->whereKey($servingId)->where('food_id', $food->id)->exists()) {
            throw ValidationException::withMessages([
                'food_serving_id' => 'La ración debe pertenecer al alimento seleccionado.',
            ]);
        }
    }

    private function compact(Collection $items): void
    {
        foreach ($items->values() as $index => $item) {
            if ($item->position !== $index + 1) {
                $item->update(['position' => $index + 1]);
            }
        }
    }
}
