import { describe, it, expect } from 'vitest'
import { formatCalendarDate, formatInstant, formatDateInput, parseDateInput } from '../../services/dates'

describe('Formato de fecha del perfil', () => {
  it('muestra días civiles sin desplazarlos por la zona horaria', () => {
    expect(formatCalendarDate('2026-01-15', 'DD/MM/YYYY')).toBe('15/01/2026')
    expect(formatCalendarDate('2026-01-15', 'MM/DD/YYYY')).toBe('01/15/2026')
    expect(formatCalendarDate(null, 'DD/MM/YYYY')).toBe('—')
    expect(formatDateInput('2026-01-15T08:45', 'MM/DD/YYYY', true)).toBe('01/15/2026 08:45')
  })
  it('muestra instantes en la zona del perfil usando la preferencia', () => {
    expect(formatInstant('2026-01-01T23:30:00Z', 'Europe/Madrid', 'DD/MM/YYYY', true)).toBe('02/01/2026 00:30')
    expect(formatInstant('2026-01-01T23:30:00Z', 'America/New_York', 'MM/DD/YYYY')).toBe('01/01/2026')
  })
  it('interpreta ambas preferencias y rechaza fechas y horas imposibles', () => {
    expect(parseDateInput('04/05/2026', 'DD/MM/YYYY')).toBe('2026-05-04')
    expect(parseDateInput('04/05/2026', 'MM/DD/YYYY')).toBe('2026-04-05')
    expect(parseDateInput('02/29/2024 08:45', 'MM/DD/YYYY', true)).toBe('2024-02-29T08:45')
    for (const invalid of ['29/02/2026', '31/04/2026', '00/12/2026', '15/13/2026', '15/01/2026 08:45']) {
      expect(parseDateInput(invalid, 'DD/MM/YYYY')).toBeNull()
    }
    for (const invalid of ['15/01/2026', '15/01/2026 24:01', '15/01/2026 23:60']) {
      expect(parseDateInput(invalid, 'DD/MM/YYYY', true)).toBeNull()
    }
    expect(parseDateInput('', 'DD/MM/YYYY')).toBe('')
    expect(parseDateInput('2026-01-15', 'MM/DD/YYYY')).toBe('2026-01-15')
  })
})
