import { describe, expect, it } from 'vitest'
import { targetDraft, targetPayload } from '../../services/nutritionDiary'

describe('Objetivos del diario nutricional', () => {
  it('conserva ceros escritos y convierte campos vacíos en null', () => {
    const draft = targetDraft()
    draft.starts_on = '2026-01-01'
    draft.energy_kcal = '2000'
    draft.protein_g = ''
    draft.fiber_g = '0'

    expect(targetPayload(draft)).toEqual({
      starts_on: '2026-01-01',
      ends_on: null,
      energy_kcal: 2000,
      protein_g: null,
      carbohydrates_g: null,
      fat_g: null,
      fiber_g: 0,
    })
  })
})
