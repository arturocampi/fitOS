import type { Food, NutritionValues } from '~/types/api'

export type NutritionKey = keyof NutritionValues

export const nutritionFields: Record<NutritionKey, { label: string; unit: string; step: string; max: number }> = {
  energy_kcal: { label: 'Energía', unit: 'kcal', step: '0.01', max: 10000 },
  protein_g: { label: 'Proteína', unit: 'g', step: '0.001', max: 100 },
  carbohydrates_g: { label: 'Carbohidratos', unit: 'g', step: '0.001', max: 100 },
  fat_g: { label: 'Grasa', unit: 'g', step: '0.001', max: 100 },
  fiber_g: { label: 'Fibra', unit: 'g', step: '0.001', max: 100 },
}

export interface FoodDraft {
  name: string
  brand: string
  energy_kcal: string
  protein_g: string
  carbohydrates_g: string
  fat_g: string
  fiber_g: string
}

export function foodDraft(food?: Food): FoodDraft {
  const values = food?.nutrition_per_100g
  return {
    name: food?.name ?? '',
    brand: food?.brand ?? '',
    energy_kcal: inputValue(values?.energy_kcal),
    protein_g: inputValue(values?.protein_g),
    carbohydrates_g: inputValue(values?.carbohydrates_g),
    fat_g: inputValue(values?.fat_g),
    fiber_g: inputValue(values?.fiber_g),
  }
}

export function foodPayload(draft: FoodDraft) {
  return {
    name: draft.name,
    brand: draft.brand || null,
    energy_kcal: optionalNumber(draft.energy_kcal),
    protein_g: optionalNumber(draft.protein_g),
    carbohydrates_g: optionalNumber(draft.carbohydrates_g),
    fat_g: optionalNumber(draft.fat_g),
    fiber_g: optionalNumber(draft.fiber_g),
  }
}

export function formatNutrient(value: number | null, key: NutritionKey): string {
  if (value == null) return '—'
  const digits = key === 'energy_kcal' ? 2 : 3
  return new Intl.NumberFormat('es-ES', { maximumFractionDigits: digits }).format(value)
}

function inputValue(value: number | null | undefined): string {
  return value == null ? '' : String(value)
}

function optionalNumber(value: string): number | null {
  return value === '' ? null : Number(value)
}
