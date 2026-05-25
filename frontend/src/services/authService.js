import axios from 'axios'

// Instância separada para as rotas de auth — sem interceptors de bearer/retry
// para evitar loops e dependências circulares com api.js
const _authBase = import.meta.env.VITE_AUTH_URL || 'http://localhost:8000/api'

const authAxios = axios.create({
  baseURL: _authBase,
  withCredentials: true,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})

export const authService = {
  login(email, password) {
    return authAxios.post('/auth/login', { email, password })
  },
  refresh() {
    return authAxios.post('/auth/refresh')
  },
  logout(accessToken) {
    return authAxios.post(
      '/auth/logout',
      {},
      { headers: { Authorization: `Bearer ${accessToken}` } }
    )
  },
}
