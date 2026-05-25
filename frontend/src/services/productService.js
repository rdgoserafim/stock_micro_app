import api from './api'

export const productService = {
  list(page = 1) {
    return api.get('/produtos', { params: { page } })
  },
  create(data) {
    return api.post('/produtos', data)
  },
}
