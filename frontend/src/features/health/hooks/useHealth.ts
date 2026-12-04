import { queryOptions, useQuery } from '@tanstack/react-query'
import { getHealth } from '../api/healthApi'

export const healthQueryKey = ['health'] as const

const healthQuery = queryOptions({ queryKey: healthQueryKey, queryFn: getHealth })

export function useHealth() {
  return useQuery(healthQuery)
}
