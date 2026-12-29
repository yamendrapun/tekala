import { Outlet } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { DemoNote } from '../components/DemoNote'
import { NotFoundPage } from '../pages/NotFoundPage'
import { useText } from '../text/locale'
import { SideMenu } from './SideMenu'

export function AdminLayout() {
  const text = useText()
  const { user } = useAuth()

  // Only so that a customer doesn't see empty pages. The API checks every request itself.
  if (!user?.is_admin) return <NotFoundPage />

  const links = [
    { to: '/admin', label: text.overview, isExact: true },
    { to: '/admin/orders', label: text.orders },
    { to: '/admin/crafts', label: text.crafts },
    { to: '/admin/categories', label: text.categories },
    { to: '/admin/ideas', label: text.ideas },
    { to: '/admin/reviews', label: text.reviews },
  ]

  return (
    <SideMenu label={text.admin} links={links}>
      <DemoNote>{text.demoAdmin}</DemoNote>
      <Outlet />
    </SideMenu>
  )
}
