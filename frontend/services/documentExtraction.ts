import type { DocumentExtractionPreview } from '../types/api'
import { fields } from './measurements'
import { toDisplay, type UnitSystem } from './units'

export function extractionDraft(preview: DocumentExtractionPreview, unitSystem: UnitSystem): Record<string, string | number> {
  return {
    measured_at: preview.measured_local ?? '',
    time_precision: 'datetime',
    source_type: 'report',
    notes: '',
    ...Object.fromEntries(fields.map(field => [field.key, toDisplay(preview.linked_measurement_values?.[field.key] ?? preview.values[field.key], field.unit, unitSystem) ?? ''])),
  }
}
