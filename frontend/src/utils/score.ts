export function hasScore(value: number | null): value is number {
  return value !== null
}

export function formatScore(value: number | null): string {
  return hasScore(value) ? String(value) : '–'
}

export function winnerSide(
  home: number | null,
  away: number | null,
): 'home' | 'away' | 'draw' | null {
  if (!hasScore(home) || !hasScore(away)) {
    return null
  }

  if (home > away) {
    return 'home'
  }

  if (away > home) {
    return 'away'
  }

  return 'draw'
}
