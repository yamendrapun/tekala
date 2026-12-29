import { SelectField } from '../components/SelectField'
import { TextAreaField } from '../components/TextAreaField'
import { TextField } from '../components/TextField'
import { useText } from '../text/locale'
import type { CraftTexts } from './types'

type Props = {
  texts?: CraftTexts
  errors: Partial<Record<string, string[]>>
}

/** The fields that a craft and an idea have in common */
export function CraftTextFields({ texts, errors }: Props) {
  const text = useText()

  return (
    <>
      <div className="grid gap-5 sm:grid-cols-2">
        <TextField label={text.nameEn} name="name_en" lang="en" defaultValue={texts?.name_en} errors={errors.name_en} />
        <TextField label={text.nameJa} name="name_ja" lang="ja" defaultValue={texts?.name_ja} errors={errors.name_ja} />
      </div>
      <TextAreaField
        label={text.descriptionEn}
        name="description_en"
        lang="en"
        rows={5}
        defaultValue={texts?.description_en}
        errors={errors.description_en}
      />
      <TextAreaField
        label={text.descriptionJa}
        name="description_ja"
        lang="ja"
        rows={5}
        defaultValue={texts?.description_ja}
        errors={errors.description_ja}
      />
      <SelectField label={text.country} name="origin" defaultValue={texts?.origin ?? ''} errors={errors.origin}>
        <option value="">{text.choose}</option>
        <option value="nepal">{text.nepal}</option>
        <option value="japan">{text.japan}</option>
      </SelectField>
    </>
  )
}
