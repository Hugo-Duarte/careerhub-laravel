import { Button } from '../../../shared/components/Button'
import { useState, type SubmitEvent } from 'react'
import type { ValidationErrors } from '../../../shared/api/validationErrors'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'
import { toProfileRequest, type ProfileFormState } from '../mappers/profileFormMapper'
import { EmploymentSection } from './EmploymentSection'
import { TextAreaField, TextField } from '../../../shared/components/FormFields'
import { sectionClass } from './formClasses'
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

  const handleChange = (changes: Partial<ProfileFormState>) => {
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
            handleChange({ headline })
          }}
        />
        <TextField
          label="Current role"
          value={form.currentRole}
          errors={errorsFor('current_role')}
          onChange={(currentRole) => {
            handleChange({ currentRole })
          }}
        />
        <TextAreaField
          label="Summary"
          value={form.summary}
          rows={4}
          errors={errorsFor('summary')}
          onChange={(summary) => {
            handleChange({ summary })
          }}
        />
      </section>

      <SkillsSection
        skills={form.skills}
        errorsFor={errorsFor}
        onChange={(skills) => {
          handleChange({ skills })
        }}
      />

      <EmploymentSection
        employments={form.employments}
        errorsFor={errorsFor}
        onChange={(employments) => {
          handleChange({ employments })
        }}
      />

      <PreferencesSection preferences={form} errorsFor={errorsFor} onChange={handleChange} />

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
