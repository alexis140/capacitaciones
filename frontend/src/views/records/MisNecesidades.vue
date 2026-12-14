<script setup>
import { computed, ref, onMounted } from 'vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'
import { gruposDiagnostico, fechaLocal } from '@/services/diagnosticos'
const auth = useAuthStore()
const { showToast } = useToast()
const initial = () => ({ tema: '', competencias: '', duracion_horas: '', fecha: fechaLocal(), grupo: 'Personal docente', prioridad: 'media', justificacion: '' })
const necesidades = ref([initial()])
const items = ref([])
const busy = ref(false)
const error = ref('')
const saveError = ref('')
const envios = computed(() => {
  const grupos = new Map()
  for (const item of items.value) {
    const key = item.envio_id || item.id
    if (!grupos.has(key)) grupos.set(key, [])
    grupos.get(key).push(item)
  }
  return [...grupos.values()]
})
async function load() {
  try { items.value = (await api.get('/docente/necesidades')).data.data; error.value = '' }
  catch { error.value = 'No se pudieron cargar tus necesidades.' }
}
async function save() {
  if (busy.value) return
  busy.value = true
  saveError.value = ''
  try {
    await api.post('/docente/necesidades/envios', { necesidades: necesidades.value })
    necesidades.value = [initial()]
    showToast('Diagnóstico registrado', 'success')
    await load()
  } catch (e) { saveError.value = e.response?.data?.message || 'No se pudo guardar el diagnóstico.' }
  finally { busy.value = false }
}
onMounted(load)
</script>
<template>
  <section class="space-y-5">
    <h1 class="text-2xl font-bold">Diagnóstico de necesidades</h1>
    <form class="space-y-4 rounded-xl bg-white p-6 shadow-sm" @submit.prevent="save">
      <p class="text-sm text-gray-600">Puedes incluir hasta tres necesidades en un solo diagnóstico.</p>
      <label class="block">Dirigido a<input :value="auth.user?.name" readonly class="mt-1 block w-full rounded border bg-gray-50 p-2"></label>
      <fieldset v-for="(form, index) in necesidades" :key="index" :disabled="busy" class="space-y-4 rounded border p-4">
      <legend class="px-2 font-semibold">Necesidad {{ index + 1 }}</legend>
      <button v-if="necesidades.length > 1" type="button" class="text-sm text-red-700 underline" @click="necesidades.splice(index, 1)">Quitar necesidad {{ index + 1 }}</button>
      <label class="block">Tema de capacitación, taller, curso o diplomado<input v-model.trim="form.tema" required maxlength="255" class="mt-1 block w-full rounded border p-2"></label>
      <label class="block">Competencias a mejorar<textarea v-model.trim="form.competencias" required maxlength="3000" class="mt-1 block w-full rounded border p-2"></textarea></label>
      <div class="grid gap-4 md:grid-cols-2">
        <label>Grupo<select v-model="form.grupo" class="mt-1 block w-full rounded border p-2"><option v-for="g in gruposDiagnostico" :key="g">{{ g }}</option></select></label>
        <label>Fecha de solicitud<input v-model="form.fecha" type="date" required class="mt-1 block w-full rounded border p-2"></label>
        <label>Duración promedio (horas)<input v-model="form.duracion_horas" required type="number" step="0.01" min="0.01" max="99999.99" class="mt-1 block w-full rounded border p-2"></label>
      </div>
      <label class="block">Prioridad<select v-model="form.prioridad" class="mt-1 block rounded border p-2"><option value="baja">Baja</option><option value="media">Media</option><option value="alta">Alta</option><option value="critica">Crítica</option></select></label>
      <label class="block">Justificación (opcional)<textarea v-model.trim="form.justificacion" class="mt-1 block w-full rounded border p-2"></textarea></label>
      </fieldset>
      <p v-if="saveError" role="alert" class="text-red-700">{{ saveError }}</p>
      <div class="flex flex-wrap gap-3">
        <button v-if="necesidades.length < 3" type="button" :disabled="busy" class="rounded border px-4 py-2" @click="necesidades.push(initial())">Agregar otra necesidad</button>
        <button type="submit" :disabled="busy" class="rounded bg-itcha-yellow px-4 py-2 font-semibold">{{ busy ? 'Guardando…' : 'Guardar diagnóstico' }}</button>
      </div>
    </form>
    <h2 class="text-lg font-semibold">Mis necesidades registradas</h2>
    <p v-if="error" role="alert">{{ error }} <button @click="load">Reintentar</button></p>
    <p v-else-if="!items.length">Todavía no tienes necesidades registradas.</p>
    <section v-for="envio in envios" :key="envio[0].envio_id || envio[0].id" class="space-y-3 rounded-xl bg-white p-4">
      <h3 v-if="envio[0].envio_id" class="font-semibold">Diagnóstico · {{ envio.length }} {{ envio.length === 1 ? 'necesidad' : 'necesidades' }}</h3>
      <article v-for="item in envio" :key="item.id">
        <strong>N.º {{ item.id }} · {{ item.tema }}</strong>
        <p>{{ item.competencias }}</p>
        <p>{{ item.dirigido_a }} · {{ item.fecha?.slice(0,10) }}<span v-if="item.duracion_horas"> · {{ Number(item.duracion_horas) }} h</span></p>
        <p>Prioridad {{ item.prioridad }} · {{ item.estado.replaceAll('_',' ') }}</p>
      </article>
    </section>
  </section>
</template>
