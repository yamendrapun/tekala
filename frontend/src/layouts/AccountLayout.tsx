import { Outlet } from 'react-router'
import { DemoNote } from '../components/DemoNote'
import { useText } from '../text/locale'
import { SideMenu } from './SideMenu'

/** The customer's own pages */
export function AccountLayout() {
  const text = useText()

  const links = [
    { to: '/orders', label: text.myOrders },
    { to: '/addresses', label: text.addresses },
    { to: '/account', label: text.myAccount },
  ]

  return (
    <SideMenu label={text.myAccount} links={links}>
      <DemoNote>{text.demoAccount}</DemoNote>
      <Outlet />
    </SideMenu>
  )
}
