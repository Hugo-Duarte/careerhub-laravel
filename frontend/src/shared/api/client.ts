/**
 * Thin fetch wrapper for the Laravel REST API.
 * Requests are same-origin (Vite proxy in development) and carry Sanctum's
 * session cookie; state-changing requests echo the XSRF-TOKEN cookie.
 */

export class ApiError extends Error {
  readonly status: number
  readonly body: unknown
  /** Seconds from a numeric Retry-After header; null when absent or in another format. */
  readonly retryAfterSeconds: number | null

  constructor(
    status: number,
    message: string,
    body: unknown = null,
    retryAfterSeconds: number | null = null,
  ) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.body = body
    this.retryAfterSeconds = retryAfterSeconds
  }

  get isNetworkError(): boolean {
    return this.status === 0
  }
}

/** The API responded successfully, but not in the documented response format. */
export class InvalidResponseError extends Error {
  readonly body: unknown

  constructor(message: string, body: unknown) {
    super(message)
    this.name = 'InvalidResponseError'
    this.body = body
  }
}

/** Longer Retry-After waits are left to the user rather than retried automatically. */
export const MAXIMUM_RETRY_AFTER_SECONDS = 30

const XSRF_COOKIE = 'XSRF-TOKEN'

export function readXsrfToken(cookieString: string = document.cookie): string | null {
  for (const part of cookieString.split(';')) {
    const [name, ...rest] = part.trim().split('=')
    if (name === XSRF_COOKIE) {
      return decodeURIComponent(rest.join('='))
    }
  }
  return null
}

function parseRetryAfter(response: Response): number | null {
  const value = response.headers.get('Retry-After')?.trim() ?? ''
  return /^\d{1,6}$/.test(value) ? Number(value) : null
}

async function parseBody(response: Response): Promise<unknown> {
  const contentType = response.headers.get('Content-Type') ?? ''
  if (!contentType.includes('application/json')) {
    return null
  }
  try {
    return await response.json()
  } catch {
    return null
  }
}

export async function apiRequest(path: string, init: RequestInit = {}): Promise<unknown> {
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')
  headers.set('X-Requested-With', 'XMLHttpRequest')
  if (init.body !== undefined && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json')
  }
  const xsrfToken = readXsrfToken()
  if (xsrfToken !== null) {
    headers.set('X-XSRF-TOKEN', xsrfToken)
  }

  let response: Response
  try {
    response = await fetch(path, { ...init, headers, credentials: 'include' })
  } catch {
    throw new ApiError(0, 'The API could not be reached.')
  }

  const body = await parseBody(response)
  if (!response.ok) {
    throw new ApiError(
      response.status,
      `API request failed with status ${String(response.status)}.`,
      body,
      parseRetryAfter(response),
    )
  }
  return body
}
