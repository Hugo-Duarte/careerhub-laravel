import { useState } from 'react'
import { useNavigate } from 'react-router'
import { ApiError } from '../../../shared/api/client'
import { validationErrors } from '../../../shared/api/validationErrors'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { PageTitle } from '../../../shared/components/PageTitle'
import { ProfileForm } from '../components/ProfileForm'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'
import { useCreateProfile, useProfile, useUpdateProfile } from '../hooks/useProfile'
import { toFormState } from '../mappers/profileFormMapper'

const reloadedMessage =
  'Your profile was changed elsewhere and has been reloaded. Please review it and save again.'

function isStaleProfileError(error: unknown): boolean {
  return error instanceof ApiError && (error.status === 409 || error.status === 404)
}

function saveErrorMessage(error: unknown): string | null {
  if (error === null || isStaleProfileError(error)) {
    return null
  }
  if (error instanceof ApiError) {
    if (error.status === 422) {
      return 'Please correct the highlighted fields.'
    }
    if (error.isNetworkError) {
      return 'The CareerHub API could not be reached. Please try again.'
    }
  }
  return 'Your profile could not be saved. Please try again.'
}

export function EditProfilePage() {
  const navigate = useNavigate()
  const profile = useProfile()
  const createProfile = useCreateProfile()
  const updateProfile = useUpdateProfile()
  const [wasReloaded, setWasReloaded] = useState(false)

  if (profile.isPending) {
    return (
      <main className="mx-auto max-w-3xl p-6">
        <PageTitle>Edit profile</PageTitle>
        <LoadingStatus>Loading your profile…</LoadingStatus>
      </main>
    )
  }

  if (profile.isError) {
    return (
      <main className="mx-auto max-w-3xl p-6">
        <PageTitle>Edit profile</PageTitle>
        <ErrorAlert onRetry={() => void profile.refetch()} isRetrying={profile.isFetching}>
          Your profile could not be loaded.
        </ErrorAlert>
      </main>
    )
  }

  const existing = profile.data
  const save = existing === null ? createProfile : updateProfile
  const message = saveErrorMessage(save.error) ?? (wasReloaded ? reloadedMessage : null)

  function handleSubmit(request: ProfessionalProfileDto) {
    setWasReloaded(false)
    save.mutate(request, {
      onSuccess: () => {
        void navigate('/profile')
      },
      onError: (error) => {
        if (isStaleProfileError(error)) {
          setWasReloaded(true)
          void profile.refetch()
        }
      },
    })
  }

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <PageTitle>{existing === null ? 'Create profile' : 'Edit profile'}</PageTitle>
      <h1 className="text-2xl font-semibold">
        {existing === null ? 'Create your profile' : 'Edit your profile'}
      </h1>
      {message && (
        <p role="alert" className="rounded border border-red-300 bg-red-50 p-3 text-red-800">
          {message}
        </p>
      )}
      <ProfileForm
        key={existing === null ? 'create' : 'update'}
        initial={toFormState(existing)}
        submitLabel={existing === null ? 'Create profile' : 'Save changes'}
        isSubmitting={save.isPending}
        errors={validationErrors(save.error)}
        onSubmit={handleSubmit}
        onCancel={() => {
          void navigate('/profile')
        }}
      />
    </main>
  )
}
