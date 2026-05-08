<template>
  <div class="app-shell-bg d-flex" style="min-height:100vh;">

    <!-- ================= SIDEBAR ================= -->
    <v-navigation-drawer
      v-model="drawer"
      :permanent="$vuetify.display.mdAndUp"
      color="surface"
      width="240"
      elevation="0"
      style="border-right:1px solid var(--psicol-border);"
    >
      <!-- Logo -->
      <div class="px-5 py-4" style="border-bottom:1px solid var(--psicol-border);">
        <div class="d-flex align-center" style="gap:10px;">
          <div class="psicol-logo-square">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <circle cx="9" cy="9" r="5" fill="rgba(255,255,255,0.25)"/>
              <circle cx="9" cy="9" r="2.5" fill="#fff"/>
            </svg>
          </div>
          <div>
            <div class="text-subtitle-2 font-weight-bold" style="line-height:1.1;">Psicol</div>
            <div class="text-caption" style="color:var(--psicol-muted);font-size:10px;">Gestión de Incidentes</div>
          </div>
        </div>
      </div>

      <!-- Navegación -->
      <div class="px-2 pb-2 pt-1" style="overflow-y:auto;">
        <div class="sidebar-section-label">Principal</div>
        <v-list density="compact" nav class="pa-0">
          <v-list-item
            :to="{ name: 'dashboard' }"
            prepend-icon="mdi-view-dashboard-outline"
            title="Dashboard"
            class="rounded-lg mb-1"
          />
          <v-list-item
            :to="{ name: 'incidents.index' }"
            prepend-icon="mdi-clipboard-list-outline"
            class="rounded-lg mb-1"
          >
            <v-list-item-title>Incidentes</v-list-item-title>
            <template #append>
              <v-chip v-if="openCount" size="x-small" color="warning" variant="flat" class="font-weight-bold">
                {{ openCount }}
              </v-chip>
            </template>
          </v-list-item>
        </v-list>

        <div class="sidebar-section-label">Gestión</div>
        <v-list density="compact" nav class="pa-0">
          <v-list-item
            v-if="auth.can('incidents.create')"
            :to="{ name: 'incidents.create' }"
            prepend-icon="mdi-plus-circle-outline"
            title="Nuevo incidente"
            class="rounded-lg mb-1"
          />
          <v-list-item
            prepend-icon="mdi-magnify"
            title="Búsqueda avanzada"
            class="rounded-lg mb-1"
            @click="openCmdK"
          >
            <template #append>
              <span class="text-caption font-mono" style="color:var(--psicol-muted);">⌘K</span>
            </template>
          </v-list-item>
        </v-list>

        <div v-if="auth.can('users.view')" class="sidebar-section-label">Admin</div>
        <v-list v-if="auth.can('users.view')" density="compact" nav class="pa-0">
          <v-list-item
            :to="{ name: 'users.index' }"
            prepend-icon="mdi-account-group-outline"
            title="Usuarios"
            class="rounded-lg mb-1"
          />
        </v-list>
      </div>

      <!-- Footer con usuario -->
      <template #append>
        <div class="pa-3" style="border-top:1px solid var(--psicol-border);">
          <v-menu location="top end" offset="8">
            <template #activator="{ props }">
              <div v-bind="props" class="d-flex align-center pa-2 rounded-lg" style="cursor:pointer;gap:10px;" @mouseover="$event.currentTarget.style.background='var(--psicol-bg)'" @mouseleave="$event.currentTarget.style.background='transparent'">
                <v-avatar size="30" color="primary">
                  <span class="text-white font-weight-bold" style="font-size:11px;">{{ initials }}</span>
                </v-avatar>
                <div class="flex-grow-1" style="min-width:0;">
                  <div class="text-caption font-weight-medium text-truncate" style="color:var(--psicol-text);font-size:12px;">
                    {{ auth.user?.name }}
                  </div>
                  <div class="text-caption" style="color:var(--psicol-muted);font-size:10px;text-transform:capitalize;">
                    {{ primaryRole }}
                  </div>
                </div>
                <v-icon size="14" color="grey">mdi-dots-vertical</v-icon>
              </div>
            </template>
            <v-list density="compact" min-width="200">
              <v-list-item disabled>
                <v-list-item-title class="text-caption">{{ auth.user?.email }}</v-list-item-title>
              </v-list-item>
              <v-divider />
              <v-list-item @click="toggleTheme" :prepend-icon="isDark ? 'mdi-weather-sunny' : 'mdi-weather-night'">
                <v-list-item-title>{{ isDark ? 'Modo claro' : 'Modo oscuro' }}</v-list-item-title>
              </v-list-item>
              <v-list-item @click="showShortcuts = true" prepend-icon="mdi-keyboard-outline">
                <v-list-item-title>Atajos de teclado</v-list-item-title>
                <template #append>
                  <span class="text-caption font-mono" style="color:var(--psicol-muted);">?</span>
                </template>
              </v-list-item>
              <v-divider />
              <v-list-item @click="logout" prepend-icon="mdi-logout">
                <v-list-item-title>Cerrar sesión</v-list-item-title>
              </v-list-item>
            </v-list>
          </v-menu>
        </div>
      </template>
    </v-navigation-drawer>

    <!-- ================= MAIN ================= -->
    <div class="flex-grow-1 d-flex flex-column" style="min-width:0;">

      <!-- Topbar -->
      <div class="d-flex align-center px-4 px-md-6" style="height:60px;background:#fff;border-bottom:1px solid var(--psicol-border);gap:12px;">
        <v-app-bar-nav-icon @click="drawer = !drawer" class="d-md-none" />

        <div class="text-subtitle-1 font-weight-bold" style="color:var(--psicol-text);">{{ pageTitle }}</div>

        <v-spacer />

        <!-- Cmd+K trigger visible -->
        <v-btn
          variant="outlined"
          size="small"
          @click="openCmdK"
          class="d-none d-sm-flex"
          style="border-color:var(--psicol-border);color:var(--psicol-muted);background:var(--psicol-bg);"
        >
          <v-icon size="16" start>mdi-magnify</v-icon>
          Buscar...
          <span class="ms-3 font-mono text-caption" style="background:#fff;border:1px solid var(--psicol-border);padding:1px 6px;border-radius:4px;">⌘K</span>
        </v-btn>

        <!-- Live -->
        <v-chip v-if="liveConnected" size="small" variant="tonal" color="success" class="d-none d-md-flex">
          <span class="live-pulse" /> En vivo
        </v-chip>

        <!-- Notificaciones -->
        <v-btn icon size="small" variant="text">
          <v-badge v-if="recentEvents.length" :content="recentEvents.length" color="warning" dot offset-x="2" offset-y="2">
            <v-icon>mdi-bell-outline</v-icon>
          </v-badge>
          <v-icon v-else>mdi-bell-outline</v-icon>
        </v-btn>

        <v-btn
          v-if="auth.can('incidents.create')"
          color="primary"
          :to="{ name: 'incidents.create' }"
          class="text-none"
          prepend-icon="mdi-plus"
        >
          Nuevo
        </v-btn>
      </div>

      <v-main>
        <v-container fluid class="pa-4 pa-md-6">
          <router-view />
        </v-container>
      </v-main>
    </div>

    <!-- ============ Command Palette (⌘K) ============ -->
    <v-dialog v-model="cmdkOpen" max-width="560" transition="fade-transition">
      <v-card rounded="xl" elevation="24">
        <div class="pa-3" style="border-bottom:1px solid var(--psicol-border);">
          <v-text-field
            ref="cmdkInput"
            v-model="cmdkQuery"
            placeholder="Buscar página, acción o incidente..."
            prepend-inner-icon="mdi-magnify"
            variant="plain"
            hide-details
            density="comfortable"
            autofocus
            @keydown.enter="executeFirstResult"
            @keydown.esc="cmdkOpen = false"
          />
        </div>
        <v-list density="comfortable" max-height="400" style="overflow-y:auto;">
          <v-list-subheader>Navegación</v-list-subheader>
          <v-list-item
            v-for="cmd in filteredCommands"
            :key="cmd.id"
            @click="runCommand(cmd)"
            :prepend-icon="cmd.icon"
          >
            <v-list-item-title>{{ cmd.label }}</v-list-item-title>
            <v-list-item-subtitle v-if="cmd.hint">{{ cmd.hint }}</v-list-item-subtitle>
          </v-list-item>
          <v-list-item v-if="!filteredCommands.length" disabled>
            <v-list-item-title style="color:var(--psicol-muted);">Sin resultados</v-list-item-title>
          </v-list-item>
        </v-list>
        <div class="pa-2 d-flex align-center" style="border-top:1px solid var(--psicol-border);background:var(--psicol-bg);font-size:11px;color:var(--psicol-muted);gap:14px;">
          <span><kbd class="font-mono">↑↓</kbd> navegar</span>
          <span><kbd class="font-mono">↵</kbd> abrir</span>
          <span><kbd class="font-mono">esc</kbd> cerrar</span>
        </div>
      </v-card>
    </v-dialog>

    <!-- ============ Shortcuts modal ============ -->
    <v-dialog v-model="showShortcuts" max-width="500">
      <v-card rounded="xl" class="pa-5">
        <h3 class="text-h6 font-weight-bold mb-1">Atajos de teclado</h3>
        <p class="text-caption mb-4" style="color:var(--psicol-muted);">Productividad estilo SaaS pro.</p>
        <div v-for="(s, i) in shortcuts" :key="i" class="d-flex justify-space-between py-2" style="border-bottom:1px solid var(--psicol-border-soft);">
          <span style="color:var(--psicol-body);">{{ s.action }}</span>
          <span>
            <kbd v-for="k in s.keys" :key="k" class="font-mono mx-1" style="background:var(--psicol-bg);border:1px solid var(--psicol-border);padding:2px 8px;border-radius:4px;font-size:11px;">{{ k }}</kbd>
          </span>
        </div>
      </v-card>
    </v-dialog>

    <!-- Snackbar live updates -->
    <v-snackbar v-model="snack.show" :color="snack.color" location="bottom right" :timeout="3500">
      <v-icon start>{{ snack.icon }}</v-icon>{{ snack.text }}
    </v-snackbar>

    <!-- Modal global de permisos -->
    <PermissionDeniedModal />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, reactive, nextTick, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useTheme } from 'vuetify'
import { useAuthStore } from '../stores/auth'
import { initEcho } from '../services/echo'
import api from '../services/api'
import PermissionDeniedModal from '../components/PermissionDeniedModal.vue'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const theme = useTheme()

const drawer = ref(true)
const liveConnected = ref(false)
const cmdkOpen = ref(false)
const cmdkQuery = ref('')
const cmdkInput = ref(null)
const showShortcuts = ref(false)
const recentEvents = ref([])
const openCount = ref(0)
const snack = reactive({ show: false, color: 'primary', text: '', icon: 'mdi-information' })

const initials = computed(() => (auth.user?.name || '?').split(' ').map(s => s[0]).slice(0,2).join('').toUpperCase())
const primaryRole = computed(() => {
  const roles = auth.user?.roles || []
  if (roles.includes('admin')) return 'Administrador'
  if (roles.includes('agent')) return 'Agente'
  return 'Usuario'
})

const pageTitles = {
  dashboard: 'Dashboard',
  'incidents.index': 'Incidentes',
  'incidents.show': 'Detalle de incidente',
  'incidents.create': 'Nuevo incidente',
  'incidents.edit': 'Editar incidente',
}
const pageTitle = computed(() => pageTitles[route.name] || 'Psicol')

const isDark = computed(() => theme.global.current.value.dark)
function toggleTheme () {
  theme.global.name.value = isDark.value ? 'psicolLight' : 'psicolDark'
  localStorage.setItem('psicol_theme', theme.global.name.value)
}

const commands = computed(() => [
  { id: 'go-dashboard', label: 'Ir a Dashboard', icon: 'mdi-view-dashboard-outline', hint: 'Vista general', action: () => router.push({ name: 'dashboard' }) },
  { id: 'go-incidents', label: 'Ver todos los incidentes', icon: 'mdi-clipboard-list-outline', hint: 'Listado completo', action: () => router.push({ name: 'incidents.index' }) },
  ...(auth.can('incidents.create') ? [{ id: 'new', label: 'Nuevo incidente', icon: 'mdi-plus-circle-outline', hint: 'Crear caso', action: () => router.push({ name: 'incidents.create' }) }] : []),
  ...(auth.can('users.view') ? [{ id: 'go-users', label: 'Gestión de usuarios', icon: 'mdi-account-group-outline', hint: 'Administrar roles y permisos', action: () => router.push({ name: 'users.index' }) }] : []),
  { id: 'theme', label: isDark.value ? 'Activar modo claro' : 'Activar modo oscuro', icon: isDark.value ? 'mdi-weather-sunny' : 'mdi-weather-night', action: toggleTheme },
  { id: 'shortcuts', label: 'Ver atajos de teclado', icon: 'mdi-keyboard-outline', action: () => { showShortcuts.value = true; cmdkOpen.value = false } },
  { id: 'logout', label: 'Cerrar sesión', icon: 'mdi-logout', action: logout },
])

const filteredCommands = computed(() => {
  const q = cmdkQuery.value.trim().toLowerCase()
  if (!q) return commands.value
  return commands.value.filter(c => c.label.toLowerCase().includes(q) || c.hint?.toLowerCase().includes(q))
})

const shortcuts = [
  { action: 'Abrir paleta de comandos', keys: ['⌘', 'K'] },
  { action: 'Buscar / saltar', keys: ['/'] },
  { action: 'Nuevo incidente', keys: ['n'] },
  { action: 'Ir a Dashboard', keys: ['g', 'd'] },
  { action: 'Ir a Incidentes', keys: ['g', 'i'] },
  { action: 'Ver atajos', keys: ['?'] },
  { action: 'Cerrar diálogos', keys: ['esc'] },
]

async function runCommand (cmd) {
  cmdkOpen.value = false
  cmdkQuery.value = ''
  await cmd.action()
}
function executeFirstResult () {
  if (filteredCommands.value[0]) runCommand(filteredCommands.value[0])
}
function openCmdK () {
  cmdkOpen.value = true
  nextTick(() => cmdkInput.value?.focus?.())
}

let gPressed = false; let gTimeout = null
function onKeydown (e) {
  // Si está en un input, ignorar (excepto Cmd+K que va siempre)
  const inField = ['INPUT', 'TEXTAREA'].includes(e.target.tagName) || e.target.isContentEditable
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault(); openCmdK(); return
  }
  if (inField) return
  if (e.key === '/' && !cmdkOpen.value) { e.preventDefault(); openCmdK(); return }
  if (e.key === '?' && !showShortcuts.value) { showShortcuts.value = true; return }
  if (e.key === 'n' && auth.can('incidents.create')) { router.push({ name: 'incidents.create' }); return }
  if (e.key === 'g') {
    gPressed = true
    clearTimeout(gTimeout)
    gTimeout = setTimeout(() => gPressed = false, 700)
    return
  }
  if (gPressed && e.key === 'd') { router.push({ name: 'dashboard' }); gPressed = false }
  if (gPressed && e.key === 'i') { router.push({ name: 'incidents.index' }); gPressed = false }
}

let echo = null

onMounted(async () => {
  // Restaurar tema
  const savedTheme = localStorage.getItem('psicol_theme')
  if (savedTheme) theme.global.name.value = savedTheme

  // Siempre refrescar el usuario en cada carga para tener permisos actualizados
  await auth.fetchMe()

  // Cargar contador de abiertos
  try {
    const { data } = await api.get('/dashboard')
    openCount.value = data.by_status?.open || 0
  } catch (_) {}

  // Listeners globales
  window.addEventListener('keydown', onKeydown)

  // WebSockets
  echo = initEcho()
  if (echo) {
    try {
      const ch = echo.channel('incidents')
      ch.listen('.incident.changed', (e) => {
        liveConnected.value = true
        snack.text  = `Incidente #${e.incident.id} ${e.action === 'created' ? 'creado' : e.action === 'updated' ? 'actualizado' : 'eliminado'}`
        snack.color = e.action === 'deleted' ? 'error' : (e.action === 'created' ? 'success' : 'primary')
        snack.icon  = e.action === 'deleted' ? 'mdi-delete' : (e.action === 'created' ? 'mdi-plus-circle' : 'mdi-pencil')
        snack.show  = true
        recentEvents.value.unshift(e)
        if (recentEvents.value.length > 5) recentEvents.value.pop()
        window.dispatchEvent(new CustomEvent('incident:changed', { detail: e }))
      })
      echo.connector.pusher.connection.bind('connected', () => { liveConnected.value = true })
      echo.connector.pusher.connection.bind('disconnected', () => { liveConnected.value = false })
    } catch (e) { console.warn(e) }
  }
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  if (echo) try { echo.leave('incidents') } catch (_) {}
})

async function logout () {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>
