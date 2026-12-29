import type { ReactNode } from 'react'

/** Something to know before reading on */
export function Notice({ children }: { children: ReactNode }) {
  return <p className="mb-6 rounded-lg border border-orange-900 bg-orange-50 p-3">{children}</p>
}
