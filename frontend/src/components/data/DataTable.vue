<script setup>
import { ref, computed, watch } from 'vue'

const props = defineProps({
  headers: {
    type: Array,
    required: true,
  },
  items: {
    type: Array,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  searchable: {
    type: Boolean,
    default: false,
  },
  showActions: {
    type: Boolean,
    default: true,
  },
  serverPagination: {
    type: Boolean,
    default: false,
  },
  pagination: {
    type: Object,
    default: () => ({
      current_page: 1,
      per_page: 15,
      total: 0,
      last_page: 1,
    }),
  },
  searchPlaceholder: {
    type: String,
    default: 'Buscar...',
  },
})

const emit = defineEmits(['search', 'page-change', 'per-page-change', 'action'])

const searchQuery = ref('')

const getCellValue = (item, key) => {
  const value = key.split('.').reduce((current, part) => current?.[part], item)
  if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}(?:T|$)/.test(value)) return value.slice(0,10).split('-').reverse().join('/')
  if (value && typeof value === 'object') {
    return value.nombre_completo || [value.nombre, value.apellidos].filter(Boolean).join(' ') || ''
  }
  return value ?? '—'
}

const handleSearch = () => {
  emit('search', searchQuery.value)
}

const handlePageChange = (page) => {
  emit('page-change', page)
}

const handlePerPageChange = (event) => {
  emit('per-page-change', Number(event.target.value))
}

const goToPage = (page) => {
  if (page >= 1 && page <= props.pagination.last_page) {
    handlePageChange(page)
  }
}

const pages = computed(() => {
  const total = props.pagination.last_page
  const current = props.pagination.current_page
  const pages = []

  if (total <= 7) {
    for (let i = 1; i <= total; i++) {
      pages.push(i)
    }
  } else {
    pages.push(1)
    if (current > 4) pages.push('...')
    for (let i = Math.max(2, current - 2); i <= Math.min(total - 1, current + 2); i++) {
      pages.push(i)
    }
    if (current < total - 3) pages.push('...')
    pages.push(total)
  }

  return pages
})
</script>

<template>
  <div class="data-table bg-white rounded-lg shadow">
    <div v-if="searchable" class="data-table-search p-4 border-b border-gray-200">
      <div class="relative">
        <input
          v-model="searchQuery"
          type="text"
          :placeholder="searchPlaceholder"
          class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow focus:border-transparent"
          @keyup.enter="handleSearch"
        />
        <button type="button" aria-label="Buscar" class="absolute left-3 top-2.5 text-gray-400 hover:text-gray-700" @click="handleSearch">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
          </svg>
        </button>
        <button
          type="button"
          v-if="searchQuery"
          @click="searchQuery = ''; handleSearch()"
          class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
    </div>

    <div class="data-table-scroll overflow-x-auto">
      <table class="data-table-grid w-full">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th
              v-for="header in headers"
              :key="header.key"
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
            >
              {{ header.label }}
            </th>
            <th v-if="showActions && !!$slots.actions" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Acciones</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <tr v-if="loading">
            <td :colspan="headers.length + (showActions && $slots.actions ? 1 : 0)" class="px-6 py-8 text-center text-gray-500">
              <div class="flex justify-center">
                <svg class="animate-spin h-6 w-6 text-itcha-yellow" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.221l3-3 2 2 3-3 5 5H6v-2z"></path>
                </svg>
                <span class="ml-2">Cargando...</span>
              </div>
            </td>
          </tr>

          <tr v-else-if="items.length === 0">
            <td :colspan="headers.length + (showActions && $slots.actions ? 1 : 0)" class="px-6 py-8 text-center text-gray-500">
              No hay datos disponibles
            </td>
          </tr>

          <tr v-for="(item, index) in items" :key="item.id || index">
            <td
              v-for="header in headers"
              :key="header.key"
              class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
            >
              <template v-if="header.component">
                <component :is="header.component" :item="item" />
              </template>
              <template v-else-if="$slots[header.slot || header.key]">
                <slot :name="header.slot || header.key" :item="item" />
              </template>
              <template v-else>
                {{ getCellValue(item, header.key) }}
              </template>
            </td>

            <td v-if="showActions && !!$slots.actions" class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <slot name="actions" :item="item" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div
      v-if="serverPagination && pagination.last_page > 1"
      class="data-table-pagination px-6 py-4 border-t border-gray-200 flex items-center justify-between"
    >
      <div class="text-sm text-gray-600">
        Mostrando {{ ((pagination.current_page - 1) * pagination.per_page) + 1 }} -
        {{ Math.min(pagination.current_page * pagination.per_page, pagination.total) }} de {{ pagination.total }}
      </div>

      <div class="flex items-center space-x-2">
        <select
          :value="pagination.per_page"
          @change="handlePerPageChange"
          class="border border-gray-300 rounded px-2 py-1 text-sm"
        >
          <option :value="15">15</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
        </select>

        <button
          type="button"
          @click="goToPage(pagination.current_page - 1)"
          :disabled="pagination.current_page <= 1"
          class="px-3 py-1 border border-gray-300 rounded text-sm disabled:opacity-50"
        >
          Anterior
        </button>

        <template v-for="(page, index) in pages" :key="`${page}-${index}`">
          <button
            v-if="page === '...'"
            type="button"
            disabled
            class="px-3 py-1 text-sm text-gray-400"
          >
            ...
          </button>
          <button
            v-else
            type="button"
            @click="goToPage(page)"
            :class="[
              'px-3 py-1 border rounded text-sm',
              page === pagination.current_page
                ? 'bg-itcha-yellow text-gray-800 border-itcha-yellow'
                : 'border-gray-300 hover:bg-gray-50',
            ]"
          >
            {{ page }}
          </button>
        </template>

        <button
          type="button"
          @click="goToPage(pagination.current_page + 1)"
          :disabled="pagination.current_page >= pagination.last_page"
          class="px-3 py-1 border border-gray-300 rounded text-sm disabled:opacity-50"
        >
          Siguiente
        </button>
      </div>
    </div>
  </div>
</template>
