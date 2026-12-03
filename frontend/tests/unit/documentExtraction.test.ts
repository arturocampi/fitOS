import { describe, it, expect } from 'vitest'
import type { DocumentExtractionPreview } from '../../types/api'
import { extractionDraft } from '../../services/documentExtraction'
import { measurementPayload } from '../../services/measurements'

describe('Borrador de extracción de PDF', () => {
  it('conserva ausencias y permite revisar unidades sin usar la fecha de subida', () => {
    const preview = { measured_local: null, values: { weight_kg: 86.4, body_fat_percent: 0, body_water_kg: null } } as unknown as DocumentExtractionPreview
    const draft = extractionDraft(preview, 'imperial')
    expect(draft.measured_at).toBe('')
    expect(draft.body_water_kg).toBe('')
    expect(draft.body_fat_percent).toBe(0)
    expect(Number(draft.weight_kg)).toBeCloseTo(190.48, 1)
    draft.measured_at = '2026-01-15T08:45'
    const payload = measurementPayload(draft, 'Europe/Madrid', 'imperial')
    expect(payload.measured_at).toBe('2026-01-15T07:45:00.000Z')
    expect(payload.weight_kg).toBeCloseTo(86.4, 2)
    expect(payload.source_type).toBe('report')
  })
})
