import { useQuery } from '@tanstack/react-query'
import { useHealthRepository } from './healthRepositoryContext'

export function useHealth() {
  const repository = useHealthRepository()
  return useQuery({ queryKey: ['health'], queryFn: () => repository.getHealth() })
}
