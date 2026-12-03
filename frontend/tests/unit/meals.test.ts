import { describe, expect, it } from 'vitest'
import { mealNutrition, scaledNutrition } from '../../services/meals'
import type { Food } from '../../types/api'

function food(values: Food['nutrition_per_100g']): Pick<Food, 'nutrition_per_100g'> {
  return { nutrition_per_100g: values }
}

describe('Totales de comidas reutilizables', () => {
  it('escala por gramos y suma los nutrientes conocidos', () => {
    const complete = food({
      energy_kcal: 200,
      protein_g: 10,
      carbohydrates_g: 20,
      fat_g: 5,
      fiber_g: 2,
    })

    expect(scaledNutrition(complete, 150)).toEqual({
      energy_kcal: 300,
      protein_g: 15,
      carbohydrates_g: 30,
      fat_g: 7.5,
      fiber_g: 3,
    })
    expect(mealNutrition([
      { food: complete, grams: 100 },
      { food: complete, grams: 50 },
    ]).values.energy_kcal).toBe(300)
  })

  it('mantiene null si cualquier ingrediente desconoce el nutriente y conserva cero', () => {
    const summary = mealNutrition([
      {
        food: food({ energy_kcal: 100, protein_g: 5, carbohydrates_g: 0, fat_g: 0, fiber_g: 0 }),
        grams: 100,
      },
      {
        food: food({ energy_kcal: 0, protein_g: null, carbohydrates_g: 0, fat_g: 0, fiber_g: null }),
        grams: 50,
      },
    ])

    expect(summary.values.energy_kcal).toBe(100)
    expect(summary.values.carbohydrates_g).toBe(0)
    expect(summary.values.protein_g).toBeNull()
    expect(summary.completeness.protein_g).toBe(false)
    expect(summary.dataComplete).toBe(false)
  })

  it('considera una comida vacía incompleta, no una suma de ceros', () => {
    const summary = mealNutrition([])
    expect(summary.values.energy_kcal).toBeNull()
    expect(summary.completeness.energy_kcal).toBe(false)
    expect(summary.dataComplete).toBe(false)
  })
})
