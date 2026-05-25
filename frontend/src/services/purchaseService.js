import api from './api'

export const purchaseService = {
  list(page = 1) {
    return api.get('/compras', { params: { page } })
  },
  create(data) {
    return api.post('/compras', data)
  },
}
