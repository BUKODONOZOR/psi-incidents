import { defineStore } from 'pinia'
import api from '../services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: null,
    loading: false,
    error: null,
  }),
  getters: {
    isAuthenticated: (s) => !!s.token,
    isAdmin: (s) => s.user?.roles?.includes('admin') ?? false,
    isAgent: (s) => s.user?.roles?.includes('agent') ?? false,
    can: (s) => (perm) => s.user?.permissions?.includes(perm) ?? false,
  },
  actions: {
    init() {
      const t = localStorage.getItem('psicol_token')
      const u = localStorage.getItem('psicol_user')
      if (t) this.token = t
      if (u) try { this.user = JSON.parse(u) } catch (_) {}
    },
    async login(email, password) {
      this.loading = true; this.error = null
      try {
        const { data } = await api.post('/login', { email, password })
        this.token = data.token
        this.user  = data.user
        localStorage.setItem('psicol_token', data.token)
        localStorage.setItem('psicol_user',  JSON.stringify(data.user))
        return true
      } catch (e) {
        this.error = e?.response?.data?.message || 'Error de inicio de sesión'
        if (e?.response?.data?.errors) {
          const first = Object.values(e.response.data.errors)[0]
          this.error = Array.isArray(first) ? first[0] : String(first)
        }
        return false
      } finally {
        this.loading = false
      }
    },
    async logout() {
      try { await api.post('/logout') } catch (_) {}
      this.token = null; this.user = null
      localStorage.removeItem('psicol_token')
      localStorage.removeItem('psicol_user')
    },
    async fetchMe() {
      try {
        const { data } = await api.get('/me')
        this.user = data.data || data
        localStorage.setItem('psicol_user', JSON.stringify(this.user))
      } catch (_) {}
    }
  }
})
