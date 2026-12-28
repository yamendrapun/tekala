import { NavLink, Outlet } from 'react-router'
import { useText } from '../text/locale'

/** The menu of the customer's own pages */
export function AccountLayout() {
  const text = useText()

  const links = [
    { to: '/orders', label: text.myOrders },
    { to: '/addresses', label: text.addresses },
    { to: '/account', label: text.myAccount },
  ]

  return (
    <div className="gap-12 lg:grid lg:grid-cols-[12rem_1fr]">
      <nav aria-label={text.myAccount} className="mb-8 border-b border-stone-200 lg:mb-0 lg:border-0">
        <ul className="flex flex-wrap gap-x-5 lg:block">
          {links.map((link) => (
            <li key={link.to}>
              <NavLink
                to={link.to}
                className="block py-3 hover:underline aria-[current=page]:font-semibold aria-[current=page]:text-orange-900"
              >
                {link.label}
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>

      <div className="min-w-0">
        <Outlet />
      </div>
    </div>
  )
}
