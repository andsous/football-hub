import assert from 'node:assert/strict'

const CHAMPIONSHIP_CODE = /^[A-Z0-9]{1,16}$/

function emptyRoute() {
  return {
    championshipCode: null,
    teamId: null,
    view: 'fixtures',
    period: 'all',
    venue: 'all',
  }
}

function serialize(route) {
  const params = new URLSearchParams()
  if (route.teamId !== null) {
    params.set('team', String(route.teamId))
  } else if (route.championshipCode !== null) {
    params.set('championship', route.championshipCode)
  }
  if (route.view !== 'fixtures') params.set('view', route.view)
  if (route.period === 'today') params.set('period', 'today')
  if (route.period === 'week') params.set('period', '7d')
  if (route.teamId !== null && route.venue !== 'all') params.set('venue', route.venue)
  const query = params.toString()
  return query === '' ? '' : `?${query}`
}

function parse(search) {
  const params = new URLSearchParams(search.startsWith('?') ? search.slice(1) : search)
  let dirty = false
  const route = emptyRoute()

  const championshipRaw = params.get('championship')
  if (championshipRaw !== null && championshipRaw.trim() !== '') {
    const code = championshipRaw.trim().toUpperCase()
    if (CHAMPIONSHIP_CODE.test(code)) {
      route.championshipCode = code
      if (code !== championshipRaw) dirty = true
    } else {
      dirty = true
    }
  }

  const teamRaw = params.get('team')
  if (teamRaw !== null && teamRaw.trim() !== '') {
    const teamId = Number.parseInt(teamRaw, 10)
    if (String(teamId) === teamRaw.trim() && Number.isInteger(teamId) && teamId > 0) {
      route.teamId = teamId
    } else {
      dirty = true
    }
  }

  if (route.teamId !== null && route.championshipCode !== null) {
    route.championshipCode = null
    dirty = true
  }

  const viewRaw = params.get('view')
  if (viewRaw === 'results') route.view = 'results'
  else if (viewRaw !== null && viewRaw !== '' && viewRaw !== 'fixtures') {
    route.view = 'fixtures'
    dirty = true
  }

  const periodRaw = params.get('period')
  if (periodRaw === 'today') route.period = 'today'
  else if (periodRaw === '7d' || periodRaw === 'week') {
    route.period = 'week'
    if (periodRaw === 'week') dirty = true
  } else if (periodRaw !== null && periodRaw !== '' && periodRaw !== 'all') {
    route.period = 'all'
    dirty = true
  }

  const venueRaw = params.get('venue')
  if (route.teamId === null) {
    route.venue = 'all'
    if (venueRaw !== null && venueRaw !== '') dirty = true
  } else if (venueRaw === 'home' || venueRaw === 'away') {
    route.venue = venueRaw
  } else if (venueRaw !== null && venueRaw !== '' && venueRaw !== 'all') {
    route.venue = 'all'
    dirty = true
  }

  const normalized = search === '' || search === '?' ? '' : search.startsWith('?') ? search : `?${search}`
  if (serialize(route) !== normalized) dirty = true

  return { route, dirty }
}

function matchInVenue(match, teamId, venue) {
  if (venue === 'all' || teamId === null) return true
  if (venue === 'home') return match.home_team.id === teamId
  return match.away_team.id === teamId
}

function featuredAndListed(matches, tab) {
  const featured = tab === 'fixtures' && matches.length > 0 ? matches[0] : null
  const listed = featured === null ? matches : matches.filter((match) => match.id !== featured.id)
  return { featured, listed }
}

const parsedPl = parse('?championship=PL&view=fixtures')
assert.equal(parsedPl.route.championshipCode, 'PL')
assert.equal(parsedPl.route.view, 'fixtures')
assert.equal(serialize(parsedPl.route), '?championship=PL')
assert.equal(parsedPl.dirty, true)

const parsedTeam = parse('?team=12&view=results&venue=home')
assert.equal(parsedTeam.route.teamId, 12)
assert.equal(parsedTeam.route.view, 'results')
assert.equal(parsedTeam.route.venue, 'home')
assert.equal(serialize(parsedTeam.route), '?team=12&view=results&venue=home')

const both = parse('?championship=PL&team=12')
assert.equal(both.route.teamId, 12)
assert.equal(both.route.championshipCode, null)
assert.equal(both.dirty, true)
assert.equal(serialize(both.route), '?team=12')

const invalid = parse('?championship=***&view=live&period=month&venue=home')
assert.equal(invalid.route.championshipCode, null)
assert.equal(invalid.route.view, 'fixtures')
assert.equal(invalid.route.period, 'all')
assert.equal(invalid.route.venue, 'all')
assert.equal(invalid.dirty, true)
assert.equal(serialize(invalid.route), '')

const venueWithoutTeam = parse('?championship=BSA&venue=away')
assert.equal(venueWithoutTeam.route.venue, 'all')
assert.equal(serialize(venueWithoutTeam.route), '?championship=BSA')

const weekAlias = parse('?championship=PD&period=week')
assert.equal(weekAlias.route.period, 'week')
assert.equal(serialize(weekAlias.route), '?championship=PD&period=7d')

const home = { id: 1, home_team: { id: 10 }, away_team: { id: 20 } }
const away = { id: 2, home_team: { id: 20 }, away_team: { id: 10 } }
assert.equal(matchInVenue(home, 10, 'home'), true)
assert.equal(matchInVenue(home, 10, 'away'), false)
assert.equal(matchInVenue(away, 10, 'away'), true)
assert.equal(matchInVenue(home, 10, 'all'), true)
assert.equal(matchInVenue(home, null, 'home'), true)

const filtered = [home, away].filter((match) => matchInVenue(match, 10, 'home'))
assert.equal(filtered.length, 1)
assert.equal(`Exibindo ${filtered.length} de 2 resultados disponíveis`, 'Exibindo 1 de 2 resultados disponíveis')

const { featured, listed } = featuredAndListed(
  [
    { id: 100 },
    { id: 101 },
  ],
  'fixtures',
)
assert.equal(featured.id, 100)
assert.equal(listed.length, 1)
assert.equal(listed[0].id, 101)

const emptyCollection = featuredAndListed([], 'fixtures')
assert.equal(emptyCollection.featured, null)
assert.equal(emptyCollection.listed.length, 0)

console.log('navigation and venue filter checks passed')
