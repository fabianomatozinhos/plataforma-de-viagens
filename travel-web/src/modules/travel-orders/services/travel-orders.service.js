import apiClient from '../../../shared/http/api-client'

export async function listTravelOrders(filters = {}) {
  const params = {}

  if (filters.status) params.status = filters.status
  if (filters.destination) params.destination = filters.destination
  if (filters.created_from) params.created_from = filters.created_from
  if (filters.created_to) params.created_to = filters.created_to
  if (filters.travel_from) params.travel_from = filters.travel_from
  if (filters.travel_to) params.travel_to = filters.travel_to

  const { data } = await apiClient.get('/travel-orders', { params })
  return data
}

export async function createTravelOrder(payload) {
  return apiClient.post('/travel-orders', payload)
}

export async function updateTravelOrderStatus(orderId, status) {
  return apiClient.patch(`/travel-orders/${orderId}/status`, { status })
}
