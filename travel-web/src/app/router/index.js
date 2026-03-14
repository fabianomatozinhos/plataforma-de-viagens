import { createRouter, createWebHistory } from 'vue-router'
import { authRoutes } from '../../modules/auth/auth.routes'
import { travelOrderRoutes } from '../../modules/travel-orders/travel-orders.routes'
import { authGuard } from './guards/auth.guard'

const router = createRouter({
  history: createWebHistory(),
  routes: [...authRoutes, ...travelOrderRoutes],
})

router.beforeEach(authGuard)

export default router
