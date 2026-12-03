import { describe, expect, it } from 'vitest'
import type { ActivityDay, CardioSession, SleepLog } from '../../types/api'
import { activityDayValue, activityDraft, activityPayload, sleepDraftDuration } from '../../services/activity'

describe('Actividad manual', () => {
  it('mantiene cero pasos y las ausencias opcionales', () => {
    const draft = activityDraft(null, 'Europe/Madrid', 'metric')
    draft.steps = 0
    draft.logged_on = '2026-01-15'
    expect(activityPayload('steps', draft, 'Europe/Madrid', 'metric')).toMatchObject({ steps: 0, logged_on: '2026-01-15', source_type: 'manual', notes: null })
    draft.started_at = '2026-01-15T09:00'
    draft.duration_minutes = 30
    expect(activityPayload('cardio', draft, 'Europe/Madrid', 'metric')).toMatchObject({ started_at: '2026-01-15T08:00:00.000Z', duration_seconds: 1800, distance_km: null, average_heart_rate: null })
    draft.distance = 0
    expect(activityPayload('cardio', draft, 'Europe/Madrid', 'metric')).toMatchObject({ distance_km: 0 })
  })
  it('convierte millas y preserva instantes al editar un registro', () => {
    const cardio = { id: 1, started_at: '2026-01-15T08:00:25Z', activity_type: 'running', duration_seconds: 1400, distance_km: 5, average_heart_rate: 120, maximum_heart_rate: null, notes: null } as CardioSession
    const draft = activityDraft(cardio, 'Europe/Madrid', 'imperial')
    expect(Number(draft.distance)).toBeCloseTo(3.10685596, 5)
    const payload = activityPayload('cardio', draft, 'Europe/Madrid', 'imperial', cardio)
    expect(payload).toMatchObject({ distance_km: 5, duration_seconds: 1400, started_at: cardio.started_at })
  })
  it('deriva sueño cruzando medianoche y cambios de horario reales', () => {
    const draft = activityDraft(null, 'Europe/Madrid', 'metric')
    draft.started_at = '2026-03-28T23:00'
    draft.ended_at = '2026-03-29T07:00'
    expect(sleepDraftDuration(draft, 'Europe/Madrid')).toBe(7 * 3600)
    expect(activityPayload('sleep', draft, 'Europe/Madrid', 'metric')).toMatchObject({ quality: null, ended_at: '2026-03-29T05:00:00.000Z' })
    draft.ended_at = '2026-03-28T22:00'
    expect(() => activityPayload('sleep', draft, 'Europe/Madrid', 'metric')).toThrow('fin después')
    draft.ended_at = '2026-03-29T02:30'
    expect(() => activityPayload('sleep', draft, 'Europe/Madrid', 'metric')).toThrow('no existe')
    const sleep = { id: 2, started_at: '2026-10-25T01:30:00Z', ended_at: '2026-10-25T06:00:00Z', duration_seconds: 16200, quality: null, notes: null } as SleepLog
    expect(activityPayload('sleep', activityDraft(sleep, 'Europe/Madrid', 'metric'), 'Europe/Madrid', 'metric', sleep)).toMatchObject({ started_at: sleep.started_at, ended_at: sleep.ended_at })
  })
  it('mantiene huecos y ceros del gráfico sin mezclar unidades', () => {
    const day: ActivityDay = { date: '2026-01-15', steps: 0, cardio_duration_seconds: 1800, cardio_distance_km: null, sleep_duration_seconds: null }
    expect(activityDayValue(day, 'steps')).toBe(0)
    expect(activityDayValue(day, 'cardio')).toBe(30)
    expect(activityDayValue(day, 'sleep')).toBeNull()
  })
})
