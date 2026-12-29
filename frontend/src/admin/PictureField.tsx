import { TextField } from '../components/TextField'
import { useText } from '../text/locale'

export function PictureField({ errors }: { errors?: string[] }) {
  const text = useText()

  return (
    <TextField
      label={text.pictureFile}
      name="image"
      type="file"
      accept="image/jpeg,image/png,image/webp"
      hint={text.pictureHint}
      errors={errors}
    />
  )
}
