import type { ActivityDay, ActivityRecord, CardioSession } from '../types/api'
import { localDateTime, toUtc } from './measurements'
import { toCanonical, toDisplay, type UnitSystem } from './units'

export type ActivityKind = 'steps' | 'cardio' | 'sleep'
export const activityTabs = [
  { kind: 'steps', label: 'Pasos', unit: 'pasos' },
  { kind: 'cardio', label: 'Cardio', unit: 'min' },
  { kind: 'sleep', label: 'Sueño', unit: 'h' },
] as const
export const cardioTypes: Record<CardioSession['activity_type'], string> = {
  walking: 'Caminar', running: 'Correr', cycling: 'Ciclismo', swimming: 'Natación', rowing: 'Remo', elliptical: 'Elíptica', hiking: 'Senderismo', other: 'Otro',
}
export const sleepQualities: Record<number, string> = { 1: 'Muy mala', 2: 'Mala', 3: 'Normal', 4: 'Buena', 5: 'Muy buena' }
export interface ActivityDraft {
  logged_on: string
  steps: string | number
  activity_type: CardioSession['activity_type']
  started_at: string
  ended_at: string
  duration_minutes: string | number
  distance: string | number
  average_heart_rate: string | number
  maximum_heart_rate: string | number
  quality: string | number
  notes: string
}
export function activityDraft(record: ActivityRecord | null, timezone: string, unitSystem: UnitSystem): ActivityDraft {
  return {
    logged_on: record && 'logged_on' in record ? record.logged_on : localDateTime(new Date().toISOString(), timezone).slice(0, 10),
    steps: record && 'steps' in record ? record.steps : '',
    activity_type: record && 'activity_type' in record ? record.activity_type : 'walking',
    started_at: record && 'started_at' in record ? localDateTime(record.started_at, timezone) : '',
    ended_at: record && 'ended_at' in record ? localDateTime(record.ended_at, timezone) : '',
    duration_minutes: record && 'activity_type' in record ? record.duration_seconds / 60 : '',
    distance: record && 'distance_km' in record ? toDisplay(record.distance_km, 'km', unitSystem) ?? '' : '',
    average_heart_rate: record && 'average_heart_rate' in record ? record.average_heart_rate ?? '' : '',
    maximum_heart_rate: record && 'maximum_heart_rate' in record ? record.maximum_heart_rate ?? '' : '',
    quality: record && 'quality' in record ? record.quality ?? '' : '',
    notes: record?.notes ?? '',
  }
}

export function activityPayload(kind: ActivityKind, draft: ActivityDraft, timezone: string, unitSystem: UnitSystem, record: ActivityRecord | null = null) {
  const optional = (value: string | number) => value === '' ? null : Number(value)
  const common = { notes: draft.notes.trim() || null, source_type: 'manual' as const }
  if (kind === 'steps') return { ...common, logged_on: draft.logged_on, steps: Number(draft.steps) }
  const started_at = record && 'started_at' in record && draft.started_at === localDateTime(record.started_at, timezone)
    ? record.started_at : toUtc(draft.started_at, timezone)
  if (kind === 'cardio') return {
    ...common, activity_type: draft.activity_type, started_at,
    duration_seconds: Math.round(Number(draft.duration_minutes) * 60),
    distance_km: draft.distance === '' ? null : Math.round(toCanonical(Number(draft.distance), 'km', unitSystem)! * 1000) / 1000,
    average_heart_rate: optional(draft.average_heart_rate), maximum_heart_rate: optional(draft.maximum_heart_rate),
  }
  const ended_at = record && 'ended_at' in record && draft.ended_at === localDateTime(record.ended_at, timezone)
    ? record.ended_at : toUtc(draft.ended_at, timezone)
  const seconds = (Date.parse(ended_at) - Date.parse(started_at)) / 1000
  if (seconds < 60 || seconds > 86400) throw new Error('El sueño debe durar entre un minuto y 24 horas, con el fin después del inicio.')
  return { ...common, started_at, ended_at, quality: optional(draft.quality) }
}

export function sleepDraftDuration(draft: ActivityDraft, timezone: string): number | null {
  try {
    if (!draft.started_at || !draft.ended_at) return null
    const seconds = (Date.parse(toUtc(draft.ended_at, timezone)) - Date.parse(toUtc(draft.started_at, timezone))) / 1000
    return seconds >= 60 && seconds <= 86400 ? seconds : null
  } catch { return null }
}

export function activityDayValue(day: ActivityDay, kind: ActivityKind): number | null {
  if (kind === 'steps') return day.steps
  if (kind === 'cardio') return day.cardio_duration_seconds === null ? null : day.cardio_duration_seconds / 60
  return day.sleep_duration_seconds === null ? null : day.sleep_duration_seconds / 3600
}
