import { createRouter, createWebHistory } from 'vue-router'
import { authStore } from '../stores/auth'
import { authService } from '../services/authService'

import Login         from '../views/auth/Login.vue'
import Dashboard      from '../views/dashboard/Dashboard.vue'
import ProductList    from '../views/products/ProductList.vue'
import ProductCreate  from '../views/products/ProductCreate.vue'
import PurchaseList   from '../views/purchases/PurchaseList.vue'
import PurchaseCreate from '../views/purchases/PurchaseCreate.vue'
import SaleList       from '../views/sales/SaleList.vue'
import SaleCreate     from '../views/sales/SaleCreate.vue'

const routes = [
  { path: '/login', component: Login, meta: { public: true } },
  { path: '/',               redirect: '/dashboard' },
  { path: '/dashboard',      component: Dashboard },
  { path: '/produtos',       component: ProductList },
  { path: '/produtos/novo',  component: ProductCreate },
  { path: '/compras',        component: PurchaseList },
  { path: '/compras/nova',   component: PurchaseCreate },
  { path: '/vendas',         component: SaleList },
  { path: '/vendas/nova',    component: SaleCreate },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

// Navigation guard — tenta refresh silencioso na primeira navegação sem token
let refreshAttempted = false

router.beforeEach(async (to) => {
  // Rota pública: se já autenticado, vai para /produtos
  if (to.meta.public) {
    if (authStore.accessToken) return '/produtos'
    return true
  }

  // Rota protegida: token em memória → ok
  if (authStore.accessToken) return true

  // Sem token em memória: tenta refresh via cookie (apenas uma vez por sessão)
  if (!refreshAttempted) {
    refreshAttempted = true
    try {
      const { data } = await authService.refresh()
      authStore.setAuth(data.access_token, authStore.user)
      return true
    } catch {
      // Cookie inválido/ausente — redireciona para login
    }
  }

  return '/login'
})

export default router
