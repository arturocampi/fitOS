import { describe, expect, it } from 'vitest'
import { foodDraft, foodPayload, formatNutrient } from '../../services/foods'

describe('Alimentos y valores opcionales', () => {
  it('conserva cero y convierte únicamente los campos vacíos en null', () => {
    const draft = foodDraft()
    draft.name = 'Agua con gas'
    draft.energy_kcal = '0'
    draft.protein_g = ''

    const payload = foodPayload(draft)
    expect(payload.energy_kcal).toBe(0)
    expect(payload.protein_g).toBeNull()
    expect(payload.brand).toBeNull()
    expect(formatNutrient(null, 'protein_g')).toBe('—')
    expect(formatNutrient(0, 'energy_kcal')).toBe('0')
  })
})
