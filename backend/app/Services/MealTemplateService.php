<?php

namespace App\Services;

use App\Models\Food;
use App\Models\FoodServing;
use App\Models\MealTemplate;
use App\Models\MealTemplateItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MealTemplateService
{
    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = $user->mealTemplates()->getQuery()->with([
            'items.food.servings',
            'items.serving',
        ]);

        if (! empty($filters['q'])) {
            $term = '%'.mb_strtolower($filters['q']).'%';
            $query->where(function (Builder $query) use ($term) {
                $query->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(notes) LIKE ?', [$term]);
            });
        }

        return $query->orderBy('name')->orderBy('id');
    }

    public function load(MealTemplate $meal): MealTemplate
    {
        return $meal->load(['items.food.servings', 'items.serving']);
    }

    public function createMeal(User $user, array $data): MealTemplate
    {
        $data = $this->normalizeMeal($data);
        $this->ensureUniqueMeal($user, $data['name']);

        return $user->mealTemplates()->create($data);
    }

    public function updateMeal(MealTemplate $meal, array $data): MealTemplate
    {
        $data = $this->normalizeMeal($data);
        $name = $data['name'] ?? $meal->name;
        $this->ensureUniqueMeal($meal->user, $name, $meal->id);
        $meal->update($data);

        return $meal;
    }

    public function createItem(MealTemplate $meal, array $data): MealTemplateItem
    {
        $data = $this->validatedItemData($meal, $data);

        return DB::transaction(function () use ($meal, $data) {
            MealTemplate::whereKey($meal->id)->lockForUpdate()->firstOrFail();
            $position = ((int) $meal->items()->max('position')) + 1;

            return $meal->items()->create([...$data, 'position' => $position]);
        });
    }

    public function updateItem(MealTemplateItem $item, array $data): MealTemplateItem
    {
        $item->update($this->validatedItemData($item->meal, $data, $item));

        return $item;
    }

    public function deleteItem(MealTemplateItem $item): void
    {
        DB::transaction(function () use ($item) {
            $meal = $item->meal;
            MealTemplate::whereKey($meal->id)->lockForUpdate()->firstOrFail();
            $item->delete();
            $this->compact($meal->items()->get());
        });
    }

    public function reorderItems(MealTemplate $meal, array $ids): void
    {
        DB::transaction(function () use ($meal, $ids) {
            MealTemplate::whereKey($meal->id)->lockForUpdate()->firstOrFail();
            $items = $meal->items()->get();
            $current = $items->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $requested = collect($ids)->map(fn ($id) => (int) $id)->sort()->values()->all();

            if ($current !== $requested) {
                throw ValidationException::withMessages([
                    'ids' => 'La secuencia debe contener todos los alimentos de la comida una sola vez.',
                ]);
            }

            DB::transaction(function () use ($items, $ids) {
                $offset = count($ids) + 1000;
                foreach ($items as $item) {
                    $item->update(['position' => $item->position + $offset]);
                }
                foreach ($ids as $index => $id) {
                    $items->firstWhere('id', (int) $id)->update(['position' => $index + 1]);
                }
            });
        });
    }

    private function validatedItemData(
        MealTemplate $meal,
        array $data,
        ?MealTemplateItem $item = null
    ): array {
        $foodId = (int) ($data['food_id'] ?? $item?->food_id);
        $food = Food::query()
            ->whereKey($foodId)
            ->where('user_id', $meal->user_id)
            ->first();

        if (! $food) {
            throw ValidationException::withMessages([
                'food_id' => 'Selecciona un alimento de tu biblioteca.',
            ]);
        }

        $servingId = array_key_exists('food_serving_id', $data)
            ? $data['food_serving_id']
            : $item?->food_serving_id;

        if ($servingId !== null) {
            $serving = FoodServing::query()
                ->whereKey($servingId)
                ->where('food_id', $food->id)
                ->first();
            if (! $serving) {
                throw ValidationException::withMessages([
                    'food_serving_id' => 'La ración debe pertenecer al alimento seleccionado.',
                ]);
            }
        }

        return [
            ...$data,
            'food_id' => $food->id,
            'food_serving_id' => $servingId,
        ];
    }

    private function normalizeMeal(array $data): array
    {
        if (array_key_exists('name', $data)) {
            $data['name'] = trim($data['name']);
        }
        if (array_key_exists('notes', $data)) {
            $notes = $data['notes'];
            $data['notes'] = is_string($notes) && trim($notes) !== '' ? trim($notes) : null;
        }

        return $data;
    }

    private function ensureUniqueMeal(User $user, string $name, ?int $except = null): void
    {
        $query = $user->mealTemplates()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
        if ($except !== null) {
            $query->whereKeyNot($except);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Ya existe una comida reutilizable con este nombre.',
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
