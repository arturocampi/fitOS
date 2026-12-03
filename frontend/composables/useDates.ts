import { formatCalendarDate, formatInstant, type DateFormat } from '~/services/dates'

export function useDates() {
  const { user, timezone } = useAuth()
  const dateFormat = computed<DateFormat>(() => user.value?.profile.date_format ?? 'DD/MM/YYYY')
  const calendarDate = (value: string | null | undefined) => formatCalendarDate(value, dateFormat.value)
  const date = (value: string | number) => typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
    ? calendarDate(value) : formatInstant(value, timezone.value, dateFormat.value)
  const dateTime = (value: string | number) => formatInstant(value, timezone.value, dateFormat.value, true)
  return { dateFormat, calendarDate, date, dateTime }
}
