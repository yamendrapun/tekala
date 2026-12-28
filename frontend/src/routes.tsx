import type { RouteObject } from 'react-router'
import { RequireLogin } from './auth/RequireLogin'
import { ShopLayout } from './layouts/ShopLayout'
import { AccountPage } from './pages/AccountPage'
import { HomePage } from './pages/HomePage'
import { LoginPage } from './pages/LoginPage'
import { NotFoundPage } from './pages/NotFoundPage'
import { RegisterPage } from './pages/RegisterPage'

export const routes: RouteObject[] = [
  {
    element: <ShopLayout />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'login', element: <LoginPage /> },
      { path: 'register', element: <RegisterPage /> },
      { element: <RequireLogin />, children: [{ path: 'account', element: <AccountPage /> }] },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]
