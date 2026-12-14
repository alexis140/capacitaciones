<script setup>
import { ref } from 'vue'
import api from '@/services/api'

const loading = ref(false)
const message = ref('')

async function descargar() {
  if (loading.value) return
  loading.value = true
  message.value = ''
  try {
    const response = await api.post('/respaldos/base-de-datos', null, { responseType: 'blob' })
    const name = response.headers['content-disposition']?.match(/filename="?([^";]+)/)?.[1]
    const url = URL.createObjectURL(response.data)
    const link = document.createElement('a')
    link.href = url
    link.download = name || 'capacitaciones-respaldo'
    document.body.appendChild(link)
    link.click()
    link.remove()
    setTimeout(() => URL.revokeObjectURL(url), 60_000)
    message.value = 'Respaldo generado. Revisa tus descargas.'
  } catch (error) {
    message.value = error.response?.status === 429
      ? 'Espera un minuto antes de solicitar otro respaldo.'
      : 'No se pudo generar el respaldo. Inténtalo de nuevo.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <section class="space-y-4">
    <h1 class="text-2xl font-bold text-slate-900">Respaldos</h1>
    <div class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
      <h2 class="text-lg font-semibold">Base de datos</h2>
      <p>Descarga una copia de la base de datos en el formato de su motor.</p>
      <button type="button" :disabled="loading" class="w-full rounded-md bg-itcha-yellow px-4 py-2 font-semibold disabled:opacity-50 sm:w-auto" @click="descargar">
        {{ loading ? 'Generando respaldo…' : 'Generar y descargar respaldo' }}
      </button>
      <p v-if="message" role="status">{{ message }}</p>
    </div>
  </section>
</template>
