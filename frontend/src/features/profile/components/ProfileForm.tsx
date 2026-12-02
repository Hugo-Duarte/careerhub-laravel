import { useState, type SubmitEvent } from 'react'
import type { ValidationErrors } from '../../../shared/api/validationErrors'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'
import { toProfileRequest, type ProfileFormState } from '../mappers/profileFormMapper'
import { EmploymentSection } from './EmploymentSection'
import { TextAreaField, TextField } from './FormFields'
import { sectionClass, secondaryButtonClass } from './formClasses'
import { PreferencesSection } from './PreferencesSection'
import { SkillsSection } from './SkillsSection'

interface ProfileFormProps {
  initial: ProfileFormState
  submitLabel: string
  isSubmitting: boolean
  errors: ValidationErrors
  onSubmit: (profile: ProfessionalProfileDto) => void
  onCancel: () => void
}

export function ProfileForm({
  initial,
  submitLabel,
  isSubmitting,
  errors,
  onSubmit,
  onCancel,
}: ProfileFormProps) {
  const [form, setForm] = useState(initial)

  const update = (changes: Partial<ProfileFormState>) => {
    setForm((current) => ({ ...current, ...changes }))
  }

  const errorsFor = (field: string): string[] | undefined => {
    const messages = Object.entries(errors)
      .filter(([key]) => key === field || key.startsWith(`${field}.`))
      .flatMap(([, value]) => value)
    return messages.length > 0 ? messages : undefined
  }

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    onSubmit(toProfileRequest(form))
  }

  return (
    <form onSubmit={handleSubmit} className="grid gap-6" aria-label="Professional profile">
      <section className={sectionClass} aria-labelledby="profile-basics">
        <h2 id="profile-basics" className="text-lg font-semibold">
          Basics
        </h2>
        <TextField
          label="Professional headline"
          value={form.headline}
          required
          errors={errorsFor('headline')}
          onChange={(headline) => {
            update({ headline })
          }}
        />
        <TextField
          label="Current role"
          value={form.currentRole}
          errors={errorsFor('current_role')}
          onChange={(currentRole) => {
            update({ currentRole })
          }}
        />
        <TextAreaField
          label="Summary"
          value={form.summary}
          rows={4}
          errors={errorsFor('summary')}
          onChange={(summary) => {
            update({ summary })
          }}
        />
      </section>

      <SkillsSection
        skills={form.skills}
        errorsFor={errorsFor}
        onChange={(skills) => {
          update({ skills })
        }}
      />

      <EmploymentSection
        employments={form.employments}
        errorsFor={errorsFor}
        onChange={(employments) => {
          update({ employments })
        }}
      />

      <PreferencesSection preferences={form} errorsFor={errorsFor} onChange={update} />

      <div className="flex gap-3">
        <button
          type="submit"
          disabled={isSubmitting}
          className="rounded bg-slate-900 px-4 py-2 font-medium text-white disabled:opacity-50"
        >
          {isSubmitting ? 'Saving…' : submitLabel}
        </button>
        <button
          type="button"
          onClick={onCancel}
          disabled={isSubmitting}
          className={secondaryButtonClass}
        >
          Cancel
        </button>
      </div>
    </form>
  )
}
