<template>
  <div class="card" style="max-width: 480px">
    <div class="header-row">
      <h2>Novo Produto</h2>
      <router-link to="/produtos" class="btn btn-primary btn-sm">← Voltar</router-link>
    </div>

    <form @submit.prevent="submit">
      <div class="form-group">
        <label>Nome *</label>
        <input v-model="form.nome" type="text" placeholder="Ex: Notebook Dell" required />
        <small class="error" v-if="errors.nome">{{ errors.nome[0] }}</small>
      </div>
      <div class="form-group">
        <label>Preço de Venda (R$) *</label>
        <input v-model="form.preco_venda" type="number" step="0.01" min="0.01" placeholder="0.00" />
        <small class="error" v-if="errors.preco_venda">{{ errors.preco_venda[0] }}</small>
      </div>
      <button class="btn btn-primary" type="submit" :disabled="saving">
        {{ saving ? 'Salvando...' : 'Salvar Produto' }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { productService } from '../../services/productService'
import { useToast } from 'vue-toastification'

const router = useRouter()
const toast  = useToast()

const form   = ref({ nome: '', preco_venda: '' })
const errors = ref({})
const saving = ref(false)

async function submit() {
  errors.value = {}
  saving.value = true
  try {
    await productService.create(form.value)
    toast.success('Produto cadastrado com sucesso!')
    router.push('/produtos')
  } catch (err) {
    errors.value = err.errors || {}
    toast.error(err.message)
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.error { color: #e02424; font-size: 0.8rem; }
</style>
