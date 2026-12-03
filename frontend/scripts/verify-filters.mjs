import assert from 'node:assert/strict'

function todayGroupKey(now = new Date()) {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Sao_Paulo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(now)
}

function shiftGroupKey(key, days) {
  const [year, month, day] = key.split('-').map(Number)
  const shifted = new Date(Date.UTC(year, month - 1, day + days, 12, 0, 0))
  return todayGroupKey(shifted)
}

function matchInPeriod(scheduledAt, filter, direction) {
  if (filter === 'all') return true
  const key = todayGroupKey(new Date(scheduledAt))
  const today = todayGroupKey()
  if (filter === 'today') return key === today
  if (direction === 'future') return key >= today && key <= shiftGroupKey(today, 6)
  return key <= today && key >= shiftGroupKey(today, -6)
}

function winnerSide(home, away) {
  if (home === null || away === null) return null
  if (home > away) return 'home'
  if (away > home) return 'away'
  return 'draw'
}

const today = todayGroupKey()
const todayIso = `${today}T18:00:00-03:00`
const tomorrowKey = shiftGroupKey(today, 1)
const tomorrowIso = `${tomorrowKey}T18:00:00-03:00`
const eightDaysIso = `${shiftGroupKey(today, 8)}T18:00:00-03:00`
const yesterdayIso = `${shiftGroupKey(today, -1)}T18:00:00-03:00`
const eightAgoIso = `${shiftGroupKey(today, -8)}T18:00:00-03:00`

assert.equal(matchInPeriod(todayIso, 'all', 'future'), true)
assert.equal(matchInPeriod(todayIso, 'today', 'future'), true)
assert.equal(matchInPeriod(tomorrowIso, 'today', 'future'), false)
assert.equal(matchInPeriod(tomorrowIso, 'week', 'future'), true)
assert.equal(matchInPeriod(eightDaysIso, 'week', 'future'), false)
assert.equal(matchInPeriod(yesterdayIso, 'week', 'past'), true)
assert.equal(matchInPeriod(eightAgoIso, 'week', 'past'), false)
assert.equal(winnerSide(2, 1), 'home')
assert.equal(winnerSide(0, 0), 'draw')
assert.equal(winnerSide(0, 1), 'away')
assert.equal(winnerSide(null, 1), null)
assert.equal(winnerSide(0, null), null)
assert.equal(todayGroupKey(new Date('2026-12-03T02:30:00Z')), '2026-12-02')
assert.equal(todayGroupKey(new Date('2026-12-03T03:00:00Z')), '2026-12-03')

console.log('filter and score checks passed')
