export type DateFormat = 'DD/MM/YYYY' | 'MM/DD/YYYY'

export function formatCalendarDate(value: string | null | undefined, format: DateFormat): string {
  if (!value) return '—'
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value)
  if (!match) return '—'
  return format === 'MM/DD/YYYY' ? `${match[2]}/${match[3]}/${match[1]}` : `${match[3]}/${match[2]}/${match[1]}`
}

export function formatInstant(value: string | number, timezone: string, format: DateFormat, withTime = false): string {
  const date = new Date(value)
  if (!Number.isFinite(date.getTime())) return '—'
  const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
    timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
  }).formatToParts(date).map(part => [part.type, part.value]))
  return `${formatCalendarDate(`${parts.year}-${parts.month}-${parts.day}`, format)}${withTime ? ` ${parts.hour}:${parts.minute}` : ''}`
}

export function parseDateInput(value: string, format: DateFormat, withTime = false): string | null {
  const text = value.trim()
  if (!text) return ''
  const iso = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?$/.exec(text)
  const displayed = /^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2}))?$/.exec(text)
  if (!iso && !displayed) return null
  const year = Number(iso?.[1] ?? displayed?.[3])
  const month = Number(iso?.[2] ?? displayed?.[format === 'MM/DD/YYYY' ? 1 : 2])
  const day = Number(iso?.[3] ?? displayed?.[format === 'MM/DD/YYYY' ? 2 : 1])
  const hour = iso?.[4] ?? displayed?.[4]
  const minute = iso?.[5] ?? displayed?.[5]
  const test = new Date(0)
  test.setUTCFullYear(year, month - 1, day)
  if (test.getUTCFullYear() !== year || test.getUTCMonth() !== month - 1 || test.getUTCDate() !== day) return null
  if (withTime && (hour === undefined || minute === undefined || Number(hour) > 23 || Number(minute) > 59)) return null
  if (!withTime && hour !== undefined) return null
  const date = `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
  return withTime ? `${date}T${hour}:${minute}` : date
}

export function formatDateInput(value: string, format: DateFormat, withTime = false): string {
  if (!value) return ''
  return `${formatCalendarDate(value, format)}${withTime && value.includes('T') ? ` ${value.slice(11, 16)}` : ''}`
}
