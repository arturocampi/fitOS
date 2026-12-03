import type {
  Food,
  NutritionCompleteness,
  NutritionValues,
} from '~/types/api'
import type { NutritionKey } from '~/services/foods'

export interface MealNutritionRow {
  food: Pick<Food, 'nutrition_per_100g'>
  grams: number
}

export interface MealNutritionSummary {
  values: NutritionValues
  completeness: NutritionCompleteness
  dataComplete: boolean
}

const keys: NutritionKey[] = [
  'energy_kcal',
  'protein_g',
  'carbohydrates_g',
  'fat_g',
  'fiber_g',
]

export function scaledNutrition(food: Pick<Food, 'nutrition_per_100g'>, grams: number): NutritionValues {
  const factor = grams / 100
  return Object.fromEntries(keys.map((key) => {
    const value = food.nutrition_per_100g[key]
    const precision = key === 'energy_kcal' ? 2 : 3
    return [key, value == null ? null : round(value * factor, precision)]
  })) as unknown as NutritionValues
}

export function mealNutrition(rows: MealNutritionRow[]): MealNutritionSummary {
  const scaled = rows.map(row => scaledNutrition(row.food, row.grams))
  const values = {} as NutritionValues
  const completeness = {} as NutritionCompleteness

  for (const key of keys) {
    const complete = scaled.length > 0 && scaled.every(row => row[key] != null)
    completeness[key] = complete
    values[key] = complete
      ? round(scaled.reduce((total, row) => total + (row[key] ?? 0), 0), key === 'energy_kcal' ? 2 : 3)
      : null
  }

  return {
    values,
    completeness,
    dataComplete: scaled.length > 0 && keys.every(key => completeness[key]),
  }
}

function round(value: number, precision: number): number {
  const factor = 10 ** precision
  return Math.round((value + Number.EPSILON) * factor) / factor
}
