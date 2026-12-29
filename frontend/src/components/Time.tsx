import { useLocale } from '../text/locale'

export function Time({ value, withHour = false }: { value: string; withHour?: boolean }) {
  const locale = useLocale()
  const text = new Date(value).toLocaleString(locale, { dateStyle: 'medium', ...(withHour && { timeStyle: 'short' }) })

  return <time dateTime={value}>{text}</time>
}
