import { defineStore } from 'pinia'
import api from '../services/api'

interface UsuarioSesion {
  id_usuario: number
  nombres: string
  apellidos: string
  usuario: string
  correo: string
  estado: string
  id_sucursal: number | null
  rol: string
  permisos: string[]
}

export const useSessionStore = defineStore('session', {
  state: () => ({
    token: localStorage.getItem('inventia_token'),
    usuario: null as UsuarioSesion | null,
  }),
  actions: {
    async login(usuario: string, password: string) {
      const { data } = await api.post('/auth/login', { usuario, password })
      this.setToken(data.token)
      this.usuario = data.usuario
    },
    async me() {
      const { data } = await api.get('/auth/me')
      this.usuario = data.data ?? data
    },
    async logout() {
      try {
        await api.post('/auth/logout')
      } finally {
        this.clear()
      }
    },
    setToken(token: string) {
      this.token = token
      localStorage.setItem('inventia_token', token)
    },
    clear() {
      this.token = null
      this.usuario = null
      localStorage.removeItem('inventia_token')
    },
  },
})
