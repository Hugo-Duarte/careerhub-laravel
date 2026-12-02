import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { invalidCredentialsResponse, testUser } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { ApiError, InvalidResponseError } from '../../../shared/api/client'
import { AuthRepository } from './AuthRepository'

const repository = new AuthRepository()

describe('AuthRepository.login', () => {
  it('fetches the CSRF cookie first, then posts the credentials with the XSRF token', async () => {
    const calls: string[] = []
    let loginRequest: Request | undefined
    server.use(
      http.get('/sanctum/csrf-cookie', () => {
        calls.push('csrf-cookie')
        document.cookie = 'XSRF-TOKEN=csrf%3Dtoken; path=/'
        return new HttpResponse(null, { status: 204 })
      }),
      http.post('/api/auth/login', ({ request }) => {
        calls.push('login')
        loginRequest = request.clone()
        return HttpResponse.json({ data: testUser })
      }),
    )

    await expect(
      repository.login({ email: 'test@example.test', password: 'correct-horse-battery' }),
    ).resolves.toEqual(testUser)

    expect(calls).toEqual(['csrf-cookie', 'login'])
    expect(loginRequest?.headers.get('X-XSRF-TOKEN')).toBe('csrf=token')
    expect(await loginRequest?.json()).toEqual({
      email: 'test@example.test',
      password: 'correct-horse-battery',
    })
  })

  it('rejects with the 422 ApiError for invalid credentials', async () => {
    const error = await repository
      .login({ email: 'test@example.test', password: 'wrong' })
      .catch((e: unknown) => e)

    expect(error).toBeInstanceOf(ApiError)
    expect(error).toMatchObject({ status: 422, body: invalidCredentialsResponse })
  })

  it('rejects with a 429 ApiError when rate limited', async () => {
    server.use(
      http.post('/api/auth/login', () =>
        HttpResponse.json({ message: 'Too Many Attempts.' }, { status: 429 }),
      ),
    )

    await expect(
      repository.login({ email: 'test@example.test', password: 'x' }),
    ).rejects.toMatchObject({ status: 429 })
  })

  it('rejects a success response that does not match the user contract', async () => {
    server.use(http.post('/api/auth/login', () => HttpResponse.json({ id: 1 })))

    await expect(
      repository.login({ email: 'test@example.test', password: 'x' }),
    ).rejects.toBeInstanceOf(InvalidResponseError)
  })
})

describe('AuthRepository.getCurrentUser', () => {
  it('returns the user from the data envelope', async () => {
    server.use(http.get('/api/user', () => HttpResponse.json({ data: testUser })))

    await expect(repository.getCurrentUser()).resolves.toEqual(testUser)
  })

  it('returns null when there is no session (401)', async () => {
    await expect(repository.getCurrentUser()).resolves.toBeNull()
  })

  it('rethrows other failures', async () => {
    server.use(
      http.get('/api/user', () => HttpResponse.json({ message: 'Server Error' }, { status: 500 })),
    )

    await expect(repository.getCurrentUser()).rejects.toMatchObject({ status: 500 })
  })
})

describe('AuthRepository.logout', () => {
  it('posts to the logout endpoint', async () => {
    let called = false
    server.use(
      http.post('/api/auth/logout', () => {
        called = true
        return new HttpResponse(null, { status: 204 })
      }),
    )

    await expect(repository.logout()).resolves.toBeUndefined()
    expect(called).toBe(true)
  })

  it('treats an already-expired session (401) as signed out', async () => {
    server.use(
      http.post('/api/auth/logout', () =>
        HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 }),
      ),
    )

    await expect(repository.logout()).resolves.toBeUndefined()
  })

  it('rethrows other failures', async () => {
    server.use(http.post('/api/auth/logout', () => HttpResponse.error()))

    await expect(repository.logout()).rejects.toMatchObject({ status: 0 })
  })
})
