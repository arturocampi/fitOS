import type { Profile } from '../types/api'

export type UnitSystem = Profile['unit_system']

const KG_TO_LB = 2.2046226218
const CM_TO_IN = 0.3937007874
const KM_TO_MI = 0.6213711922

export function displayUnit(unit: string, system: UnitSystem) {
  if (system === 'imperial' && unit === 'kg') return 'lb'
  if (system === 'imperial' && unit === 'cm') return 'in'
  if (system === 'imperial' && unit === 'km') return 'mi'
  return unit
}

export function toDisplay(value: number | null | undefined, unit: string, system: UnitSystem) {
  if (value == null) return null
  if (system === 'imperial' && unit === 'kg') return value * KG_TO_LB
  if (system === 'imperial' && unit === 'cm') return value * CM_TO_IN
  if (system === 'imperial' && unit === 'km') return value * KM_TO_MI
  return value
}

export function toCanonical(value: number | null, unit: string, system: UnitSystem) {
  if (value == null) return null
  if (system === 'imperial' && unit === 'kg') return value / KG_TO_LB
  if (system === 'imperial' && unit === 'cm') return value / CM_TO_IN
  if (system === 'imperial' && unit === 'km') return value / KM_TO_MI
  return value
}

export function cmToFeetInches(cm: number | null) {
  const totalInches = (cm ?? 0) * CM_TO_IN
  const feet = Math.floor(totalInches / 12)
  return { feet: cm == null ? '' : String(feet), inches: cm == null ? '' : String(Math.round((totalInches - feet * 12) * 100) / 100) }
}

export function feetInchesToCm(feet: string | number, inches: string | number) {
  return (Number(feet || 0) * 12 + Number(inches || 0)) / CM_TO_IN
}
