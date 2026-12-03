import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import {
  dateGroupKey,
  formatMatchTime,
  matchInPeriod,
  shiftGroupKey,
  todayGroupKey,
} from '@/utils/datetime'

describe('datetime', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2026-12-03T15:00:00.000Z'))
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('converts UTC instants to America/Sao_Paulo', () => {
    expect(formatMatchTime('2026-12-03T20:00:00Z')).toBe('17:00')
    expect(dateGroupKey('2026-12-03T20:00:00Z')).toBe('2026-12-03')
  })

  it('groups dates using Sao Paulo midnight, not the browser offset', () => {
    expect(dateGroupKey('2026-12-03T02:30:00Z')).toBe('2026-12-02')
    expect(dateGroupKey('2026-12-03T03:00:00Z')).toBe('2026-12-03')
    expect(todayGroupKey()).toBe('2026-12-03')
  })

  it('accepts every match when the period is all', () => {
    expect(matchInPeriod('2020-01-01T12:00:00Z', 'all', 'future')).toBe(true)
  })

  it('keeps today, the next six days and rejects the eighth for upcoming fixtures', () => {
    const today = '2026-12-03T18:00:00-03:00'
    const tomorrow = `${shiftGroupKey('2026-12-03', 1)}T18:00:00-03:00`
    const daySeven = `${shiftGroupKey('2026-12-03', 6)}T18:00:00-03:00`
    const dayEight = `${shiftGroupKey('2026-12-03', 7)}T18:00:00-03:00`

    expect(matchInPeriod(today, 'today', 'future')).toBe(true)
    expect(matchInPeriod(tomorrow, 'today', 'future')).toBe(false)
    expect(matchInPeriod(tomorrow, 'week', 'future')).toBe(true)
    expect(matchInPeriod(daySeven, 'week', 'future')).toBe(true)
    expect(matchInPeriod(dayEight, 'week', 'future')).toBe(false)
  })

  it('keeps the last six days for results and rejects older dates', () => {
    const yesterday = `${shiftGroupKey('2026-12-03', -1)}T18:00:00-03:00`
    const weekAgo = `${shiftGroupKey('2026-12-03', -6)}T18:00:00-03:00`
    const eightAgo = `${shiftGroupKey('2026-12-03', -7)}T18:00:00-03:00`

    expect(matchInPeriod(yesterday, 'week', 'past')).toBe(true)
    expect(matchInPeriod(weekAgo, 'week', 'past')).toBe(true)
    expect(matchInPeriod(eightAgo, 'week', 'past')).toBe(false)
  })
})
