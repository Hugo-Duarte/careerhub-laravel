import { useId, type ReactNode } from 'react'

const inputClass = 'w-full min-w-0 rounded border border-slate-300 px-3 py-2'

function FieldErrors({ id, messages }: { id: string; messages: string[] | undefined }) {
  if (!messages || messages.length === 0) {
    return null
  }
  return (
    <p id={id} className="text-sm text-red-700">
      {messages.join(' ')}
    </p>
  )
}

interface FieldProps {
  label: string
  errors?: string[]
  hint?: string
  children: (props: {
    id: string
    'aria-describedby'?: string
    'aria-invalid'?: boolean
  }) => ReactNode
}

function Field({ label, errors, hint, children }: FieldProps) {
  const id = useId()
  const errorId = `${id}-error`
  const hintId = `${id}-hint`
  const describedBy = [hint ? hintId : null, errors?.length ? errorId : null]
    .filter((value): value is string => value !== null)
    .join(' ')

  return (
    <div className="grid content-start gap-1">
      <label htmlFor={id} className="font-medium">
        {label}
      </label>
      {children({
        id,
        'aria-describedby': describedBy === '' ? undefined : describedBy,
        'aria-invalid': errors?.length ? true : undefined,
      })}
      {hint && (
        <p id={hintId} className="text-sm text-slate-500">
          {hint}
        </p>
      )}
      <FieldErrors id={errorId} messages={errors} />
    </div>
  )
}

interface TextFieldProps {
  label: string
  value: string
  onChange: (value: string) => void
  errors?: string[]
  hint?: string
  type?: 'text' | 'number' | 'month' | 'date' | 'url'
  required?: boolean
  min?: number
  max?: number
  step?: number
  maxLength?: number
}

export function TextField({
  label,
  value,
  onChange,
  errors,
  hint,
  type = 'text',
  ...attributes
}: TextFieldProps) {
  return (
    <Field label={label} errors={errors} hint={hint}>
      {(props) => (
        <input
          {...props}
          {...attributes}
          type={type}
          inputMode={type === 'number' ? 'decimal' : undefined}
          value={value}
          onChange={(event) => {
            onChange(event.target.value)
          }}
          className={inputClass}
        />
      )}
    </Field>
  )
}

interface TextAreaFieldProps {
  label: string
  value: string
  onChange: (value: string) => void
  errors?: string[]
  hint?: string
  rows?: number
}

export function TextAreaField({
  label,
  value,
  onChange,
  errors,
  hint,
  rows = 3,
}: TextAreaFieldProps) {
  return (
    <Field label={label} errors={errors} hint={hint}>
      {(props) => (
        <textarea
          {...props}
          rows={rows}
          value={value}
          onChange={(event) => {
            onChange(event.target.value)
          }}
          className={inputClass}
        />
      )}
    </Field>
  )
}

interface SelectFieldProps<T extends string> {
  label: string
  value: T
  options: readonly T[]
  labels: Record<T, string>
  onChange: (value: T) => void
  errors?: string[]
}

export function SelectField<T extends string>({
  label,
  value,
  options,
  labels,
  onChange,
  errors,
}: SelectFieldProps<T>) {
  return (
    <Field label={label} errors={errors}>
      {(props) => (
        <select
          {...props}
          value={value}
          onChange={(event) => {
            const selected = options.find((option) => option === event.target.value)
            if (selected !== undefined) {
              onChange(selected)
            }
          }}
          className={inputClass}
        >
          {options.map((option) => (
            <option key={option} value={option}>
              {labels[option]}
            </option>
          ))}
        </select>
      )}
    </Field>
  )
}

interface CheckboxGroupProps<T extends string> {
  legend: string
  options: readonly T[]
  labels: Record<T, string>
  selected: T[]
  onChange: (selected: T[]) => void
  errors?: string[]
  orientation?: 'horizontal' | 'vertical'
}

export function CheckboxGroup<T extends string>({
  legend,
  options,
  labels,
  selected,
  onChange,
  errors,
  orientation = 'horizontal',
}: CheckboxGroupProps<T>) {
  const errorId = useId()

  return (
    <fieldset className="grid gap-1" aria-describedby={errors?.length ? errorId : undefined}>
      <legend className="font-medium">{legend}</legend>
      <div className={orientation === 'horizontal' ? 'flex flex-wrap gap-4' : 'grid gap-1'}>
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
      </div>
      <FieldErrors id={errorId} messages={errors} />
    </fieldset>
  )
}
