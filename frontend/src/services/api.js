import axios from 'axios'
import router from '../router'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
  withCredentials: false,
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('psicol_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (res) => res,
  (err) => {
    const status = err?.response?.status
    if (status === 401) {
      localStorage.removeItem('psicol_token')
      localStorage.removeItem('psicol_user')
      if (router.currentRoute.value.name !== 'login') {
        router.push({ name: 'login' })
      }
    }
    if (status === 403) {
      const message = err?.response?.data?.message
      const permission = err?.response?.data?.required_permission
      window.dispatchEvent(new CustomEvent('permission:denied', {
        detail: { message, permission }
      }))
    }
    return Promise.reject(err)
  }
)

export default api
