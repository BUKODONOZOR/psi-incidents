import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/login', name: 'login', component: () => import('../views/LoginView.vue'), meta: { guest: true } },
  {
    path: '/',
    component: () => import('../layouts/AppShell.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '',                  name: 'dashboard', component: () => import('../views/DashboardView.vue') },
      { path: 'incidents',         name: 'incidents.index', component: () => import('../views/IncidentsListView.vue'), meta: { permission: 'incidents.view' } },
      { path: 'incidents/new',     name: 'incidents.create', component: () => import('../views/IncidentFormView.vue'), meta: { permission: 'incidents.create' } },
      { path: 'incidents/:id',     name: 'incidents.show', component: () => import('../views/IncidentDetailView.vue'), props: true, meta: { permission: 'incidents.view' } },
      { path: 'incidents/:id/edit',name: 'incidents.edit', component: () => import('../views/IncidentFormView.vue'), props: true, meta: { permission: 'incidents.update' } },
      { path: 'users',             name: 'users.index', component: () => import('../views/UsersView.vue'), meta: { permission: 'users.view' } },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to, from) => {
  const auth = useAuthStore()
  auth.init()

  if (to.meta.requiresAuth && !auth.isAuthenticated) return { name: 'login' }
  if (to.meta.guest && auth.isAuthenticated) return { name: 'dashboard' }

  // Permission guard a nivel ruta
  if (to.meta.permission && auth.isAuthenticated && !auth.can(to.meta.permission)) {
    // Disparar el modal global de "sin permiso"
    setTimeout(() => {
      window.dispatchEvent(new CustomEvent('permission:denied', {
        detail: {
          message: `No tienes permiso para acceder a "${to.name}".`,
          permission: to.meta.permission,
        }
      }))
    }, 50)
    // Redirigir al dashboard si vino de afuera, o quedarse donde estaba
    return from.name ? false : { name: 'dashboard' }
  }

  return true
})

export default router
