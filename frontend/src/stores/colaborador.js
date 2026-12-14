import { defineStore } from 'pinia'
import api from '@/services/api'

export const useColaboradorStore = defineStore('colaborador', {
  state: () => ({
    colaboradores: [],
    colaborador: null,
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
        const response = await api.get('/colaboradores', { params })
        const resource = response.data.data
        const meta = response.data.meta || resource?.meta
        this.colaboradores = resource?.data || resource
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
        const response = await api.get(`/colaboradores/${id}`)
        this.colaborador = response.data.data
        return this.colaborador
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },

    async store(data) {
      this.loading = true
      try {
        const response = await api.post('/colaboradores', data)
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
        const response = await api.put(`/colaboradores/${id}`, data)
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
        const response = await api.delete(`/colaboradores/${id}`)
        this.colaboradores = this.colaboradores.filter(c => c.id !== id)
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
        const response = await api.post(`/colaboradores/${id}/activate`)
        return response.data
      } catch (error) {
        throw error.response?.data || { message: 'Error' }
      } finally {
        this.loading = false
      }
    },
  },
})
