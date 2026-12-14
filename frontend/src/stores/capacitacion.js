import { defineStore } from 'pinia'
import api from '@/services/api'

export const useCapacitacionStore = defineStore('capacitacion', {
  state: () => ({
    capacitaciones: [],
    capacitacion: null,
    loading: false,
    pagination: {
      current_page: 1,
      per_page: 15,
      total: 0,
      last_page: 0,
    },
    estados: ['faltante', 'en_espera', 'en_proceso', 'completo'],
    catalogos: {
      categorias: [],
      tipos_formacion: [],
      especialidades: [],
      instructores: [],
      instituciones: [],
      modalidades: [],
    },
  }),

  actions: {
    async fetch(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/capacitaciones', { params })
        const resource = response.data.data
        const meta = response.data.meta || resource?.meta
        this.capacitaciones = resource?.data || resource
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

    async show(id) {
      this.loading = true
      try {
        const response = await api.get(`/capacitaciones/${id}`)
        this.capacitacion = response.data.data
        return this.capacitacion
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async store(data) {
      this.loading = true
      try {
        const response = await api.post('/capacitaciones', data)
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
        const response = await api.put(`/capacitaciones/${id}`, data)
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
        const response = await api.delete(`/capacitaciones/${id}`)
        this.capacitaciones = this.capacitaciones.filter(c => c.id !== id)
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async activate(id) {
      this.loading = true
      try {
        const response = await api.post(`/capacitaciones/${id}/activate`)
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async fetchCatalogos() {
      this.loading = true
      try {
        const response = await api.get('/catalogos/capacitacion')
        this.catalogos = response.data.data
        return this.catalogos
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },
  },
})
