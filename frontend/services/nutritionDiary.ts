import type { FoodIntake, NutritionTarget, NutritionValues } from '~/types/api'
import type { NutritionKey } from '~/services/foods'

export const mealTypeLabels: Record<FoodIntake['meal_type'], string> = {
  breakfast: 'Desayuno',
  lunch: 'Comida',
  dinner: 'Cena',
  snack: 'Tentempié',
  other: 'Otro',
}

export const nutritionKeys: NutritionKey[] = [
  'energy_kcal',
  'protein_g',
  'carbohydrates_g',
  'fat_g',
  'fiber_g',
]

export interface TargetDraft {
  starts_on: string
  ends_on: string
  energy_kcal: string
  protein_g: string
  carbohydrates_g: string
  fat_g: string
  fiber_g: string
}

export function targetDraft(target?: NutritionTarget): TargetDraft {
  return {
    starts_on: target?.starts_on ?? '',
    ends_on: target?.ends_on ?? '',
    energy_kcal: input(target?.targets.energy_kcal),
    protein_g: input(target?.targets.protein_g),
    carbohydrates_g: input(target?.targets.carbohydrates_g),
    fat_g: input(target?.targets.fat_g),
    fiber_g: input(target?.targets.fiber_g),
  }
}

export function targetPayload(draft: TargetDraft): { starts_on: string; ends_on: string | null } & NutritionValues {
  return {
    starts_on: draft.starts_on,
    ends_on: draft.ends_on || null,
    energy_kcal: optional(draft.energy_kcal),
    protein_g: optional(draft.protein_g),
    carbohydrates_g: optional(draft.carbohydrates_g),
    fat_g: optional(draft.fat_g),
    fiber_g: optional(draft.fiber_g),
  }
}

function input(value: number | null | undefined): string {
  return value == null ? '' : String(value)
}

function optional(value: string): number | null {
  return value === '' ? null : Number(value)
}
