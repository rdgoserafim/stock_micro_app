import axios from 'axios'

// Instância separada para as rotas de auth — sem interceptors de bearer/retry
// para evitar loops e dependências circulares com api.js
// Deriva a URL base de auth removendo o segmento de versão (/v1, /v2, ...)
const _apiUrl = import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1'
const _authBase = _apiUrl.replace(/\/v\d+.*$/, '') || 'http://localhost:8000/api'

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
