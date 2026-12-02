import { queryOptions, useQuery } from '@tanstack/react-query'
import type { HealthRepositoryContract } from '../contracts/HealthRepositoryContract'
import { useHealthRepository } from './healthRepositoryContext'

export const healthQueryKey = ['health'] as const

function healthQuery(repository: HealthRepositoryContract) {
  return queryOptions({
    queryKey: healthQueryKey,
    queryFn: () => repository.getHealth(),
  })
}

export function useHealth() {
  const repository = useHealthRepository()
  return useQuery(healthQuery(repository))
}
