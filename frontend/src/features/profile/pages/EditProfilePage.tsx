import { useState } from 'react'
import { useNavigate } from 'react-router'
import { ApiError } from '../../../shared/api/client'
import { validationErrors } from '../../../shared/api/validationErrors'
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
  const [reloaded, setReloaded] = useState(false)

  if (profile.isPending) {
    return (
      <main className="mx-auto max-w-3xl p-6">
        <PageTitle>Edit profile</PageTitle>
        <p role="status" className="text-slate-500">
          Loading your profile…
        </p>
      </main>
    )
  }

  if (profile.isError) {
    return (
      <main className="mx-auto max-w-3xl p-6">
        <PageTitle>Edit profile</PageTitle>
        <div role="alert" className="rounded border border-red-300 bg-red-50 p-4 text-red-800">
          <p>Your profile could not be loaded.</p>
          <button
            type="button"
            onClick={() => void profile.refetch()}
            disabled={profile.isFetching}
            className="mt-2 rounded bg-red-700 px-3 py-1 text-white disabled:opacity-50"
          >
            Retry
          </button>
        </div>
      </main>
    )
  }

  const existing = profile.data
  const save = existing === null ? createProfile : updateProfile
  const message = saveErrorMessage(save.error) ?? (reloaded ? reloadedMessage : null)

  function handleSubmit(request: ProfessionalProfileDto) {
    setReloaded(false)
    save.mutate(request, {
      onSuccess: () => {
        void navigate('/profile')
      },
      onError: (error) => {
        if (isStaleProfileError(error)) {
          setReloaded(true)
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
