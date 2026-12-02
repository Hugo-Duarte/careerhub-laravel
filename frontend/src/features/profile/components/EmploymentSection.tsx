import { Button } from '../../../shared/components/Button'
import { emptyEmployment, nextRowId, type EmploymentFormState } from '../mappers/profileFormMapper'
import { TextAreaField, TextField } from '../../../shared/components/FormFields'
import { sectionClass, type FieldErrors } from './formClasses'

interface EmploymentSectionProps {
  employments: EmploymentFormState[]
  errorsFor: FieldErrors
  onChange: (employments: EmploymentFormState[]) => void
}

export function EmploymentSection({ employments, errorsFor, onChange }: EmploymentSectionProps) {
  const updateEmployment = (index: number, changes: Partial<EmploymentFormState>) => {
    onChange(
      employments.map((employment, i) =>
        i === index ? { ...employment, ...changes } : employment,
      ),
    )
  }

  return (
    <section className={sectionClass} aria-labelledby="profile-employment">
      <h2 id="profile-employment" className="text-lg font-semibold">
        Employment history
      </h2>
      {employments.map((employment, index) => {
        const number = index + 1
        const key = `employments.${String(index)}`
        return (
          <fieldset
            key={employment.rowId}
            className="grid gap-3 rounded border border-slate-200 p-3"
          >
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
            <Button
              className="justify-self-start"
              onClick={() => {
                onChange(employments.filter((_, i) => i !== index))
              }}
            >
              Remove employment {number}
            </Button>
          </fieldset>
        )
      })}
      <Button
        className="justify-self-start"
        onClick={() => {
          onChange([...employments, emptyEmployment(nextRowId(employments))])
        }}
      >
        Add employment
      </Button>
    </section>
  )
}
