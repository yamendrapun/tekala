import { cleanup } from '@testing-library/react'
import { afterEach, vi } from 'vitest'
import { setLocale } from './text/locale'

// The test browser has no window to scroll
window.scrollTo = () => {}

afterEach(() => {
  cleanup()
  vi.unstubAllGlobals()
  setLocale('en')
  localStorage.clear()
})
