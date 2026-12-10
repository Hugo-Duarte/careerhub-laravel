import { useState, type SubmitEvent } from 'react'
import type { ValidationErrors } from '../../../shared/api/validationErrors'
import { Button } from '../../../shared/components/Button'
import { SelectField, TextAreaField, TextField } from '../../../shared/components/FormFields'
import { applicationStatuses, type JobApplicationRequestDto } from '../dtos/JobApplicationDto'
import { toApplicationRequest, type ApplicationFormState } from '../mappers/applicationFormMapper'
import { applicationStatusLabels } from './applicationLabels'

const MAXIMUM_NOTES_LENGTH = 5000

interface ApplicationFormProps {
  initial: ApplicationFormState
  submitLabel: string
  isSubmitting: boolean
  errors: ValidationErrors
  onSubmit: (request: JobApplicationRequestDto) => void
  onCancel: () => void
}

export function ApplicationForm({
  initial,
  submitLabel,
  isSubmitting,
  errors,
  onSubmit,
  onCancel,
}: ApplicationFormProps) {
  const [form, setForm] = useState(initial)

  const update = (changes: Partial<ApplicationFormState>) => {
    setForm((current) => ({ ...current, ...changes }))
  }

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    onSubmit(toApplicationRequest(form))
  }

  return (
    <form
      onSubmit={handleSubmit}
      className="grid gap-4 rounded border border-slate-200 p-4"
      aria-label="Application details"
    >
      <SelectField
        label="Status"
        value={form.status}
        options={applicationStatuses}
        labels={applicationStatusLabels}
        errors={errors.status}
        onChange={(status) => {
          update({ status })
        }}
      />
      <div className="grid gap-4 sm:grid-cols-2">
        <TextField
          label="Date applied"
          type="date"
          value={form.appliedOn}
          hint="Required unless you are still preparing the application."
          errors={errors.applied_on}
          onChange={(appliedOn) => {
            update({ appliedOn })
          }}
        />
        <TextField
          label="Follow-up date"
          type="date"
          value={form.followUpOn}
          hint="Optional: when to check in with the employer."
          errors={errors.follow_up_on}
          onChange={(followUpOn) => {
            update({ followUpOn })
          }}
        />
      </div>
      <TextAreaField
        label="Notes"
        rows={4}
        value={form.notes}
        hint={`Up to ${MAXIMUM_NOTES_LENGTH.toLocaleString('en-GB')} characters.`}
        errors={errors.notes}
        onChange={(notes) => {
          update({ notes })
        }}
      />
      <div className="flex gap-3">
        <Button type="submit" disabled={isSubmitting} variant="primary">
          {isSubmitting ? 'Saving…' : submitLabel}
        </Button>
        <Button onClick={onCancel} disabled={isSubmitting}>
          Cancel
        </Button>
      </div>
    </form>
  )
}
