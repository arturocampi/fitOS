import type { FoodIntake, NutritionDaily, NutritionValues } from '../types/api'
import { mealTypeLabels } from './nutritionDiary'

export interface MealEnergy {
  id: string
  type: FoodIntake['meal_type']
  label: string
  kcal: number | null
  records: number
  protein_g: number | null
  carbohydrates_g: number | null
  fat_g: number | null
}

export const energyMacros = [
  { key: 'protein_g', label: 'Proteínas', factor: 4, color: '#42c5f5' },
  { key: 'carbohydrates_g', label: 'Carbohidratos', factor: 4, color: '#fbbf24' },
  { key: 'fat_g', label: 'Grasas', factor: 9, color: '#f472b6' },
] as const

export function dailyMealEnergy(daily: NutritionDaily): MealEnergy[] {
  const groups = new Map<string, { type: FoodIntake['meal_type']; label: string; values: NutritionValues[]; records: number }>()
  const add = (type: FoodIntake['meal_type'], label: string, values: NutritionValues[]) => {
    const id = JSON.stringify([type, label])
    const group = groups.get(id) ?? { type, label, values: [], records: 0 }
    group.values.push(...values)
    group.records++
    groups.set(id, group)
  }
  for (const intake of daily.intakes) add(intake.meal_type, mealTypeLabels[intake.meal_type], intake.items.map(item => item.nutrition))
  for (const meal of daily.imported_meals) add(meal.meal_type, meal.meal_name, [meal.nutrition])
  const sum = (values: NutritionValues[], key: keyof NutritionValues) => values.length && values.every(value => value[key] != null)
    ? Math.round(values.reduce((total, value) => total + (value[key] ?? 0), 0) * 100) / 100 : null
  return (Object.keys(mealTypeLabels) as FoodIntake['meal_type'][]).flatMap(type => [...groups.entries()]
    .filter(([, group]) => group.type === type)
    .map(([id, group]) => ({ id, type, label: group.label, records: group.records, kcal: sum(group.values, 'energy_kcal'),
      protein_g: sum(group.values, 'protein_g'), carbohydrates_g: sum(group.values, 'carbohydrates_g'), fat_g: sum(group.values, 'fat_g') })))
}
