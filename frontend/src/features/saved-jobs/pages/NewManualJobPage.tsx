import { useNavigate } from 'react-router'
import { validationErrors } from '../../../shared/api/validationErrors'
import { PageTitle } from '../../../shared/components/PageTitle'
import { ManualJobForm } from '../components/ManualJobForm'
import { ManualJobSaveError } from '../components/ManualJobSaveError'
import { useCreateManualJob } from '../hooks/useSavedJobs'
import { toManualJobFormState } from '../mappers/manualJobFormMapper'

export function NewManualJobPage() {
  const navigate = useNavigate()
  const createManualJob = useCreateManualJob()

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <PageTitle>Add a job</PageTitle>
      <h1 className="text-2xl font-semibold">Add a job</h1>
      <p className="text-slate-700">Save a job you found elsewhere. Only the title is required.</p>
      <ManualJobSaveError error={createManualJob.error} />
      <ManualJobForm
        initial={toManualJobFormState(null)}
        submitLabel="Save job"
        isSubmitting={createManualJob.isPending}
        errors={validationErrors(createManualJob.error)}
        onSubmit={(request) => {
          createManualJob.mutate(request, {
            onSuccess: (job) => {
              void navigate(`/saved-jobs/${String(job.id)}`)
            },
          })
        }}
        onCancel={() => {
          void navigate('/saved-jobs')
        }}
      />
    </main>
  )
}
