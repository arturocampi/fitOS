import { describe, expect, it } from 'vitest'
import { cmToFeetInches, displayUnit, feetInchesToCm, toCanonical, toDisplay } from '../../services/units'

describe('Unidades del perfil', () => {
  it('convierte kg y cm sin cambiar el valor canónico', () => {
    expect(toDisplay(100, 'kg', 'imperial')).toBeCloseTo(220.462, 3)
    expect(toCanonical(220.46226218, 'kg', 'imperial')).toBeCloseTo(100, 5)
    expect(displayUnit('kg', 'imperial')).toBe('lb')
    expect(displayUnit('%', 'imperial')).toBe('%')
    expect(toDisplay(5, 'km', 'imperial')).toBeCloseTo(3.10685596, 5)
    expect(toCanonical(3.106855961, 'km', 'imperial')).toBeCloseTo(5, 5)
    expect(displayUnit('km', 'imperial')).toBe('mi')
  })

  it('convierte altura entre centímetros y pies/pulgadas', () => {
    expect(feetInchesToCm(5, 11)).toBeCloseTo(180.34, 1)
    expect(cmToFeetInches(180.34)).toEqual({ feet: '5', inches: '11' })
  })
})
