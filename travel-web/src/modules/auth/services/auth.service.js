import apiClient from '../../../shared/http/api-client'

export async function login(payload) {
  const { data } = await apiClient.post('/auth/login', payload)
  return data
}

export async function logout() {
  return apiClient.post('/auth/logout')
}

export async function fetchAuthenticatedUser() {
  const { data } = await apiClient.get('/auth/me')
  return data
}
