<?php

namespace App\Services;

use App\Domain\Nutrition;
use App\Models\Food;
use App\Models\FoodServing;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodService
{
    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = $user->foods()->getQuery()->with('servings');

        if (! empty($filters['q'])) {
            $term = '%'.mb_strtolower($filters['q']).'%';
            $query->where(function (Builder $query) use ($term) {
                $query->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(brand) LIKE ?', [$term]);
            });
        }
        if (! empty($filters['brand'])) {
            $query->whereRaw('LOWER(brand) = ?', [mb_strtolower($filters['brand'])]);
        }

        $status = $filters['data_status'] ?? 'all';
        if ($status === 'complete') {
            foreach (array_keys(Nutrition::FIELDS) as $field) {
                $query->whereNotNull($field);
            }
        } elseif ($status === 'incomplete') {
            $query->where(function (Builder $query) {
                foreach (array_keys(Nutrition::FIELDS) as $field) {
                    $query->orWhereNull($field);
                }
            });
        }

        return $query->orderBy('name')->orderBy('brand')->orderBy('id');
    }

    public function createFood(User $user, array $data): Food
    {
        $data = $this->normalizeFood($data);
        $this->ensureUniqueFood($user, $data['name'], $data['brand'] ?? null);

        return $user->foods()->create($data);
    }

    public function updateFood(Food $food, array $data): Food
    {
        $data = $this->normalizeFood($data);
        $name = $data['name'] ?? $food->name;
        $brand = array_key_exists('brand', $data) ? $data['brand'] : $food->brand;
        $this->ensureUniqueFood($food->user, $name, $brand, $food->id);
        $food->update($data);

        return $food;
    }

    public function createServing(Food $food, array $data): FoodServing
    {
        $data['name'] = trim($data['name']);
        $this->ensureUniqueServing($food, $data['name']);

        return DB::transaction(fn () => $food->servings()->create($data));
    }

    public function updateServing(FoodServing $serving, array $data): FoodServing
    {
        if (array_key_exists('name', $data)) {
            $data['name'] = trim($data['name']);
            $this->ensureUniqueServing($serving->food, $data['name'], $serving->id);
        }
        $serving->update($data);

        return $serving;
    }

    public function deleteFood(Food $food): void
    {
        if ($food->mealTemplateItems()->exists()) {
            throw ValidationException::withMessages([
                'food' => 'Este alimento se usa en una comida reutilizable. Retíralo de la comida antes de eliminarlo.',
            ]);
        }

        $food->delete();
    }

    private function normalizeFood(array $data): array
    {
        if (array_key_exists('name', $data)) {
            $data['name'] = trim($data['name']);
        }
        if (array_key_exists('brand', $data)) {
            $brand = $data['brand'];
            $data['brand'] = is_string($brand) && trim($brand) !== '' ? trim($brand) : null;
        }

        return $data;
    }

    private function ensureUniqueFood(User $user, string $name, ?string $brand, ?int $except = null): void
    {
        $query = $user->foods()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
        $brand === null
            ? $query->whereNull('brand')
            : $query->whereRaw('LOWER(brand) = ?', [mb_strtolower($brand)]);
        if ($except !== null) {
            $query->whereKeyNot($except);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Ya existe un alimento con este nombre y marca en tu biblioteca.',
            ]);
        }
    }

    private function ensureUniqueServing(Food $food, string $name, ?int $except = null): void
    {
        $query = $food->servings()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
        if ($except !== null) {
            $query->whereKeyNot($except);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Ya existe una ración con este nombre para el alimento.',
            ]);
        }
    }
}
