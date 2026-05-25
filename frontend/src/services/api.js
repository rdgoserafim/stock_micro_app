import axios from 'axios'
import { authStore } from '../stores/auth'
import { authService } from './authService'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1',
  withCredentials: true,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
})

// Injeta o access token em cada requisição
api.interceptors.request.use((config) => {
  const token = authStore.accessToken
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Tenta refresh automático em caso de 401; redireciona para /login se falhar
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const original = error.config

    if (error.response?.status === 401 && !original._retry) {
      original._retry = true
      try {
        const { data } = await authService.refresh()
        authStore.setAuth(data.access_token, authStore.user)
        original.headers.Authorization = `Bearer ${data.access_token}`
        return api(original)
      } catch {
        authStore.clearAuth()
        window.location.href = '/login'
        return Promise.reject(error)
      }
    }

    const message =
      error.response?.data?.message ||
      'Ocorreu um erro inesperado. Tente novamente.'
    return Promise.reject({ message, errors: error.response?.data?.errors || {} })
  }
)

export default api
