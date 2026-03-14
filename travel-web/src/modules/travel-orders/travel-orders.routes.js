import DashboardPage from './pages/DashboardPage.vue'
import { ROUTE_NAMES } from '../../app/router/route-names'

export const travelOrderRoutes = [
  {
    path: '/',
    name: ROUTE_NAMES.DASHBOARD,
    component: DashboardPage,
    meta: { requiresAuth: true },
  },
]
