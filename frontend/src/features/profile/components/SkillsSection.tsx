import { Button } from '../../../shared/components/Button'
import { skillCategories } from '../dtos/ProfessionalProfileDto'
import { emptySkill, nextRowId, type SkillFormState } from '../mappers/profileFormMapper'
import { SelectField, TextField } from '../../../shared/components/FormFields'
import { sectionClass, type FieldErrors } from './formClasses'
import { skillCategoryLabels } from './profileLabels'

interface SkillsSectionProps {
  skills: SkillFormState[]
  errorsFor: FieldErrors
  onChange: (skills: SkillFormState[]) => void
}

export function SkillsSection({ skills, errorsFor, onChange }: SkillsSectionProps) {
  const updateSkill = (index: number, changes: Partial<SkillFormState>) => {
    onChange(skills.map((skill, i) => (i === index ? { ...skill, ...changes } : skill)))
  }

  return (
    <section className={sectionClass} aria-labelledby="profile-skills">
      <h2 id="profile-skills" className="text-lg font-semibold">
        Skills
      </h2>
      {errorsFor('skills') && !skills.length && (
        <p className="text-sm text-red-700">{errorsFor('skills')?.join(' ')}</p>
      )}
      {skills.map((skill, index) => {
        const number = index + 1
        return (
          <div
            key={skill.rowId}
            className="grid gap-3 sm:grid-cols-[2fr_2fr_1fr_auto] sm:items-end"
          >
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
            <Button
              onClick={() => {
                onChange(skills.filter((_, i) => i !== index))
              }}
            >
              Remove skill {number}
            </Button>
          </div>
        )
      })}
      <Button
        className="justify-self-start"
        onClick={() => {
          onChange([...skills, emptySkill(nextRowId(skills))])
        }}
      >
        Add skill
      </Button>
    </section>
  )
}
