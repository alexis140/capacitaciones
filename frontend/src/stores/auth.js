import { defineStore } from 'pinia'
import api from '@/services/api'
import router from '@/router'

const getStoredUser = () => {
  try {
    return JSON.parse(localStorage.getItem('user') || 'null')
  } catch {
    localStorage.removeItem('user')
    localStorage.removeItem('token')
    return null
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: getStoredUser(),
    token: localStorage.getItem('token') || null,
    sessionChecked: false,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    isAdmin: (state) => state.user?.rol === 'admin',
    nombreUsuario: (state) => state.user?.name || 'Usuario',
  },

  actions: {
    clearSession() {
      this.token = null
      this.user = null
      this.sessionChecked = false
      localStorage.removeItem('token')
      localStorage.removeItem('user')
    },

    async login(email, password) {
      this.loading = true
      try {
        const response = await api.post('/login', { email, password })
        if (response.data.success) {
          this.token = response.data.data.token
          this.user = response.data.data.user
          this.sessionChecked = true
          localStorage.setItem('token', this.token)
          localStorage.setItem('user', JSON.stringify(this.user))
          router.push(response.data.data.redirect)
        }
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error de conexión' }
      } finally {
        this.loading = false
      }
    },

    async logout() {
      this.loading = true
      try {
        await api.post('/logout')
      } catch (error) {
        console.error('Error al cerrar sesión:', error)
      } finally {
        this.clearSession()
        this.loading = false
        router.push('/login')
      }
    },

    async fetchUser() {
      if (!this.token) return null
      this.loading = true
      try {
        const response = await api.get('/user')
        if (response.data.success) {
          this.user = response.data.data
          this.sessionChecked = true
          localStorage.setItem('user', JSON.stringify(this.user))
        }
        return this.user
      } catch (error) {
        this.clearSession()
        return null
      } finally {
        this.loading = false
      }
    },
  },
})

if (typeof window !== 'undefined') {
  window.addEventListener('auth:expired', () => {
    useAuthStore().clearSession()
    router.replace('/login')
  })
}
