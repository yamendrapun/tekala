import { TextField } from '../components/TextField'
import { useText } from '../text/locale'

/** The part of the address that names a craft or a category */
export function WebAddressField({ value, errors }: { value?: string; errors?: string[] }) {
  const text = useText()

  return (
    <TextField
      label={text.webAddress}
      name="slug"
      autoCapitalize="none"
      spellCheck={false}
      defaultValue={value}
      hint={text.webAddressHint}
      // An error takes the place of the hint, which is needed most right then
      errors={errors && [...errors, text.webAddressHint]}
    />
  )
}
