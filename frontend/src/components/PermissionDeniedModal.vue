<template>
  <v-dialog v-model="show" max-width="460" persistent transition="dialog-bottom-transition">
    <v-card rounded="xl" elevation="24" class="overflow-hidden">
      <!-- Banner superior -->
      <div class="permission-banner d-flex align-center justify-center pa-6">
        <div class="lock-circle">
          <v-icon size="40" color="white">mdi-lock-alert-outline</v-icon>
        </div>
      </div>

      <div class="pa-6 text-center">
        <h2 class="text-h5 font-weight-bold mb-2" style="color:var(--psicol-text);letter-spacing:-0.5px;">
          Acceso restringido
        </h2>
        <p class="text-body-2 mb-4" style="color:var(--psicol-body);">
          {{ message || 'No tienes permiso para realizar esta acción.' }}
        </p>

        <div v-if="missingPermission" class="permission-detail mb-4">
          <div class="text-caption mb-1" style="color:var(--psicol-muted);">Permiso requerido:</div>
          <code class="font-mono" style="background:var(--psicol-bg);padding:6px 12px;border-radius:6px;color:var(--psicol-blue-800);font-size:12px;">
            {{ missingPermission }}
          </code>
        </div>

        <div v-if="userRole" class="text-caption mb-4" style="color:var(--psicol-muted);">
          Tu rol actual: <strong style="color:var(--psicol-text);text-transform:capitalize;">{{ userRole }}</strong>
        </div>

        <v-alert
          v-if="suggestion"
          density="compact"
          variant="tonal"
          color="info"
          icon="mdi-information-outline"
          class="text-start mb-4"
        >
          <div class="text-caption">{{ suggestion }}</div>
        </v-alert>

        <div class="d-flex justify-center" style="gap:8px;">
          <v-btn variant="outlined" @click="goBack" class="text-none">
            <v-icon start>mdi-arrow-left</v-icon>Volver
          </v-btn>
          <v-btn color="primary" @click="show = false" class="text-none">
            Entendido
          </v-btn>
        </div>
      </div>
    </v-card>
  </v-dialog>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const show = ref(false)
const message = ref('')
const missingPermission = ref('')
const router = useRouter()
const auth = useAuthStore()

const userRole = computed(() => {
  const roles = auth.user?.roles || []
  if (roles.includes('admin')) return 'Administrador'
  if (roles.includes('agent')) return 'Agente'
  if (roles.includes('user')) return 'Usuario'
  return null
})

const suggestion = computed(() => {
  if (!userRole.value) return null
  if (userRole.value === 'Administrador') return 'Como admin, deberías poder acceder. Verifica que el rol esté correctamente sincronizado.'
  if (userRole.value === 'Agente') return 'Solo los administradores pueden acceder a esta sección. Contacta a un admin si necesitas más permisos.'
  return 'Solo administradores y agentes pueden realizar esta acción. Solicita los permisos necesarios a tu administrador.'
})

function open ({ message: msg, permission } = {}) {
  message.value = msg || 'No tienes permiso para realizar esta acción.'
  missingPermission.value = permission || ''
  show.value = true
}

function goBack () {
  show.value = false
  if (window.history.length > 1) router.back()
  else router.push({ name: 'dashboard' })
}

function handler (event) { open(event.detail || {}) }
onMounted(() => window.addEventListener('permission:denied', handler))
onBeforeUnmount(() => window.removeEventListener('permission:denied', handler))
</script>

<style scoped>
.permission-banner {
  background: linear-gradient(135deg, #E53E3E 0%, #C43030 100%);
  height: 130px;
  position: relative;
  overflow: hidden;
}
.permission-banner::before,
.permission-banner::after {
  content: '';
  position: absolute;
  border-radius: 50%;
  background: rgba(255,255,255,0.08);
}
.permission-banner::before {
  width: 200px; height: 200px;
  top: -80px; left: -50px;
}
.permission-banner::after {
  width: 140px; height: 140px;
  bottom: -60px; right: -30px;
}
.lock-circle {
  width: 76px; height: 76px;
  border-radius: 50%;
  background: rgba(255,255,255,0.18);
  display: flex; align-items: center; justify-content: center;
  position: relative;
  z-index: 1;
  border: 2px solid rgba(255,255,255,0.3);
  box-shadow: 0 8px 24px rgba(0,0,0,0.15);
  animation: shake 0.5s ease;
}
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-4px); }
  75% { transform: translateX(4px); }
}
.permission-detail {
  background: var(--psicol-bg);
  border: 1px dashed var(--psicol-border);
  padding: 12px;
  border-radius: 10px;
}
</style>
