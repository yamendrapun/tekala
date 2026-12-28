import { useSyncExternalStore } from 'react'
import { en } from './en'
import { ja } from './ja'

export type Locale = 'en' | 'ja'

const SAVED = 'tekala.locale'
const texts = { en, ja }
const listeners = new Set<() => void>()
let locale = firstLocale()
document.documentElement.lang = locale

/** The choice of the last visit, or the language of the browser. */
function firstLocale(): Locale {
  const wanted = localStorage.getItem(SAVED) ?? navigator.language
  return wanted.startsWith('ja') ? 'ja' : 'en'
}

// Outside of React, because every request to the API needs it too
export function getLocale(): Locale {
  return locale
}

export function setLocale(next: Locale) {
  locale = next
  localStorage.setItem(SAVED, next)
  // Tells screen readers how to pronounce the page, and browsers which characters to use
  document.documentElement.lang = next
  listeners.forEach((listener) => listener())
}

function subscribe(listener: () => void) {
  listeners.add(listener)
  return () => listeners.delete(listener)
}

export function useLocale(): Locale {
  return useSyncExternalStore(subscribe, getLocale)
}

/** All texts of the website in the chosen language. */
export function useText() {
  return texts[useLocale()]
}
