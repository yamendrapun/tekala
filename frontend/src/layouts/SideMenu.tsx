import type { ReactNode } from 'react'
import { NavLink } from 'react-router'

type Props = {
  label: string
  links: { to: string; label: string; isExact?: boolean }[]
  children: ReactNode
}

/** A page with its own menu: on the left of a wide screen, above the page on a phone */
export function SideMenu({ label, links, children }: Props) {
  return (
    <div className="gap-12 lg:grid lg:grid-cols-[12rem_1fr]">
      <nav aria-label={label} className="mb-8 border-b border-stone-200 lg:mb-0 lg:border-0">
        <ul className="flex flex-wrap gap-x-5 lg:block">
          {links.map((link) => (
            <li key={link.to}>
              <NavLink
                to={link.to}
                end={link.isExact}
                className="block py-3 hover:underline aria-[current=page]:font-semibold aria-[current=page]:text-orange-900"
              >
                {link.label}
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>

      <div className="min-w-0">{children}</div>
    </div>
  )
}
