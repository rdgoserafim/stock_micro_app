<template>
  <div class="card">
    <div class="header-row">
      <h2>Produtos</h2>
      <router-link to="/produtos/novo" class="btn btn-primary">+ Novo Produto</router-link>
    </div>

    <table v-if="products.length">
      <thead>
        <tr>
          <th>#</th>
          <th>Nome</th>
          <th>Custo Médio</th>
          <th>Preço Venda</th>
          <th>Estoque</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="p in products" :key="p.id">
          <td>{{ p.id }}</td>
          <td>{{ p.nome }}</td>
          <td>R$ {{ fmt(p.custo_medio) }}</td>
          <td>R$ {{ fmt(p.preco_venda) }}</td>
          <td>
            <span :class="p.estoque > 0 ? 'badge-green' : 'badge-red'">{{ p.estoque }}</span>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-else-if="!loading">Nenhum produto cadastrado.</p>
    <p v-if="loading">Carregando...</p>

    <div class="pagination" v-if="meta.last_page > 1">
      <button :disabled="page <= 1" @click="changePage(page - 1)">&#8249;</button>
      <button
        v-for="n in meta.last_page"
        :key="n"
        :class="{ active: n === page }"
        @click="changePage(n)"
      >{{ n }}</button>
      <button :disabled="page >= meta.last_page" @click="changePage(page + 1)">&#8250;</button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { productService } from '../../services/productService'
import { useToast } from 'vue-toastification'

const toast    = useToast()
const products = ref([])
const loading  = ref(false)
const page     = ref(1)
const meta     = ref({ last_page: 1 })

async function load() {
  loading.value = true
  try {
    const res = await productService.list(page.value)
    products.value = res.data.data
    meta.value     = res.data.meta
  } catch (err) {
    toast.error(err.message)
  } finally {
    loading.value = false
  }
}

function changePage(n) {
  page.value = n
  load()
}

function fmt(val) {
  return Number(val).toFixed(2)
}

onMounted(load)
</script>
