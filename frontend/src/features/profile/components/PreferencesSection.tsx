import {
  contractTypeLabels,
  contractTypes,
  workingHoursLabels,
  workingHoursOptions,
} from '../../../shared/employment/employmentTerms'
import { workingArrangements } from '../dtos/ProfessionalProfileDto'
import type { ProfileFormState } from '../mappers/profileFormMapper'
import { CheckboxGroup, TextAreaField, TextField } from '../../../shared/components/FormFields'
import { sectionClass, type FieldErrors } from './formClasses'
import { workingArrangementLabels } from './profileLabels'

type PreferencesFormState = Pick<
  ProfileFormState,
  | 'targetRoles'
  | 'preferredLocations'
  | 'contractTypes'
  | 'workingHours'
  | 'workingArrangements'
  | 'salaryMinAnnual'
  | 'salaryMaxAnnual'
>

interface PreferencesSectionProps {
  preferences: PreferencesFormState
  errorsFor: FieldErrors
  onChange: (changes: Partial<PreferencesFormState>) => void
}

export function PreferencesSection({ preferences, errorsFor, onChange }: PreferencesSectionProps) {
  return (
    <section className={sectionClass} aria-labelledby="profile-preferences">
      <h2 id="profile-preferences" className="text-lg font-semibold">
        Job preferences
      </h2>
      <TextAreaField
        label="Target roles"
        hint="One per line."
        value={preferences.targetRoles}
        errors={errorsFor('preferences.target_roles')}
        onChange={(targetRoles) => {
          onChange({ targetRoles })
        }}
      />
      <TextAreaField
        label="Preferred locations"
        hint="One per line."
        value={preferences.preferredLocations}
        errors={errorsFor('preferences.preferred_locations')}
        onChange={(preferredLocations) => {
          onChange({ preferredLocations })
        }}
      />
      <CheckboxGroup
        legend="Contract types"
        options={contractTypes}
        labels={contractTypeLabels}
        selected={preferences.contractTypes}
        errors={errorsFor('preferences.contract_types')}
        onChange={(selected) => {
          onChange({ contractTypes: selected })
        }}
      />
      <CheckboxGroup
        legend="Working hours"
        options={workingHoursOptions}
        labels={workingHoursLabels}
        selected={preferences.workingHours}
        errors={errorsFor('preferences.working_hours')}
        onChange={(selected) => {
          onChange({ workingHours: selected })
        }}
      />
      <CheckboxGroup
        legend="Working arrangements"
        options={workingArrangements}
        labels={workingArrangementLabels}
        selected={preferences.workingArrangements}
        errors={errorsFor('preferences.working_arrangements')}
        onChange={(selected) => {
          onChange({ workingArrangements: selected })
        }}
      />
      <div className="grid gap-3 sm:grid-cols-2">
        <TextField
          label="Minimum annual salary (£)"
          type="number"
          min={0}
          value={preferences.salaryMinAnnual}
          errors={errorsFor('preferences.salary_min_annual')}
          onChange={(salaryMinAnnual) => {
            onChange({ salaryMinAnnual })
          }}
        />
        <TextField
          label="Maximum annual salary (£)"
          type="number"
          min={0}
          value={preferences.salaryMaxAnnual}
          errors={errorsFor('preferences.salary_max_annual')}
          onChange={(salaryMaxAnnual) => {
            onChange({ salaryMaxAnnual })
          }}
        />
      </div>
    </section>
  )
}
