<script setup>
import { ref, onMounted, computed, watch, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
const route = useRoute()
import api from '@/services/api'
import { hasDocumentFile, openProtectedFile } from '@/services/files'
import { useToast } from '@/composables/useToast'

const { showToast } = useToast()
const data = ref(null)
const inscription = ref(route.query.inscripcion ? Number(route.query.inscripcion) : '')
const tipo = computed(() => route.path === '/mis-diplomas' ? 'diplomas' : 'evidencias')
const elegibles = computed(() => (data.value?.inscripciones || []).filter(i => (i.estado === 'completado' || (tipo.value === 'evidencias' && i.estado === 'asistiendo'))))
watch(() => route.fullPath, () => { inscription.value = route.query.inscripcion ? Number(route.query.inscripcion) : ''; description.value = ''; clearFile() })
const description = ref('')
const fileInput = ref(null)
const selected = ref(null)
const previewUrl = ref('')
const previewType = ref('')
const mimeByExtension = {
  pdf: 'application/pdf', jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png',
  mp4: 'video/mp4', avi: 'video/x-msvideo', mov: 'video/quicktime',
}
const busy = ref(false)

function clearFile() {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = ''
  selected.value = null
  if (fileInput.value) fileInput.value.value = ''
}

function selectFile(event) {
  const file = event.target.files[0]
  clearFile()
  if (!file) return
  const extension = file.name.split('.').pop().toLowerCase()
  const mime = Object.hasOwn(mimeByExtension, extension) ? mimeByExtension[extension] : ''
  if (!mime || (tipo.value === 'diplomas' && mime.startsWith('video/'))) {
    showToast('Selecciona un formato de archivo admitido.', 'error')
    return
  }
  const max = tipo.value === 'diplomas' ? 5 : 10
  if (file.size > max * 1024 * 1024) {
    showToast(`El archivo supera el límite de ${max} MB.`, 'error')
    return
  }
  selected.value = file
  previewType.value = mime
  previewUrl.value = URL.createObjectURL(new Blob([file], { type: mime }))
}

async function remove(item) {
  if (busy.value || !window.confirm('¿Eliminar este documento?')) return
  busy.value = true
  try {
    await api.delete(`/docente/${tipo.value}/${item.id}`)
    showToast('Documento eliminado', 'success')
    await load()
  } catch {
    showToast('No se pudo eliminar el documento', 'error')
  } finally {
    busy.value = false
  }
}
onBeforeUnmount(clearFile)
const error = ref('')
async function load() {
  try { data.value = (await api.get('/docente/evidencias')).data.data; error.value = '' }
  catch { error.value = 'No se pudieron cargar tus evidencias.' }
}
async function upload() {
  if (busy.value || !selected.value) return
  const body = new FormData()
  body.append('inscripcion_id', inscription.value)
  body.append('archivo', selected.value)
  body.append('descripcion', description.value)
  busy.value = true
  try {
    body.append('observaciones', description.value)
    await api.post('/docente/' + tipo.value, body)
    clearFile()
    inscription.value = description.value = ''
    showToast(tipo.value === 'diplomas' ? 'Diploma guardado' : 'Evidencia guardada', 'success')
    await load()
  } catch (e) {
    showToast(Object.values(e.response?.data?.errors || {}).flat()[0] || e.response?.data?.message || 'Error al subir el archivo', 'error')
  } finally { busy.value = false }
}
async function open(item, preview, tipoArchivo = 'evidencias') {
  try { await openProtectedFile('/docente/' + tipoArchivo + '/' + item.id + '/archivo', item.archivo.split('/').pop(), preview) }
  catch (e) { showToast(e.message, 'error') }
}
onMounted(load)
</script>
<template>
  <section class="space-y-5">
    <h1 class="text-2xl font-bold">{{ tipo === 'diplomas' ? 'Mis diplomas' : 'Mis evidencias' }}</h1><p>{{ tipo === 'diplomas' ? 'Adjunta tu diploma al completar una capacitacion.' : 'Adjunta evidencias durante una capacitacion iniciada.' }}</p><RouterLink :to="tipo === 'diplomas' ? '/mis-evidencias' : '/mis-diplomas'" class="text-blue-700">{{ tipo === 'diplomas' ? 'Ir a evidencias' : 'Ir a diplomas' }}</RouterLink>
    <p v-if="error" role="alert">{{ error }} <button @click="load">Reintentar</button></p>
    <template v-if="data">
      <form v-if="elegibles.length" class="space-y-4 rounded-xl bg-white p-6 shadow-sm" @submit.prevent="upload">
        <label class="block">Capacitación<select v-model="inscription" required class="mt-1 block w-full rounded border p-2"><option value="">Selecciona tu capacitación</option><option v-for="i in elegibles" :key="i.id" :value="i.id">{{ i.capacitacion.nombre }}</option></select></label>

        <label class="block">{{ tipo === 'diplomas' ? 'Archivo del diploma (5 MB)' : 'Archivo de evidencia (10 MB)' }}<input ref="fileInput" type="file" @change="selectFile" :accept="tipo === 'diplomas' ? '.pdf,.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png,.mp4,.avi,.mov'" class="mt-1 block w-full min-w-0"></label>
        <section v-if="selected" class="space-y-2 rounded border p-3">
          <p class="break-all">{{ selected.name }}</p>
          <img v-if="previewType.startsWith('image/')" :src="previewUrl" alt="Vista previa del documento" class="max-h-80 max-w-full">
          <iframe v-else-if="previewType === 'application/pdf'" :src="previewUrl" title="Vista previa del PDF" class="h-80 w-full"></iframe>
          <video v-else-if="previewType.startsWith('video/')" :src="previewUrl" controls preload="metadata" class="max-h-80 w-full"></video>
          <a :href="previewUrl" target="_blank" rel="noopener" class="mr-4 text-blue-700">Abrir vista previa</a>
          <button type="button" :disabled="busy" class="text-red-700" @click="clearFile">Descartar</button>
        </section>
        <label class="block">Descripción (opcional)<input v-model="description" class="mt-1 block w-full rounded border p-2"></label>
        <button class="rounded bg-itcha-yellow px-4 py-2 font-semibold" :disabled="busy || !selected">{{ busy ? 'Subiendo…' : 'Subir documento' }}</button>
      </form>
      <p v-else class="rounded-xl bg-white p-5">{{ data.vinculado ? 'Podrás subir archivos cuando tengas una inscripción disponible.' : 'Solicita al administrador que vincule tu correo con tu ficha de colaborador para subir evidencias.' }}</p>
      <template v-if="tipo === 'diplomas'"><h2 class="text-lg font-semibold">Diplomas enviados</h2>
      <p v-if="!data.diplomas?.length">Sin diplomas registrados.</p>
      <article v-for="d in data.diplomas" :key="d.id" class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-4"><strong>{{ d.capacitacion?.nombre }}</strong><div v-if="hasDocumentFile(d.archivo)" class="flex gap-4 text-blue-700"><button @click="open(d,true,'diplomas')">Ver</button><button @click="open(d,false,'diplomas')">Descargar</button></div><span v-else class="text-gray-600">Archivo pendiente</span><button :disabled="busy" class="text-red-700" @click="remove(d)">Eliminar</button></article>
      </template><template v-else><h2 class="text-lg font-semibold">Evidencias enviadas</h2>
      <p v-if="!data.evidencias.length">Todavía no tienes evidencias registradas.</p>
      <article v-for="e in data.evidencias" :key="e.id" class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-4">
        <div><strong>{{ e.capacitacion?.nombre }}</strong><p>{{ e.descripcion }}</p><small>{{ e.fecha_subida?.slice(0,10).split('-').reverse().join('/') }}</small></div>
        <div v-if="hasDocumentFile(e.archivo)" class="flex gap-4 text-blue-700"><button @click="open(e,true)">Ver</button><button @click="open(e,false)">Descargar</button></div>
        <span v-else class="text-gray-600">Archivo pendiente</span><button :disabled="busy" class="text-red-700" @click="remove(e)">Eliminar</button>
      </article>
      </template>
    </template>
  </section>
</template>
