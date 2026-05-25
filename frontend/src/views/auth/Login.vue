<template>
  <div class="login-wrapper">
    <div class="login-card">
      <div class="login-brand">📦 Stock ERP</div>
      <h2>Entrar</h2>

      <form @submit.prevent="submit">
        <div class="form-group">
          <label for="email">E-mail</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            autocomplete="email"
            placeholder="email@dominio.com"
            required
          />
        </div>

        <div class="form-group">
          <label for="password">Senha</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            autocomplete="current-password"
            placeholder="••••••••"
            required
          />
        </div>

        <p v-if="errorMsg" class="login-error">{{ errorMsg }}</p>

        <button type="submit" class="btn btn-primary btn-block" :disabled="loading">
          {{ loading ? 'Entrando…' : 'Entrar' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { authService } from '../../services/authService'
import { authStore } from '../../stores/auth'

const router   = useRouter()
const loading  = ref(false)
const errorMsg = ref('')

const form = reactive({ email: '', password: '' })

async function submit() {
  errorMsg.value = ''
  loading.value  = true

  try {
    const { data } = await authService.login(form.email, form.password)
    authStore.setAuth(data.access_token, data.user)
    router.replace('/produtos')
  } catch (err) {
    errorMsg.value =
      err.response?.data?.message ||
      err.response?.data?.errors?.email?.[0] ||
      'Credenciais inválidas.'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-wrapper {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f0f2f5;
}

.login-card {
  background: #fff;
  border-radius: 10px;
  padding: 2.5rem 2rem;
  width: 100%;
  max-width: 380px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
}

.login-brand {
  font-size: 1.4rem;
  font-weight: 700;
  color: #1a56db;
  text-align: center;
  margin-bottom: 1.5rem;
}

h2 {
  font-size: 1.1rem;
  font-weight: 600;
  margin-bottom: 1.5rem;
  text-align: center;
  color: #374151;
}

.login-error {
  color: #e02424;
  font-size: 0.85rem;
  margin-bottom: 0.75rem;
}

.btn-block {
  width: 100%;
  padding: 0.65rem;
  font-size: 0.95rem;
}

.btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}
</style>
