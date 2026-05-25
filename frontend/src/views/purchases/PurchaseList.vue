<template>
  <div class="card">
    <div class="header-row">
      <h2>Compras</h2>
      <router-link to="/compras/nova" class="btn btn-primary">+ Nova Compra</router-link>
    </div>

    <table v-if="purchases.length">
      <thead>
        <tr>
          <th>#</th>
          <th>Data</th>
          <th>Fornecedor</th>
          <th>Total (R$)</th>
          <th>Itens</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="p in purchases" :key="p.id">
          <td>{{ p.id }}</td>
          <td>{{ p.data_compra }}</td>
          <td>{{ p.fornecedor }}</td>
          <td>R$ {{ fmt(p.total) }}</td>
          <td>{{ p.itens?.length ?? 0 }}</td>
        </tr>
      </tbody>
    </table>
    <p v-else-if="!loading">Nenhuma compra registrada.</p>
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
import { purchaseService } from '../../services/purchaseService'
import { useToast } from 'vue-toastification'

const toast     = useToast()
const purchases = ref([])
const loading   = ref(false)
const page      = ref(1)
const meta      = ref({ last_page: 1 })

async function load() {
  loading.value = true
  try {
    const res   = await purchaseService.list(page.value)
    purchases.value = res.data.data
    meta.value      = res.data.meta
  } catch (err) {
    toast.error(err.message)
  } finally {
    loading.value = false
  }
}

function changePage(n) { page.value = n; load() }
function fmt(v) { return Number(v).toFixed(2) }

onMounted(load)
</script>
