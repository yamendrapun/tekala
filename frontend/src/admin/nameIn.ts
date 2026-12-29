import type { Locale } from '../text/locale'

/** The admin part of the API sends both languages. Lists show only one. */
export const nameIn = (locale: Locale, thing: { name_en: string; name_ja: string }) =>
  locale === 'ja' ? thing.name_ja : thing.name_en
