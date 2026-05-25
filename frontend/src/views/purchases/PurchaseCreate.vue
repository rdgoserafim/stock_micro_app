<template>
  <div class="card" style="max-width: 700px">
    <div class="header-row">
      <h2>Nova Compra</h2>
      <router-link to="/compras" class="btn btn-primary btn-sm">← Voltar</router-link>
    </div>

    <form @submit.prevent="submit">
      <div class="form-group">
        <label>Fornecedor *</label>
        <input v-model="form.fornecedor" type="text" placeholder="Ex: Fornecedor X" />
        <small class="error" v-if="errors.fornecedor">{{ errors.fornecedor[0] }}</small>
      </div>

      <h3 style="margin-bottom: 0.8rem">Produtos</h3>

      <div v-for="(item, idx) in form.produtos" :key="idx" class="item-row">
        <div class="form-group" style="flex:2">
          <label>Produto</label>
          <select v-model="item.id">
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

      <br />
      <button class="btn btn-primary" type="submit" :disabled="saving">
        {{ saving ? 'Salvando...' : 'Registrar Compra' }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { purchaseService } from '../../services/purchaseService'
import { productService }  from '../../services/productService'
import { useToast } from 'vue-toastification'

const router = useRouter()
const toast  = useToast()

const form = ref({
  fornecedor: '',
  produtos: [{ id: '', quantidade: 1, preco_unitario: '' }],
})
const errors        = ref({})
const saving        = ref(false)
const productOptions = ref([])

async function loadProducts() {
  try {
    // Carrega todas as páginas (simplificado: apenas primeira página de 100)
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

async function submit() {
  errors.value = {}
  saving.value = true
  try {
    await purchaseService.create(form.value)
    toast.success('Compra registrada com sucesso!')
    router.push('/compras')
  } catch (err) {
    errors.value = err.errors || {}
    toast.error(err.message)
  } finally {
    saving.value = false
  }
}

onMounted(loadProducts)
</script>

<style scoped>
.error { color: #e02424; font-size: 0.8rem; }
.item-row { display: flex; gap: 0.75rem; align-items: flex-end; margin-bottom: 0.5rem; }
.item-row .form-group { margin-bottom: 0; }
.remove-btn { margin-bottom: 1rem; }
</style>
