import LoginPage from './pages/LoginPage.vue'
import { ROUTE_NAMES } from '../../app/router/route-names'

export const authRoutes = [
  {
    path: '/login',
    name: ROUTE_NAMES.LOGIN,
    component: LoginPage,
    meta: { requiresAuth: false },
  },
]
