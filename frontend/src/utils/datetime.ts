const TIMEZONE = 'America/Sao_Paulo'
const LOCALE = 'pt-BR'

export function formatMatchTime(iso: string): string {
  return new Intl.DateTimeFormat(LOCALE, {
    timeZone: TIMEZONE,
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(iso))
}

export function formatMatchDateLabel(iso: string): string {
  const label = new Intl.DateTimeFormat(LOCALE, {
    timeZone: TIMEZONE,
    weekday: 'long',
    day: 'numeric',
    month: 'long',
  }).format(new Date(iso))

  return label.charAt(0).toUpperCase() + label.slice(1)
}

export function dateGroupKey(iso: string): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: TIMEZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date(iso))
}

export function formatSyncedAt(iso: string): string {
  return new Intl.DateTimeFormat(LOCALE, {
    timeZone: TIMEZONE,
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(iso))
}

export function formatWindowDate(isoDate: string): string {
  return new Intl.DateTimeFormat(LOCALE, {
    timeZone: TIMEZONE,
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(new Date(`${isoDate}T12:00:00Z`))
}

export function todayGroupKey(): string {
  return dateGroupKey(new Date().toISOString())
}

export function shiftGroupKey(key: string, days: number): string {
  const [year, month, day] = key.split('-').map(Number)
  const shifted = new Date(Date.UTC(year ?? 1970, (month ?? 1) - 1, (day ?? 1) + days, 12, 0, 0))
  return dateGroupKey(shifted.toISOString())
}

export type PeriodFilter = 'all' | 'today' | 'week'

export function matchInPeriod(
  scheduledAt: string,
  filter: PeriodFilter,
  direction: 'future' | 'past',
): boolean {
  if (filter === 'all') {
    return true
  }

  const key = dateGroupKey(scheduledAt)
  const today = todayGroupKey()

  if (filter === 'today') {
    return key === today
  }

  if (direction === 'future') {
    return key >= today && key <= shiftGroupKey(today, 6)
  }

  return key <= today && key >= shiftGroupKey(today, -6)
}
