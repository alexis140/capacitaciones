<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()

const form = ref({
  email: '',
  password: '',
})

const errors = ref({})

const handleSubmit = async () => {
  errors.value = {}

  try {
    await authStore.login(form.value.email, form.value.password)
  } catch (error) {
    if (error.errors) {
      errors.value = error.errors
    } else {
      errors.value = { general: error.message || 'Credenciales incorrectas' }
    }
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-100 p-4">
    <div class="responsive-login-card max-w-md w-full bg-white rounded-lg shadow-xl p-8">
      <div class="text-center mb-6">
        <img src="/itcha-logo.png?v=2" alt="Logo de ITCHA" class="mx-auto mb-4 h-24 w-auto object-contain" />
        <h1 class="text-2xl font-bold text-gray-900">Sistema de Capacitaciones</h1>
        <p class="text-sm text-gray-600 mt-1">Instituto Tecnológico de Chalatenango (ITCHA)</p>
      </div>

      <form @submit.prevent="handleSubmit">
        <div v-if="errors.general" class="mb-4 p-3 bg-red-100 text-red-800 rounded-md text-sm">
          {{ errors.general }}
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Correo electrónico
          </label>
          <input
            v-model="form.email"
            type="email"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow focus:border-transparent"
            placeholder="nombre@itcha.edu.sv"
            required
          />
          <p v-if="errors.email" class="mt-1 text-sm text-red-500">{{ errors.email[0] }}</p>
          <p v-else class="mt-1 text-xs text-gray-500">Ingresa con una cuenta @itcha.edu.sv registrada y activa en el sistema.</p>
        </div>

        <div class="mb-6">
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Contraseña
          </label>
          <input
            v-model="form.password"
            type="password"
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow focus:border-transparent"
            placeholder="Ingrese su contraseña"
            required
          />
          <p v-if="errors.password" class="mt-1 text-sm text-red-500">{{ errors.password[0] }}</p>
        </div>

        <button
          type="submit"
          :disabled="authStore.loading"
          class="w-full bg-itcha-yellow text-gray-800 py-2 px-4 rounded-md font-semibold hover:bg-yellow-400 transition-colors disabled:opacity-50"
        >
          {{ authStore.loading ? 'Iniciando sesión...' : 'Iniciar sesión' }}
        </button>
      </form>

    </div>
  </div>
</template>
