import { ROUTE_NAMES } from '../route-names'
import { getToken } from '../../../modules/auth/services/session-storage.service'

export function authGuard(to) {
  const token = getToken()

  if (to.meta.requiresAuth && !token) {
    return { name: ROUTE_NAMES.LOGIN }
  }

  if (to.name === ROUTE_NAMES.LOGIN && token) {
    return { name: ROUTE_NAMES.DASHBOARD }
  }

  return true
}
