import { reactive } from 'vue'

const state = reactive({
  accessToken: null,
  user: null,
})

export const authStore = {
  get accessToken() {
    return state.accessToken
  },
  get user() {
    return state.user
  },
  setAuth(token, user) {
    state.accessToken = token
    state.user = user
  },
  clearAuth() {
    state.accessToken = null
    state.user = null
  },
}
