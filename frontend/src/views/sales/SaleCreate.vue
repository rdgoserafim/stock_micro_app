<template>
  <div class="card" style="max-width: 700px">
    <div class="header-row">
      <h2>Nova Venda</h2>
      <router-link to="/vendas" class="btn btn-primary btn-sm">← Voltar</router-link>
    </div>

    <form @submit.prevent="submit">
      <div class="form-group">
        <label>Cliente *</label>
        <input v-model="form.cliente" type="text" placeholder="Ex: Fulano da Silva" />
        <small class="error" v-if="errors.cliente">{{ errors.cliente[0] }}</small>
      </div>

      <h3 style="margin-bottom: 0.8rem">Produtos</h3>
      <div v-for="(item, idx) in form.produtos" :key="idx" class="item-row">
        <div class="form-group" style="flex:2">
          <label>Produto</label>
          <select v-model="item.id" @change="onProductChange(idx)">
            <option value="" disabled>Selecione...</option>
            <option v-for="p in productOptions" :key="p.id" :value="p.id">
              {{ p.nome }} (estoque: {{ p.estoque }})
            </option>
          </select>
        </div>
        <div class="form-group" style="flex:1">
          <label>Qtd.</label>
          <input v-model.number="item.quantidade" type="number" min="1" placeholder="0" />
        </div>
        <div class="form-group" style="flex:1">
          <label>Preço Unit. (R$)</label>
          <input v-model.number="item.preco_unitario" type="number" step="0.01" min="0.01" placeholder="0.00" />
        </div>
        <button type="button" class="btn btn-danger btn-sm remove-btn" @click="removeItem(idx)" v-if="form.produtos.length > 1">✕</button>
      </div>

      <button type="button" class="btn btn-primary btn-sm" @click="addItem" style="margin-bottom:1rem">
        + Adicionar Produto
      </button>

      <!-- Resumo estimado -->
      <div class="summary" v-if="estimatedTotal > 0">
        <span>Total estimado: <strong>R$ {{ fmt(estimatedTotal) }}</strong></span>
        <span>Lucro estimado: <strong :style="{ color: estimatedProfit >= 0 ? '#03543f' : '#9b1c1c' }">R$ {{ fmt(estimatedProfit) }}</strong></span>
      </div>

      <br />
      <button class="btn btn-primary" type="submit" :disabled="saving">
        {{ saving ? 'Salvando...' : 'Registrar Venda' }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { saleService }   from '../../services/saleService'
import { productService } from '../../services/productService'
import { useToast } from 'vue-toastification'

const router = useRouter()
const toast  = useToast()

const form = ref({
  cliente: '',
  produtos: [{ id: '', quantidade: 1, preco_unitario: '' }],
})
const errors         = ref({})
const saving         = ref(false)
const productOptions = ref([])

// Mapa id -> produto para calcular estimativa
const productMap = computed(() =>
  Object.fromEntries(productOptions.value.map(p => [p.id, p]))
)

const estimatedTotal = computed(() =>
  form.value.produtos.reduce((sum, item) => {
    if (!item.id || !item.quantidade || !item.preco_unitario) return sum
    return sum + item.preco_unitario * item.quantidade
  }, 0)
)

const estimatedProfit = computed(() =>
  form.value.produtos.reduce((sum, item) => {
    const p = productMap.value[item.id]
    if (!p || !item.quantidade || !item.preco_unitario) return sum
    return sum + (item.preco_unitario - p.custo_medio) * item.quantidade
  }, 0)
)

async function loadProducts() {
  try {
    const res = await productService.list(1)
    productOptions.value = res.data.data
  } catch {}
}

function addItem() {
  form.value.produtos.push({ id: '', quantidade: 1, preco_unitario: '' })
}

function removeItem(idx) {
  form.value.produtos.splice(idx, 1)
}

function onProductChange(idx) {
  const item = form.value.produtos[idx]
  const p = productMap.value[item.id]
  item.preco_unitario = p ? p.preco_venda : ''
}

async function submit() {
  errors.value = {}
  saving.value = true
  try {
    const res = await saleService.create(form.value)
    const sale = res.data.data
    toast.success(`Venda registrada! Total: R$ ${fmt(sale.total)} | Lucro: R$ ${fmt(sale.lucro)}`)
    router.push('/vendas')
  } catch (err) {
    errors.value = err.errors || {}
    toast.error(err.message)
  } finally {
    saving.value = false
  }
}

function fmt(v) { return Number(v).toFixed(2) }

onMounted(loadProducts)
</script>

<style scoped>
.error { color: #e02424; font-size: 0.8rem; }
.item-row { display: flex; gap: 0.75rem; align-items: flex-end; margin-bottom: 0.5rem; }
.item-row .form-group { margin-bottom: 0; }
.remove-btn { margin-bottom: 1rem; }
.summary { background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 6px; padding: 0.75rem 1rem; display: flex; gap: 2rem; margin-bottom: 1rem; }
</style>
