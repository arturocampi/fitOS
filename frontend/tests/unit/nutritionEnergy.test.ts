import { describe, it, expect } from 'vitest'
import { dailyMealEnergy } from '../../services/nutritionEnergy'
import type { NutritionDaily } from '../../types/api'

describe('Kcal del diario por comida', () => {
  it('suma ingestas y CSV manteniendo ceros y datos desconocidos', () => {
    const daily = {
      intakes: [
        { meal_type: 'breakfast', items: [{ nutrition: { energy_kcal: 100 } }, { nutrition: { energy_kcal: 150 } }] },
        { meal_type: 'snack', items: [{ nutrition: { energy_kcal: 0 } }] },
        { meal_type: 'dinner', items: [{ nutrition: { energy_kcal: null } }, { nutrition: { energy_kcal: 100 } }] },
      ],
      imported_meals: [{ meal_type: 'breakfast', meal_name: 'Desayuno', nutrition: { energy_kcal: 200 } }],
    } as unknown as NutritionDaily
    expect(dailyMealEnergy(daily).map(({ type, label, kcal, records }) => ({ type, label, kcal, records }))).toEqual([
      { type: 'breakfast', label: 'Desayuno', kcal: 450, records: 2 },
      { type: 'dinner', label: 'Cena', kcal: null, records: 1 },
      { type: 'snack', label: 'Tentempié', kcal: 0, records: 1 },
    ])
    expect(dailyMealEnergy({ intakes: [], imported_meals: [] } as unknown as NutritionDaily)).toEqual([])
  })
  it('suma macros por separado, conserva sus ceros y muestra nombres personalizados', () => {
    const daily = { intakes: [], imported_meals: [
      { meal_type: 'other', meal_name: 'Mi desayuno', nutrition: { energy_kcal: 300, protein_g: 20, carbohydrates_g: 40, fat_g: 5 } },
      { meal_type: 'other', meal_name: 'Mi desayuno', nutrition: { energy_kcal: null, protein_g: 0, carbohydrates_g: null, fat_g: 0 } },
      { meal_type: 'other', meal_name: 'Mi merienda', nutrition: { energy_kcal: 0, protein_g: 0, carbohydrates_g: 0, fat_g: 0 } },
    ] } as unknown as NutritionDaily
    const rows = dailyMealEnergy(daily)
    expect(rows).toHaveLength(2)
    expect(rows[0]).toMatchObject({ label: 'Mi desayuno', kcal: null, protein_g: 20, carbohydrates_g: null, fat_g: 5, records: 2 })
    expect(rows[1]).toMatchObject({ label: 'Mi merienda', kcal: 0, protein_g: 0, carbohydrates_g: 0, fat_g: 0 })
  })
})
