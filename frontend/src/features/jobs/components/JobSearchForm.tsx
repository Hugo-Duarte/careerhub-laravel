import { useId, useState, type SubmitEvent } from 'react'
import type { ValidationErrors } from '../../../shared/api/validationErrors'
import {
  contractTypeLabels,
  contractTypes,
  workingHoursLabels,
  workingHoursOptions,
} from '../../../shared/employment/employmentTerms'
import type { JobSearchRequestDto } from '../dtos/JobDto'
import { formToRequest, type JobSearchFormState } from '../mappers/jobSearchMapper'

const inputClass = 'w-full min-w-0 rounded border border-slate-300 px-3 py-2'

interface JobSearchFormProps {
  initial: JobSearchFormState
  errors: ValidationErrors
  isSearching: boolean
  retryInSeconds: number
  onSearch: (request: JobSearchRequestDto) => void
}

export function JobSearchForm({
  initial,
  errors,
  isSearching,
  retryInSeconds,
  onSearch,
}: JobSearchFormProps) {
  const [form, setForm] = useState(initial)
  const [missingCriteria, setMissingCriteria] = useState(false)
  const update = (changes: Partial<JobSearchFormState>) => {
    setForm((current) => ({ ...current, ...changes }))
  }

  const submit = (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault()
    const request = formToRequest(form)
    if (request.keywords === undefined && request.location === undefined) {
      setMissingCriteria(true)
      return
    }
    setMissingCriteria(false)
    onSearch(request)
  }

  return (
    <form
      onSubmit={submit}
      aria-label="Job search"
      className="grid gap-4 rounded border border-slate-200 p-4"
      noValidate
    >
      <div className="grid gap-4 sm:grid-cols-2">
        <InputField
          label="Keywords"
          value={form.keywords}
          onChange={(keywords) => {
            update({ keywords })
          }}
          errors={errors.keywords}
          maxLength={200}
        />
        <InputField
          label="Location"
          value={form.location}
          onChange={(location) => {
            update({ location })
          }}
          errors={errors.location}
          maxLength={100}
        />
        <InputField
          label="Distance (miles)"
          type="number"
          min={0}
          max={100}
          step={1}
          value={form.distanceMiles}
          onChange={(distanceMiles) => {
            update({ distanceMiles })
          }}
          errors={errors.distance_miles}
          hint="Used with a location."
        />
        <div className="grid grid-cols-2 gap-4">
          <InputField
            label="Minimum salary"
            type="number"
            min={0}
            step={0.01}
            value={form.salaryMin}
            onChange={(salaryMin) => {
              update({ salaryMin })
            }}
            errors={errors.salary_min}
          />
          <InputField
            label="Maximum salary"
            type="number"
            min={0}
            step={0.01}
            value={form.salaryMax}
            onChange={(salaryMax) => {
              update({ salaryMax })
            }}
            errors={errors.salary_max}
          />
        </div>
      </div>
      <div className="flex flex-wrap gap-8">
        <Checkboxes
          legend="Contract type"
          options={contractTypes}
          labels={contractTypeLabels}
          selected={form.contractTypes}
          onChange={(selected) => {
            update({ contractTypes: selected })
          }}
        />
        <Checkboxes
          legend="Working hours"
          options={workingHoursOptions}
          labels={workingHoursLabels}
          selected={form.workingHours}
          onChange={(selected) => {
            update({ workingHours: selected })
          }}
        />
      </div>
      {missingCriteria && (
        <p role="alert" className="text-sm text-red-700">
          Enter keywords or a location to search.
        </p>
      )}
      <button
        type="submit"
        disabled={isSearching || retryInSeconds > 0}
        className="justify-self-start rounded bg-slate-900 px-4 py-2 font-medium text-white disabled:opacity-50"
      >
        {retryInSeconds > 0 ? `Search again in ${String(retryInSeconds)} s` : 'Search jobs'}
      </button>
    </form>
  )
}

interface InputFieldProps {
  label: string
  value: string
  onChange: (value: string) => void
  errors: string[] | undefined
  hint?: string
  type?: 'text' | 'number'
  min?: number
  max?: number
  step?: number
  maxLength?: number
}

function InputField({
  label,
  value,
  onChange,
  errors,
  hint,
  type = 'text',
  ...limits
}: InputFieldProps) {
  const id = useId()
  const describedBy = [hint ? `${id}-hint` : null, errors?.length ? `${id}-error` : null]
    .filter((part): part is string => part !== null)
    .join(' ')

  return (
    <div className="grid content-start gap-1">
      <label htmlFor={id} className="font-medium">
        {label}
      </label>
      <input
        id={id}
        type={type}
        inputMode={type === 'number' ? 'decimal' : undefined}
        value={value}
        onChange={(event) => {
          onChange(event.target.value)
        }}
        aria-describedby={describedBy === '' ? undefined : describedBy}
        aria-invalid={errors?.length ? true : undefined}
        className={inputClass}
        {...limits}
      />
      {hint && (
        <p id={`${id}-hint`} className="text-sm text-slate-500">
          {hint}
        </p>
      )}
      {errors && errors.length > 0 && (
        <p id={`${id}-error`} className="text-sm text-red-700">
          {errors.join(' ')}
        </p>
      )}
    </div>
  )
}

interface CheckboxesProps<T extends string> {
  legend: string
  options: readonly T[]
  labels: Record<T, string>
  selected: T[]
  onChange: (selected: T[]) => void
}

function Checkboxes<T extends string>({
  legend,
  options,
  labels,
  selected,
  onChange,
}: CheckboxesProps<T>) {
  return (
    <fieldset className="grid gap-1">
      <legend className="font-medium">{legend}</legend>
      {options.map((option) => (
        <label key={option} className="flex items-center gap-2">
          <input
            type="checkbox"
            checked={selected.includes(option)}
            onChange={(event) => {
              onChange(
                event.target.checked
                  ? options.filter((value) => value === option || selected.includes(value))
                  : selected.filter((value) => value !== option),
              )
            }}
          />
          {labels[option]}
        </label>
      ))}
    </fieldset>
  )
}
