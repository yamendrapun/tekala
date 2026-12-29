/** Adds the values to the address and leaves out the empty ones. The first page needs no number. */
export function withQuery(path: string, values: Record<string, string | number | null | undefined>): string {
  const query = new URLSearchParams()

  for (const [name, value] of Object.entries(values)) {
    if (value && !(name === 'page' && Number(value) === 1)) query.set(name, String(value))
  }

  return query.size ? `${path}?${query}` : path
}
