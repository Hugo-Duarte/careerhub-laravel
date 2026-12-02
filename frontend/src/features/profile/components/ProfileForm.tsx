import { useState, type SubmitEvent } from 'react'
import type { ValidationErrors } from '../../../shared/api/validationErrors'
import {
  contractTypes,
  skillCategories,
  workingArrangements,
  workingHoursOptions,
  type ProfessionalProfileDto,
} from '../dtos/ProfessionalProfileDto'
import {
  emptyEmployment,
  emptySkill,
  toProfileRequest,
  type EmploymentFormState,
  type ProfileFormState,
  type SkillFormState,
} from '../mappers/profileForm'
import { CheckboxGroup, SelectField, TextAreaField, TextField } from './FormFields'
import {
  contractTypeLabels,
  skillCategoryLabels,
  workingArrangementLabels,
  workingHoursLabels,
} from './profileLabels'

interface ProfileFormProps {
  initial: ProfileFormState
  submitLabel: string
  isSubmitting: boolean
  errors: ValidationErrors
  onSubmit: (profile: ProfessionalProfileDto) => void
  onCancel: () => void
}

const sectionClass = 'grid gap-4 rounded border border-slate-200 p-4'
const secondaryButtonClass = 'rounded border border-slate-300 px-3 py-1 disabled:opacity-50'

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

  const updateSkill = (index: number, changes: Partial<SkillFormState>) => {
    update({
      skills: form.skills.map((skill, i) => (i === index ? { ...skill, ...changes } : skill)),
    })
  }

  const updateEmployment = (index: number, changes: Partial<EmploymentFormState>) => {
    update({
      employments: form.employments.map((employment, i) =>
        i === index ? { ...employment, ...changes } : employment,
      ),
    })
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

      <section className={sectionClass} aria-labelledby="profile-skills">
        <h2 id="profile-skills" className="text-lg font-semibold">
          Skills
        </h2>
        {errorsFor('skills') && !form.skills.length && (
          <p className="text-sm text-red-700">{errorsFor('skills')?.join(' ')}</p>
        )}
        {form.skills.map((skill, index) => {
          const number = index + 1
          return (
            <div key={index} className="grid gap-3 sm:grid-cols-[2fr_2fr_1fr_auto] sm:items-end">
              <TextField
                label={`Skill ${String(number)} name`}
                value={skill.name}
                required
                errors={errorsFor(`skills.${String(index)}.name`)}
                onChange={(name) => {
                  updateSkill(index, { name })
                }}
              />
              <SelectField
                label={`Skill ${String(number)} category`}
                value={skill.category}
                options={skillCategories}
                labels={skillCategoryLabels}
                errors={errorsFor(`skills.${String(index)}.category`)}
                onChange={(category) => {
                  updateSkill(index, { category })
                }}
              />
              <TextField
                label={`Skill ${String(number)} years of experience`}
                type="number"
                min={0}
                max={60}
                value={skill.yearsOfExperience}
                errors={errorsFor(`skills.${String(index)}.years_of_experience`)}
                onChange={(yearsOfExperience) => {
                  updateSkill(index, { yearsOfExperience })
                }}
              />
              <button
                type="button"
                className={secondaryButtonClass}
                onClick={() => {
                  update({ skills: form.skills.filter((_, i) => i !== index) })
                }}
              >
                Remove skill {number}
              </button>
            </div>
          )
        })}
        <button
          type="button"
          className={`${secondaryButtonClass} justify-self-start`}
          onClick={() => {
            update({ skills: [...form.skills, emptySkill()] })
          }}
        >
          Add skill
        </button>
      </section>

      <section className={sectionClass} aria-labelledby="profile-employment">
        <h2 id="profile-employment" className="text-lg font-semibold">
          Employment history
        </h2>
        {form.employments.map((employment, index) => {
          const number = index + 1
          const key = `employments.${String(index)}`
          return (
            <fieldset key={index} className="grid gap-3 rounded border border-slate-200 p-3">
              <legend className="px-1 font-medium">Employment {number}</legend>
              <div className="grid gap-3 sm:grid-cols-2">
                <TextField
                  label={`Employment ${String(number)} employer`}
                  value={employment.employer}
                  required
                  errors={errorsFor(`${key}.employer`)}
                  onChange={(employer) => {
                    updateEmployment(index, { employer })
                  }}
                />
                <TextField
                  label={`Employment ${String(number)} job title`}
                  value={employment.jobTitle}
                  required
                  errors={errorsFor(`${key}.job_title`)}
                  onChange={(jobTitle) => {
                    updateEmployment(index, { jobTitle })
                  }}
                />
                <TextField
                  label={`Employment ${String(number)} start month`}
                  type="month"
                  value={employment.startMonth}
                  required
                  errors={errorsFor(`${key}.start_month`)}
                  onChange={(startMonth) => {
                    updateEmployment(index, { startMonth })
                  }}
                />
                <TextField
                  label={`Employment ${String(number)} end month`}
                  type="month"
                  hint="Leave empty for your current role."
                  value={employment.endMonth}
                  errors={errorsFor(`${key}.end_month`)}
                  onChange={(endMonth) => {
                    updateEmployment(index, { endMonth })
                  }}
                />
              </div>
              <TextField
                label={`Employment ${String(number)} location`}
                value={employment.location}
                errors={errorsFor(`${key}.location`)}
                onChange={(location) => {
                  updateEmployment(index, { location })
                }}
              />
              <TextAreaField
                label={`Employment ${String(number)} responsibilities`}
                hint="One per line."
                value={employment.responsibilities}
                errors={errorsFor(`${key}.responsibilities`)}
                onChange={(responsibilities) => {
                  updateEmployment(index, { responsibilities })
                }}
              />
              <TextAreaField
                label={`Employment ${String(number)} achievements`}
                hint="One per line."
                value={employment.achievements}
                errors={errorsFor(`${key}.achievements`)}
                onChange={(achievements) => {
                  updateEmployment(index, { achievements })
                }}
              />
              <button
                type="button"
                className={`${secondaryButtonClass} justify-self-start`}
                onClick={() => {
                  update({ employments: form.employments.filter((_, i) => i !== index) })
                }}
              >
                Remove employment {number}
              </button>
            </fieldset>
          )
        })}
        <button
          type="button"
          className={`${secondaryButtonClass} justify-self-start`}
          onClick={() => {
            update({ employments: [...form.employments, emptyEmployment()] })
          }}
        >
          Add employment
        </button>
      </section>

      <section className={sectionClass} aria-labelledby="profile-preferences">
        <h2 id="profile-preferences" className="text-lg font-semibold">
          Job preferences
        </h2>
        <TextAreaField
          label="Target roles"
          hint="One per line."
          value={form.targetRoles}
          errors={errorsFor('preferences.target_roles')}
          onChange={(targetRoles) => {
            update({ targetRoles })
          }}
        />
        <TextAreaField
          label="Preferred locations"
          hint="One per line."
          value={form.preferredLocations}
          errors={errorsFor('preferences.preferred_locations')}
          onChange={(preferredLocations) => {
            update({ preferredLocations })
          }}
        />
        <CheckboxGroup
          legend="Contract types"
          options={contractTypes}
          labels={contractTypeLabels}
          selected={form.contractTypes}
          errors={errorsFor('preferences.contract_types')}
          onChange={(selected) => {
            update({ contractTypes: selected })
          }}
        />
        <CheckboxGroup
          legend="Working hours"
          options={workingHoursOptions}
          labels={workingHoursLabels}
          selected={form.workingHours}
          errors={errorsFor('preferences.working_hours')}
          onChange={(selected) => {
            update({ workingHours: selected })
          }}
        />
        <CheckboxGroup
          legend="Working arrangements"
          options={workingArrangements}
          labels={workingArrangementLabels}
          selected={form.workingArrangements}
          errors={errorsFor('preferences.working_arrangements')}
          onChange={(selected) => {
            update({ workingArrangements: selected })
          }}
        />
        <div className="grid gap-3 sm:grid-cols-2">
          <TextField
            label="Minimum annual salary (£)"
            type="number"
            min={0}
            value={form.salaryMinAnnual}
            errors={errorsFor('preferences.salary_min_annual')}
            onChange={(salaryMinAnnual) => {
              update({ salaryMinAnnual })
            }}
          />
          <TextField
            label="Maximum annual salary (£)"
            type="number"
            min={0}
            value={form.salaryMaxAnnual}
            errors={errorsFor('preferences.salary_max_annual')}
            onChange={(salaryMaxAnnual) => {
              update({ salaryMaxAnnual })
            }}
          />
        </div>
      </section>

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
