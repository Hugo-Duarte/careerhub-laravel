import { describe, expect, it } from 'vitest'
import { isFollowUpDue, localToday } from './applicationLabels'

describe('applicationLabels', () => {
  it('formats the local date with leading zeros', () => {
    expect(localToday(new Date(2026, 0, 5, 23, 59))).toBe('2026-01-05')
  })

  it.each([
    ['interviewing', '2026-12-10', true],
    ['applied', '2026-12-09', true],
    ['applied', '2026-12-11', false],
    ['applied', null, false],
    ['rejected', '2026-12-01', false],
    ['accepted', '2026-12-01', false],
    ['withdrawn', '2026-12-01', false],
  ] as const)('a %s application following up on %s is due: %s', (status, followUpOn, due) => {
    expect(isFollowUpDue(status, followUpOn, '2026-12-10')).toBe(due)
  })
})
