<template>
  <div id="app-wrapper">
    <nav v-if="!isLoginRoute" class="navbar">
      <div class="nav-brand">📦 Stock ERP</div>
      <ul class="nav-links">
        <li><router-link to="/dashboard">Dashboard</router-link></li>
        <li><router-link to="/produtos">Produtos</router-link></li>
        <li><router-link to="/compras">Compras</router-link></li>
        <li><router-link to="/vendas">Vendas</router-link></li>
      </ul>
      <button class="btn-logout" @click="logout">Sair</button>
    </nav>
    <main class="main-content">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { authStore } from './stores/auth'
import { authService } from './services/authService'

const route  = useRoute()
const router = useRouter()

const isLoginRoute = computed(() => route.path === '/login')

async function logout() {
  try {
    await authService.logout(authStore.accessToken)
  } finally {
    authStore.clearAuth()
    router.replace('/login')
  }
}
</script>

<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; color: #333; }

.navbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #1a56db;
  color: #fff;
  padding: 0 2rem;
  height: 56px;
}
.nav-brand { font-size: 1.2rem; font-weight: 700; }
.nav-links { display: flex; list-style: none; gap: 1.5rem; }
.nav-links a { color: #fff; text-decoration: none; font-size: 0.95rem; }
.nav-links a.router-link-active { border-bottom: 2px solid #fff; }

.btn-logout {
  background: transparent;
  border: 1px solid rgba(255,255,255,0.6);
  color: #fff;
  padding: 0.3rem 0.85rem;
  border-radius: 5px;
  cursor: pointer;
  font-size: 0.88rem;
}
.btn-logout:hover { background: rgba(255,255,255,0.15); }

.main-content { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }

.card { background: #fff; border-radius: 8px; padding: 1.5rem; box-shadow: 0 1px 4px rgba(0,0,0,0.1); }
.card h2 { margin-bottom: 1.2rem; font-size: 1.25rem; }
.header-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.2rem; }

table { width: 100%; border-collapse: collapse; }
th, td { text-align: left; padding: 0.65rem 0.75rem; border-bottom: 1px solid #e5e7eb; font-size: 0.9rem; }
th { background: #f9fafb; font-weight: 600; }
tr:last-child td { border-bottom: none; }

.btn { display: inline-block; padding: 0.5rem 1.1rem; border: none; border-radius: 6px; cursor: pointer; font-size: 0.9rem; font-weight: 500; }
.btn-primary { background: #1a56db; color: #fff; }
.btn-primary:hover { background: #1447c0; }
.btn-danger { background: #e02424; color: #fff; }
.btn-danger:hover { background: #c81e1e; }
.btn-sm { padding: 0.3rem 0.7rem; font-size: 0.82rem; }

.form-group { margin-bottom: 1rem; }
.form-group label { display: block; margin-bottom: 0.3rem; font-size: 0.88rem; font-weight: 500; }
.form-group input, .form-group select {
  width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #d1d5db;
  border-radius: 6px; font-size: 0.9rem;
}
.form-group input:focus, .form-group select:focus {
  outline: none; border-color: #1a56db;
}

.pagination { display: flex; gap: 0.5rem; margin-top: 1rem; justify-content: flex-end; }
.pagination button { padding: 0.35rem 0.75rem; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; background: #fff; }
.pagination button.active { background: #1a56db; color: #fff; border-color: #1a56db; }
.pagination button:disabled { opacity: 0.5; cursor: default; }

.header-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.2rem; }
.badge-green { background: #def7ec; color: #03543f; border-radius: 4px; padding: 0.2rem 0.5rem; font-size: 0.78rem; }
.badge-red   { background: #fde8e8; color: #9b1c1c; border-radius: 4px; padding: 0.2rem 0.5rem; font-size: 0.78rem; }
</style>
