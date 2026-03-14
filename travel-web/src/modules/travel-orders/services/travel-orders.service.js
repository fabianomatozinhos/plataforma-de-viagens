import apiClient from '../../../shared/http/api-client'

export async function listTravelOrders(filters = {}) {
  const params = {}

  if (filters.status) params.status = filters.status
  if (filters.destination) params.destination = filters.destination

  const { data } = await apiClient.get('/travel-orders', { params })
  return data
}

export async function createTravelOrder(payload) {
  return apiClient.post('/travel-orders', payload)
}

export async function updateTravelOrderStatus(orderId, status) {
  return apiClient.patch(`/travel-orders/${orderId}/status`, { status })
}
