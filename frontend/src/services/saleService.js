import api from './api'

export const saleService = {
  list(page = 1) {
    return api.get('/vendas', { params: { page } })
  },
  create(data) {
    return api.post('/vendas', data)
  },
  cancel(id) {
    return api.delete(`/vendas/${id}`)
  },
}
