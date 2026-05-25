<template>
  <div class="card">
    <div class="header-row">
      <h2>Vendas</h2>
      <router-link to="/vendas/nova" class="btn btn-primary">+ Nova Venda</router-link>
    </div>

    <table v-if="sales.length">
      <thead>
        <tr>
          <th>#</th>
          <th>Data</th>
          <th>Cliente</th>
          <th>Total (R$)</th>
          <th>Lucro (R$)</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="s in sales" :key="s.id">
          <td>{{ s.id }}</td>
          <td>{{ s.data_venda }}</td>
          <td>{{ s.cliente }}</td>
          <td>R$ {{ fmt(s.total) }}</td>
          <td :style="{ color: s.lucro >= 0 ? '#03543f' : '#9b1c1c' }">R$ {{ fmt(s.lucro) }}</td>
          <td>
            <button class="btn btn-danger btn-sm" @click="cancelSale(s.id)" :disabled="cancelling[s.id]">
              {{ cancelling[s.id] ? 'Cancelando...' : 'Cancelar' }}
            </button>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-else-if="!loading">Nenhuma venda registrada.</p>
    <p v-if="loading">Carregando...</p>

    <div class="pagination" v-if="meta.last_page > 1">
      <button :disabled="page <= 1" @click="changePage(page - 1)">&#8249;</button>
      <button v-for="n in meta.last_page" :key="n" :class="{ active: n === page }" @click="changePage(n)">{{ n }}</button>
      <button :disabled="page >= meta.last_page" @click="changePage(page + 1)">&#8250;</button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { saleService } from '../../services/saleService'
import { useToast } from 'vue-toastification'

const toast      = useToast()
const sales      = ref([])
const loading    = ref(false)
const cancelling = ref({})
const page       = ref(1)
const meta       = ref({ last_page: 1 })

async function load() {
  loading.value = true
  try {
    const res = await saleService.list(page.value)
    sales.value = res.data.data
    meta.value  = res.data.meta
  } catch (err) {
    toast.error(err.message)
  } finally {
    loading.value = false
  }
}

async function cancelSale(id) {
  if (!confirm('Tem certeza que deseja cancelar esta venda? O estoque será revertido.')) return
  if (cancelling.value[id]) return
  cancelling.value[id] = true
  try {
    await saleService.cancel(id)
    toast.success('Venda cancelada com sucesso!')
    load()
  } catch (err) {
    toast.error(err.message)
  } finally {
    delete cancelling.value[id]
  }
}

function changePage(n) { page.value = n; load() }
function fmt(v) { return Number(v).toFixed(2) }

onMounted(load)
</script>
