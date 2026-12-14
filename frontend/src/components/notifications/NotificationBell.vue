<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useNotificacionStore } from '@/stores/notificacion'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const router = useRouter()
const authStore = useAuthStore()
const notificacionStore = useNotificacionStore()
const { showToast } = useToast()

const dropdownOpen = ref(false)
let timer
let counting = false

const refreshCount = async () => {
  if (!authStore.isAuthenticated || counting) return
  counting = true
  try {
    await notificacionStore.fetchNoLeidas()
  } catch {
    // Opening the bell retries the request and reports any error.
  } finally {
    counting = false
  }
}

onMounted(() => {
  refreshCount()
  timer = setInterval(() => {
    if (!document.hidden && !dropdownOpen.value) refreshCount()
  }, 30000)
})
onUnmounted(() => clearInterval(timer))

const load = async (page = 1) => {
  try {
    await notificacionStore.fetch({ page })
  } catch (error) {
    showToast(error.message || 'No se pudieron cargar las notificaciones', 'error')
  }
}

const toggleDropdown = async () => {
  dropdownOpen.value = !dropdownOpen.value
  if (dropdownOpen.value) await load()
}

const visitNotificacion = async (notificacion) => {
  try {
    await notificacionStore.marcarLeida(notificacion.id)
  } catch (error) {
    showToast(error.message || 'No se pudo marcar la notificación como leída', 'error')
  }
  if (notificacion.ruta) {
    router.push(notificacion.ruta)
  }
  dropdownOpen.value = false
}

const markAllRead = async () => {
  try {
    await notificacionStore.marcarTodasLeidas()
  } catch (error) {
    showToast(error.message || 'No se pudieron marcar las notificaciones', 'error')
  }
}

</script>

<template>
  <div class="relative">
    <button
      type="button"
      aria-label="Notificaciones"
      :aria-expanded="dropdownOpen"
      @click="toggleDropdown"
      class="relative flex items-center justify-center w-10 h-10 text-gray-600 hover:bg-gray-100 rounded-md transition-colors"
    >
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M15 17h5l-5 5v-5zM10.5 17h9v-9a3.5 3.5 0 10-7 0V17h-2z" />
      </svg>

      <span
        v-if="notificacionStore.noLeidasCount > 0"
        class="absolute -top-1 -right-1 flex items-center justify-center w-5 h-5 text-xs font-bold text-white bg-red-500 rounded-full"
      >
        {{ notificacionStore.noLeidasCount > 9 ? '9+' : notificacionStore.noLeidasCount }}
      </span>
    </button>

    <div
      v-show="dropdownOpen"
      class="absolute right-0 mt-2 w-80 bg-white rounded-md shadow-lg border border-gray-200 z-50"
    >
      <div class="p-3 border-b border-gray-200 flex items-center justify-between">
        <h3 class="font-semibold text-gray-900">Notificaciones</h3>
        <button
          v-if="notificacionStore.noLeidasCount > 0"
          @click="markAllRead"
          class="text-xs text-blue-600 hover:text-blue-800"
        >
          Marcar todas como leídas
        </button>
      </div>

      <div class="max-h-80 overflow-y-auto">
        <p v-if="notificacionStore.loading && !notificacionStore.notificaciones.length" class="p-4 text-center text-gray-500" role="status">Cargando notificaciones…</p>
        <div
          v-else-if="notificacionStore.notificaciones.length === 0"
          class="p-4 text-center text-gray-500"
        >
          No hay notificaciones
        </div>

        <button
          v-for="n in notificacionStore.notificaciones"
          :key="n.id"
          type="button"
          @click="visitNotificacion(n)"
          class="block w-full p-3 text-left hover:bg-gray-50 border-b border-gray-100"
          :class="!n.leida ? 'bg-blue-50' : ''"
        >
          <p class="font-medium text-sm text-gray-900">{{ n.titulo }}</p>
          <p class="text-xs text-gray-600 mt-1">{{ n.mensaje }}</p>
          <p class="text-xs text-gray-400 mt-1">
            {{ new Date(n.created_at).toLocaleString('es-ES') }}
          </p>
        </button>
        <button v-if="notificacionStore.hasNextPage" type="button" :disabled="notificacionStore.loading" class="w-full p-3 text-sm text-blue-700" @click="load(notificacionStore.page + 1)">
          {{ notificacionStore.loading ? 'Cargando…' : 'Ver más notificaciones' }}
        </button>
      </div>
    </div>
  </div>
</template>
