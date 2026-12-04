export type Guard<T> = (value: unknown) => value is T

export function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

export function isString(value: unknown): value is string {
  return typeof value === 'string'
}

export function isInteger(value: unknown): value is number {
  return Number.isInteger(value)
}

export function isFiniteNumber(value: unknown): value is number {
  return typeof value === 'number' && Number.isFinite(value)
}

export function nullable<T>(guard: Guard<T>): Guard<T | null> {
  return (value: unknown): value is T | null => value === null || guard(value)
}

export function listOf<T>(guard: Guard<T>): Guard<T[]> {
  return (value: unknown): value is T[] => Array.isArray(value) && value.every(guard)
}

export function oneOf<T extends string>(allowed: readonly T[]): Guard<T> {
  return (value: unknown): value is T => allowed.some((option) => option === value)
}

const calendarDatePattern = /^\d{4}-\d{2}-\d{2}$/

/** A `YYYY-MM-DD` date string. */
export function isCalendarDate(value: unknown): value is string {
  return isString(value) && calendarDatePattern.test(value)
}
