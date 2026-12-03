import type { Measurement } from '../types/api'
import { displayUnit, toCanonical, toDisplay, type UnitSystem } from './units'
import { formatCalendarDate, formatInstant, type DateFormat } from './dates'
export const fields = [
  { key: 'weight_kg', label: 'Peso', unit: 'kg' },
  { key: 'body_fat_percent', label: 'Grasa corporal', unit: '%' },
  { key: 'fat_mass_kg', label: 'Masa grasa', unit: 'kg' },
  { key: 'skeletal_muscle_kg', label: 'Músculo esquelético', unit: 'kg' },
  { key: 'lean_mass_kg', label: 'Masa libre de grasa', unit: 'kg' },
  { key: 'body_water_kg', label: 'Agua corporal', unit: 'kg' },
  {
    key: 'basal_metabolic_rate_kcal',
    label: 'Metabolismo basal',
    unit: 'kcal',
  },
  { key: 'visceral_fat_level', label: 'Grasa visceral', unit: 'nivel' },
  { key: 'waist_cm', label: 'Cintura', unit: 'cm' },
  { key: 'chest_cm', label: 'Pecho', unit: 'cm' },
  { key: 'arm_cm', label: 'Brazo', unit: 'cm' },
  { key: 'thigh_cm', label: 'Muslo', unit: 'cm' },
] as const
export const sources: Record<string, string> = {
  manual: 'Manual',
  inbody: 'InBody',
  scale: 'Báscula',
  report: 'Informe',
  myfitnesspal_csv: 'MyFitnessPal · CSV',
}
export const kinds: Record<string, string> = {
  observed: 'Registrado',
  derived: 'Derivado',
  estimated: 'Estimado',
}
export function formatNumber(value: number | null | undefined) {
  return value == null
    ? '—'
    : new Intl.NumberFormat('es-ES', { maximumFractionDigits: 2 }).format(value)
}
export function localDateTime(iso: string, timezone: string) {
  const parts = new Intl.DateTimeFormat('sv-SE', {
    timeZone: timezone,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(new Date(iso))
  const p = Object.fromEntries(parts.map((x) => [x.type, x.value]))
  return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`
}
export function toUtc(local: string, timezone: string) {
  const target = Date.parse(`${local}:00Z`)
  let candidate = target
  if (!Number.isFinite(target))
    throw new Error('Introduce una fecha y hora válidas.')
  for (let i = 0; i < 4; i++) {
    const represented = Date.parse(
      `${localDateTime(new Date(candidate).toISOString(), timezone)}:00Z`,
    )
    const difference = target - represented
    if (!difference) return new Date(candidate).toISOString()
    candidate += difference
  }
  throw new Error('Esta hora no existe por el cambio horario. Elige otra hora.')
}
export function draftMeasurement(
  measurement: Measurement | null,
  timezone: string,
  source = 'manual',
  unitSystem: UnitSystem = 'metric',
) {
  return {
    date_only_form: 1,
    measurement_date: measurement?.measurement_date ?? localDateTime(new Date().toISOString(), timezone).slice(0, 10),
    original_measurement_date: measurement?.measurement_date ?? '',
    time_precision: measurement?.time_precision ?? 'datetime',
    measured_at: localDateTime(
      measurement?.measured_at || new Date().toISOString(),
      timezone,
    ),
    source_type: measurement?.source_type || source,
    notes: measurement?.notes || '',
    ...Object.fromEntries(
      fields.map((f) => [
        f.key,
        measurement?.[f.key] == null
          ? ''
          : (toDisplay(Number(measurement[f.key]), f.unit, unitSystem) ?? ''),
      ]),
    ),
  } as Record<string, string | number>
}
export function measurementPayload(
  draft: Record<string, string | number>,
  timezone: string,
  unitSystem: UnitSystem = 'metric',
): { measured_at?: string; measured_on?: string; source_type: string; notes: string | null } & Record<
  (typeof fields)[number]['key'],
  number | null
> {
  return {
    ...(draft.date_only_form
      ? draft.measurement_date !== draft.original_measurement_date
        ? { measured_on: String(draft.measurement_date) }
        : {}
      : draft.time_precision === 'date' ? {} : { measured_at: toUtc(String(draft.measured_at), timezone) }),
    source_type: String(draft.source_type),
    notes: draft.notes ? String(draft.notes) : null,
    ...(Object.fromEntries(
      fields.map((f) => [
        f.key,
        draft[f.key] === ''
          ? null
          : toCanonical(Number(draft[f.key]), f.unit, unitSystem),
      ]),
    ) as Record<(typeof fields)[number]['key'], number | null>),
  }
}

export function measurementDate(record: { measured_at: string; measurement_date?: string | null; time_precision?: string }, timezone: string, format: DateFormat = 'DD/MM/YYYY') {
  return record.measurement_date ? formatCalendarDate(record.measurement_date, format) : formatInstant(record.measured_at, timezone, format)
}

export function displayedMetric(value: number | null | undefined, unit: string, unitSystem: UnitSystem) {
  return { value: toDisplay(value, unit, unitSystem), unit: displayUnit(unit, unitSystem) }
}
export function rangeQuery(days: number, timezone: string) {
  if (!days) return ''
  const today = localDateTime(new Date().toISOString(), timezone).slice(0, 10)
  const start = new Date(`${today}T12:00:00Z`)
  start.setUTCDate(start.getUTCDate() - days + 1)
  return `?from=${start.toISOString().slice(0, 10)}&to=${today}`
}
