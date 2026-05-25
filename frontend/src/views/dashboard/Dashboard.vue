<template>
  <div>
    <h2 style="margin-bottom: 1.25rem">Dashboard</h2>

    <p v-if="loading" class="loading-text">Carregando...</p>

    <template v-else>
      <!-- KPI cards -->
      <div class="kpi-grid">
        <div class="kpi-card">
          <span class="kpi-label">Total de Vendas</span>
          <span class="kpi-value">{{ data.vendas.total_vendas }}</span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Receita Total</span>
          <span class="kpi-value">R$ {{ fmt(data.vendas.receita_total) }}</span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Lucro Total</span>
          <span class="kpi-value" :style="{ color: data.vendas.lucro_total >= 0 ? '#03543f' : '#9b1c1c' }">
            R$ {{ fmt(data.vendas.lucro_total) }}
          </span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Itens em Estoque</span>
          <span class="kpi-value">{{ data.estoque.quantidade_total }}</span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Valor do Estoque</span>
          <span class="kpi-value">R$ {{ fmt(data.estoque.valor_total) }}</span>
        </div>
      </div>

      <!-- Últimas vendas -->
      <div class="card" style="margin-top: 1.5rem">
        <div class="header-row">
          <h3>Últimas Vendas</h3>
          <router-link to="/vendas" class="btn btn-primary btn-sm">Ver todas</router-link>
        </div>

        <table v-if="data.ultimas_vendas.length">
          <thead>
            <tr>
              <th>#</th>
              <th>Data</th>
              <th>Cliente</th>
              <th>Total (R$)</th>
              <th>Lucro (R$)</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in data.ultimas_vendas" :key="s.id">
              <td>{{ s.id }}</td>
              <td>{{ s.data_venda }}</td>
              <td>{{ s.cliente }}</td>
              <td>R$ {{ fmt(s.total) }}</td>
              <td :style="{ color: s.lucro >= 0 ? '#03543f' : '#9b1c1c' }">R$ {{ fmt(s.lucro) }}</td>
            </tr>
          </tbody>
        </table>
        <p v-else>Nenhuma venda registrada ainda.</p>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { dashboardService } from '../../services/dashboardService'
import { useToast } from 'vue-toastification'

const toast   = useToast()
const loading = ref(false)
const data    = ref({
  vendas:        { total_vendas: 0, receita_total: 0, lucro_total: 0 },
  estoque:       { quantidade_total: 0, valor_total: 0 },
  ultimas_vendas: [],
})

async function load() {
  loading.value = true
  try {
    const res = await dashboardService.get()
    data.value = res.data.data
  } catch (err) {
    toast.error(err.message)
  } finally {
    loading.value = false
  }
}

function fmt(v) { return Number(v).toFixed(2) }

onMounted(load)
</script>

<style scoped>
.loading-text { color: #6b7280; }

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 1rem;
}

.kpi-card {
  background: #fff;
  border-radius: 8px;
  padding: 1.2rem 1.5rem;
  box-shadow: 0 1px 4px rgba(0,0,0,0.1);
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.kpi-label {
  font-size: 0.8rem;
  color: #6b7280;
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.kpi-value {
  font-size: 1.5rem;
  font-weight: 700;
  color: #111827;
}
</style>
