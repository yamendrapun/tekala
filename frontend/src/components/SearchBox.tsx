import type { FormEvent } from 'react'
import { useText } from '../text/locale'

type Props = {
  label: string
  value: string | null
  onSearch: (words: string) => void
}

export function SearchBox({ label, value, onSearch }: Props) {
  const text = useText()

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    onSearch(String(new FormData(event.currentTarget).get('search')).trim())
  }

  return (
    // The key shows the right words after the back button
    <form key={value} onSubmit={submit} className="mb-4 flex max-w-md">
      <input
        type="search"
        name="search"
        aria-label={label}
        placeholder={label}
        defaultValue={value ?? ''}
        maxLength={100}
        className="w-full min-w-0 rounded-l-lg border border-stone-400 bg-white px-3 py-2.5 placeholder:text-stone-500"
      />
      <button type="submit" className="shrink-0 rounded-r-lg border border-l-0 border-stone-400 bg-stone-100 px-4 hover:bg-stone-200">
        {text.search}
      </button>
    </form>
  )
}
