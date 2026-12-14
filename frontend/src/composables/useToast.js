import { ref } from 'vue'

const toasts = ref([])

const showToast = (message, type = 'info') => {
  const id = Date.now()
  toasts.value.push({ id, message, type })
  setTimeout(() => {
    toasts.value = toasts.value.filter(t => t.id !== id)
  }, 4000)
}

export function useToast() {
  return { toasts, showToast }
}
