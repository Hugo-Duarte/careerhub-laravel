import { http, HttpResponse } from 'msw'
import { describe, expect, it, vi } from 'vitest'
import { server } from '../../mocks/server'
import { ApiError, apiRequest, readXsrfToken } from './client'

describe('readXsrfToken', () => {
  it('returns the decoded XSRF-TOKEN cookie value', () => {
    expect(readXsrfToken('a=1; XSRF-TOKEN=abc%3D%3D; b=2')).toBe('abc==')
  })

  it('returns null when the cookie is absent', () => {
    expect(readXsrfToken('a=1; b=2')).toBeNull()
  })
})

describe('apiRequest', () => {
  it('sends JSON and AJAX headers and returns the parsed body', async () => {
    let captured: Request | undefined
    server.use(
      http.get('/api/echo', ({ request }) => {
        captured = request
        return HttpResponse.json({ hello: 'world' })
      }),
    )

    // Node's Request drops 'credentials', so assert on the init passed to fetch.
    const fetchSpy = vi.spyOn(globalThis, 'fetch')

    await expect(apiRequest('/api/echo')).resolves.toEqual({ hello: 'world' })
    expect(captured?.headers.get('Accept')).toBe('application/json')
    expect(captured?.headers.get('X-Requested-With')).toBe('XMLHttpRequest')
    expect(fetchSpy.mock.calls[0]?.[1]?.credentials).toBe('include')
    expect(captured?.headers.has('X-XSRF-TOKEN')).toBe(false)
  })

  it('echoes the XSRF-TOKEN cookie and sets Content-Type for requests with a body', async () => {
    document.cookie = 'XSRF-TOKEN=token%2Bvalue; path=/'
    let captured: Request | undefined
    server.use(
      http.post('/api/echo', ({ request }) => {
        captured = request
        return new HttpResponse(null, { status: 204 })
      }),
    )

    await expect(apiRequest('/api/echo', { method: 'POST', body: '{}' })).resolves.toBeNull()
    expect(captured?.headers.get('X-XSRF-TOKEN')).toBe('token+value')
    expect(captured?.headers.get('Content-Type')).toBe('application/json')
  })

  it('throws an ApiError with status and JSON body for non-2xx responses', async () => {
    server.use(
      http.get('/api/echo', () =>
        HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 }),
      ),
    )

    const error = await apiRequest('/api/echo').catch((e: unknown) => e)
    expect(error).toBeInstanceOf(ApiError)
    expect(error).toMatchObject({ status: 401, body: { message: 'Unauthenticated.' } })
  })

  it.each([
    ['120', 120],
    [' 0 ', 0],
    [null, null],
    ['Wed, 21 Oct 2026 07:28:00 GMT', null],
    ['-5', null],
    ['1.5', null],
  ])('reads Retry-After %j as %j seconds', async (header, expected) => {
    server.use(
      http.get('/api/echo', () =>
        HttpResponse.json(
          { message: 'Unavailable.' },
          { status: 503, headers: header === null ? {} : { 'Retry-After': header } },
        ),
      ),
    )

    const error = await apiRequest('/api/echo').catch((e: unknown) => e)
    expect((error as ApiError).retryAfterSeconds).toBe(expected)
  })

  it('throws a network ApiError (status 0) when the request fails', async () => {
    server.use(http.get('/api/echo', () => HttpResponse.error()))

    const error = await apiRequest('/api/echo').catch((e: unknown) => e)
    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).isNetworkError).toBe(true)
  })
})
