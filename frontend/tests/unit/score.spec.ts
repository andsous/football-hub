import { describe, expect, it } from 'vitest'
import { formatScore, winnerSide } from '@/utils/score'

describe('score', () => {
  it('treats zero as a valid score', () => {
    expect(formatScore(0)).toBe('0')
    expect(winnerSide(0, 1)).toBe('away')
  })

  it('detects a 0-0 draw', () => {
    expect(winnerSide(0, 0)).toBe('draw')
  })

  it('does not highlight an incomplete score', () => {
    expect(winnerSide(null, 1)).toBeNull()
    expect(winnerSide(0, null)).toBeNull()
    expect(formatScore(null)).toBe('–')
  })

  it('detects home and away wins', () => {
    expect(winnerSide(2, 1)).toBe('home')
    expect(winnerSide(1, 3)).toBe('away')
  })
})
