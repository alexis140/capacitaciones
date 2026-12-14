import { defineStore } from 'pinia'
import api from '@/services/api'

export const useNotificacionStore = defineStore('notificacion', {
  state: () => ({
    notificaciones: [],
    noLeidasCount: 0,
    loading: false,
    page: 1,
    hasNextPage: false,
  }),

  actions: {
    async fetch(params = {}) {
      if (this.loading) return
      this.loading = true
      try {
        const response = await api.get('/notificaciones', { params })
        const { data, meta, no_leidas } = response.data
        if (meta.current_page === 1) {
          this.notificaciones = data
        } else {
          const existentes = new Set(this.notificaciones.map(item => item.id))
          this.notificaciones.push(...data.filter(item => !existentes.has(item.id)))
        }
        this.page = meta.current_page
        this.hasNextPage = this.page < meta.last_page
        this.noLeidasCount = no_leidas
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async fetchNoLeidas() {
      try {
        const response = await api.get('/notificaciones/no-leidas', { params: { solo_conteo: true } })
        this.noLeidasCount = response.data.data.no_leidas
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      }
    },

    async marcarLeida(id) {
      try {
        await api.post(`/notificaciones/${id}/leida`)
        const notif = this.notificaciones.find(n => n.id === id)
        if (notif && !notif.leida) {
          notif.leida = true
          notif.leida_at = new Date().toISOString()
          this.noLeidasCount = Math.max(0, this.noLeidasCount - 1)
        }
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      }
    },

    async marcarTodasLeidas() {
      try {
        await api.post('/notificaciones/marcar-todas-leidas')
        this.notificaciones.forEach(n => {
          n.leida = true
          n.leida_at = new Date().toISOString()
        })
        this.noLeidasCount = 0
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      }
    },

  },
})
