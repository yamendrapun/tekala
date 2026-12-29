/** A file can't be sent as JSON */
export function asForm(values: Record<string, FormDataEntryValue>): FormData {
  const form = new FormData()
  for (const [name, value] of Object.entries(values)) form.append(name, value)
  return form
}
