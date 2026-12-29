import type { RouteObject } from 'react-router'
import { RequireLogin } from './auth/RequireLogin'
import { AccountLayout } from './layouts/AccountLayout'
import { AdminLayout } from './layouts/AdminLayout'
import { ShopLayout } from './layouts/ShopLayout'
import { AccountPage } from './pages/AccountPage'
import { AddressesPage } from './pages/AddressesPage'
import { CartPage } from './pages/CartPage'
import { CheckoutPage } from './pages/CheckoutPage'
import { ForgotPasswordPage } from './pages/ForgotPasswordPage'
import { GoodbyePage } from './pages/GoodbyePage'
import { HomePage } from './pages/HomePage'
import { LoginPage } from './pages/LoginPage'
import { NotFoundPage } from './pages/NotFoundPage'
import { OrderPage } from './pages/OrderPage'
import { OrdersPage } from './pages/OrdersPage'
import { PhotoCreditsPage } from './pages/PhotoCreditsPage'
import { ProductPage } from './pages/ProductPage'
import { RegisterPage } from './pages/RegisterPage'
import { ResetPasswordPage } from './pages/ResetPasswordPage'
import { ShopPage } from './pages/ShopPage'
import { VotePage } from './pages/VotePage'
import { AdminOrderPage } from './pages/admin/AdminOrderPage'
import { AdminOrdersPage } from './pages/admin/AdminOrdersPage'
import { AdminReviewsPage } from './pages/admin/AdminReviewsPage'
import { OverviewPage } from './pages/admin/OverviewPage'

export const routes: RouteObject[] = [
  {
    element: <ShopLayout />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'products', element: <ShopPage /> },
      { path: 'products/:slug', element: <ProductPage /> },
      { path: 'vote', element: <VotePage /> },
      { path: 'cart', element: <CartPage /> },
      { path: 'photo-credits', element: <PhotoCreditsPage /> },
      { path: 'login', element: <LoginPage /> },
      { path: 'register', element: <RegisterPage /> },
      { path: 'forgot-password', element: <ForgotPasswordPage /> },
      { path: 'reset-password', element: <ResetPasswordPage /> },
      { path: 'goodbye', element: <GoodbyePage /> },
      {
        element: <RequireLogin />,
        children: [
          {
            element: <AccountLayout />,
            children: [
              { path: 'orders', element: <OrdersPage /> },
              { path: 'addresses', element: <AddressesPage /> },
              { path: 'account', element: <AccountPage /> },
            ],
          },
          { path: 'checkout', element: <CheckoutPage /> },
          { path: 'orders/:number', element: <OrderPage /> },
          {
            path: 'admin',
            element: <AdminLayout />,
            children: [
              { index: true, element: <OverviewPage /> },
              { path: 'orders', element: <AdminOrdersPage /> },
              { path: 'orders/:number', element: <AdminOrderPage /> },
              { path: 'reviews', element: <AdminReviewsPage /> },
              { path: '*', element: <NotFoundPage /> },
            ],
          },
        ],
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]
