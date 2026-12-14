import { defineStore } from 'pinia'
import api from '@/services/api'

export const useInscripcionStore = defineStore('inscripcion', {
  state: () => ({
    inscripciones: [],
    loading: false,
    pagination: {
      current_page: 1,
      per_page: 15,
      total: 0,
      last_page: 0,
    },
  }),

  actions: {
    async fetch(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/inscripciones', { params })
        const resource = response.data.data
        const meta = response.data.meta || resource?.meta
        this.inscripciones = resource?.data || resource
        if (meta) {
          this.pagination = {
            current_page: meta.current_page,
            per_page: meta.per_page,
            total: meta.total,
            last_page: meta.last_page,
          }
        }
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async store(data) {
      this.loading = true
      try {
        const response = await api.post('/inscripciones', data)
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async update(id, data) {
      this.loading = true
      try {
        const response = await api.put(`/inscripciones/${id}`, data)
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async destroy(id) {
      this.loading = true
      try {
        const response = await api.delete(`/inscripciones/${id}`)
        this.inscripciones = this.inscripciones.filter(i => i.id !== id)
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async registrarAsistencia(id, data) {
      this.loading = true
      try {
        const response = await api.post(`/inscripciones/${id}/asistencia`, data)
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },
  },
})
