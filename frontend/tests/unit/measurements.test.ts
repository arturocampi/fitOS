import { describe, it, expect } from 'vitest'
import {
  toUtc,
  localDateTime,
  measurementPayload,
  draftMeasurement,
  formatNumber,
  measurementDate,
} from '../../services/measurements'
describe('Fechas y campos opcionales', () => {
  it('convierte la zona del perfil y respeta el horario de verano', () => {
    expect(toUtc('2026-01-02T00:30', 'Europe/Madrid')).toBe(
      '2026-01-01T23:30:00.000Z',
    )
    expect(toUtc('2026-07-02T10:00', 'Europe/Madrid')).toBe(
      '2026-07-02T08:00:00.000Z',
    )
    expect(localDateTime('2026-01-01T23:30:00Z', 'Europe/Madrid')).toBe(
      '2026-01-02T00:30',
    )
    expect(() => toUtc('2026-03-29T02:30', 'Europe/Madrid')).toThrow(
      'Esta hora no existe',
    )
  })
  it('envía nulos para campos vacíos y conserva ceros válidos', () => {
    const draft = draftMeasurement(null, 'Europe/Madrid')
    draft.body_fat_percent = 0
    const payload = measurementPayload(draft, 'Europe/Madrid')
    expect(payload.weight_kg).toBeNull()
    expect(payload.body_fat_percent).toBe(0)
    expect(formatNumber(null)).toBe('—')
    expect(formatNumber(0)).toBe('0')
  })
  it('conserva el día sin inventar una hora para las mediciones CSV', () => {
    const record = { id: 1, measured_at: '2026-03-28T23:00:00Z', measurement_date: '2026-03-29', time_precision: 'date' as const, source_type: 'myfitnesspal_csv', notes: null, metrics: {}, weight_kg: 75 }
    expect(measurementDate(record, 'Pacific/Honolulu')).toBe('29/03/2026')
    expect(measurementDate(record, 'Pacific/Honolulu', 'MM/DD/YYYY')).toBe('03/29/2026')
    expect(measurementDate(record, 'Pacific/Honolulu')).not.toContain(':')
    const draft = draftMeasurement(record, 'Pacific/Honolulu')
    const payload = measurementPayload(draft, 'Pacific/Honolulu')
    expect(payload).not.toHaveProperty('measured_at')
    expect(payload.weight_kg).toBe(75)
  })
})
