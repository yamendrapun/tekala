import { Link } from 'react-router'

type Tab = { to: string; label: string; isCurrent: boolean }

/** Links that show another part of the same list */
export function Tabs({ label, tabs }: { label: string; tabs: Tab[] }) {
  return (
    <nav aria-label={label} className="border-b border-stone-200">
      <ul className="flex flex-wrap gap-x-6">
        {tabs.map((tab) => (
          <li key={tab.to}>
            <Link
              to={tab.to}
              aria-current={tab.isCurrent ? 'page' : undefined}
              className="block py-3 hover:underline aria-[current=page]:font-semibold aria-[current=page]:text-orange-900"
            >
              {tab.label}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  )
}
