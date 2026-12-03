import { describe, expect, it } from 'vitest'
import { ApiError, isAbortError } from '@/services/http'

describe('http errors', () => {
  it('detects abort errors without treating them as failures', () => {
    expect(isAbortError(new DOMException('Aborted', 'AbortError'))).toBe(true)
    expect(isAbortError(new Error('boom'))).toBe(false)
  })

  it('keeps the HTTP status on ApiError', () => {
    const error = new ApiError(503, 'Os dados estão temporariamente indisponíveis.')
    expect(error.status).toBe(503)
    expect(error.message).toContain('indisponíveis')
  })
})
