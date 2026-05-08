<template>
  <div>
    <!-- Header -->
    <div class="d-flex flex-wrap align-center justify-space-between mb-4">
      <div>
        <h1 class="text-h4 font-weight-bold mb-1" style="color:var(--psicol-text);letter-spacing:-1px;">
          Gestión de usuarios
        </h1>
        <p class="text-body-2 ma-0" style="color:var(--psicol-muted);">
          Administra usuarios, roles y permisos granulares
        </p>
      </div>
      <v-btn v-if="auth.can('users.create')" color="primary" @click="openCreate" prepend-icon="mdi-account-plus" class="text-none">
        Nuevo usuario
      </v-btn>
    </div>

    <!-- Stats rápidos -->
    <v-row dense class="mb-2">
      <v-col cols="12" sm="4">
        <div class="metric-card">
          <div class="metric-icon icon-bg-blue">
            <v-icon size="18">mdi-account-group-outline</v-icon>
          </div>
          <div class="metric-label">Usuarios totales</div>
          <div class="metric-value">{{ users.length }}</div>
          <div class="metric-sub" style="color:var(--psicol-muted);">Activos en el sistema</div>
        </div>
      </v-col>
      <v-col cols="12" sm="4">
        <div class="metric-card">
          <div class="metric-icon icon-bg-orange">
            <v-icon size="18">mdi-shield-account-outline</v-icon>
          </div>
          <div class="metric-label">Administradores</div>
          <div class="metric-value">{{ countByRole('admin') }}</div>
          <div class="metric-sub" style="color:var(--psicol-muted);">Con acceso total</div>
        </div>
      </v-col>
      <v-col cols="12" sm="4">
        <div class="metric-card">
          <div class="metric-icon icon-bg-green">
            <v-icon size="18">mdi-account-tie-outline</v-icon>
          </div>
          <div class="metric-label">Agentes</div>
          <div class="metric-value">{{ countByRole('agent') }}</div>
          <div class="metric-sub" style="color:var(--psicol-muted);">Atienden incidentes</div>
        </div>
      </v-col>
    </v-row>

    <!-- Tabla -->
    <v-card elevation="0" class="mt-4" style="border:1px solid var(--psicol-border);overflow:hidden;">
      <v-data-table
        :headers="headers"
        :items="users"
        :loading="loading"
        :items-per-page="15"
        density="comfortable"
        hover
      >
        <template #[`item.user`]="{ item }">
          <div class="d-flex align-center" style="gap:10px;">
            <span class="mini-av" :style="`background:${avatarColor(item.name)};width:32px;height:32px;font-size:11px;`">
              {{ initials(item.name) }}
            </span>
            <div>
              <div class="font-weight-medium" style="font-size:13px;">{{ item.name }}</div>
              <div class="text-caption" style="color:var(--psicol-muted);">{{ item.email }}</div>
            </div>
          </div>
        </template>
        <template #[`item.roles`]="{ item }">
          <v-chip v-for="r in item.roles" :key="r" size="small" :color="roleColor(r)" variant="tonal" class="me-1 text-capitalize font-weight-bold">
            {{ roleLabel(r) }}
          </v-chip>
        </template>
        <template #[`item.permissions`]="{ item }">
          <v-chip size="small" variant="outlined" :color="(item.permissions?.length ?? 0) > 0 ? 'primary' : 'default'">
            <v-icon size="14" start>mdi-key-variant</v-icon>
            {{ item.permissions?.length || 0 }} permiso(s)
          </v-chip>
        </template>
        <template #[`item.actions`]="{ item }">
          <v-btn
            v-if="auth.can('users.manage_permissions')"
            icon="mdi-shield-key-outline"
            size="x-small"
            variant="text"
            color="primary"
            @click="openPermissions(item)"
          >
            <v-icon>mdi-shield-key-outline</v-icon>
            <v-tooltip activator="parent">Editar permisos granulares</v-tooltip>
          </v-btn>
          <v-btn
            v-if="auth.can('users.update')"
            icon="mdi-pencil-outline"
            size="x-small"
            variant="text"
            @click="openEdit(item)"
          >
            <v-icon>mdi-pencil-outline</v-icon>
            <v-tooltip activator="parent">Editar usuario</v-tooltip>
          </v-btn>
          <v-btn
            v-if="auth.can('users.delete') && item.id !== auth.user?.id"
            icon="mdi-delete-outline"
            size="x-small"
            variant="text"
            color="error"
            @click="askDelete(item)"
          >
            <v-icon>mdi-delete-outline</v-icon>
            <v-tooltip activator="parent">Eliminar</v-tooltip>
          </v-btn>
        </template>
      </v-data-table>
    </v-card>

    <!-- ========== Diálogo crear/editar ========== -->
    <v-dialog v-model="formDialog" max-width="500">
      <v-card rounded="xl" class="pa-2">
        <v-card-title class="d-flex align-center">
          <v-icon class="me-2" color="primary">{{ form.id ? 'mdi-account-edit-outline' : 'mdi-account-plus-outline' }}</v-icon>
          {{ form.id ? 'Editar usuario' : 'Nuevo usuario' }}
        </v-card-title>
        <v-card-text>
          <v-alert v-if="formError" type="error" variant="tonal" class="mb-3" closable @click:close="formError = null">
            {{ formError }}
          </v-alert>
          <v-form ref="formRef" v-model="formValid">
            <v-text-field v-model="form.name" label="Nombre completo" :rules="[v => !!v || 'Requerido']" />
            <v-text-field v-model="form.email" label="Correo" type="email" :rules="[v => !!v || 'Requerido', v => /.+@.+\..+/.test(v) || 'Correo inválido']" />
            <v-text-field
              v-model="form.password"
              :label="form.id ? 'Nueva contraseña (dejar vacío para mantener)' : 'Contraseña'"
              type="password"
              :rules="form.id ? [] : [v => !!v || 'Requerido', v => v?.length >= 6 || 'Mínimo 6']"
            />
            <v-select
              v-model="form.role"
              :items="roleOptions"
              label="Rol"
              prepend-inner-icon="mdi-shield-account-outline"
              :rules="[v => !!v || 'Requerido']"
            />
            <v-alert v-if="form.role" density="compact" variant="tonal" :color="roleColor(form.role)" class="mt-2">
              <div class="text-caption font-weight-medium mb-1">Permisos automáticos del rol:</div>
              <div class="d-flex flex-wrap" style="gap:4px;">
                <v-chip v-for="p in rolePermissions[form.role] || []" :key="p" size="x-small" :color="roleColor(form.role)" variant="flat">
                  {{ p }}
                </v-chip>
              </div>
            </v-alert>
          </v-form>
        </v-card-text>
        <v-card-actions class="px-5 pb-4">
          <v-spacer />
          <v-btn variant="text" @click="formDialog = false" class="text-none">Cancelar</v-btn>
          <v-btn color="primary" :loading="saving" :disabled="!formValid" @click="saveForm" class="text-none">
            {{ form.id ? 'Guardar cambios' : 'Crear usuario' }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- ========== Diálogo permisos granulares ========== -->
    <v-dialog v-model="permissionsDialog" max-width="640">
      <v-card rounded="xl" class="overflow-hidden">
        <div class="permissions-banner pa-5 text-white">
          <div class="d-flex align-center" style="gap:12px;">
            <div class="permissions-icon">
              <v-icon size="24" color="white">mdi-shield-key</v-icon>
            </div>
            <div>
              <h3 class="text-h6 font-weight-bold">Permisos granulares</h3>
              <p class="text-caption ma-0" style="opacity:.85;">{{ permTarget?.name }} · {{ permTarget?.email }}</p>
            </div>
          </div>
        </div>

        <v-card-text class="pa-5">
          <v-alert density="compact" variant="tonal" color="info" icon="mdi-lightbulb-outline" class="mb-4">
            <div class="text-caption">
              Estos permisos <strong>se aplican en tiempo real</strong> y se suman a los del rol del usuario. La caché de permisos se invalida automáticamente.
            </div>
          </v-alert>

          <div v-for="(perms, group) in groupedPermissions" :key="group" class="mb-4">
            <div class="d-flex align-center mb-2">
              <v-icon size="16" :color="groupColor(group)" class="me-2">{{ groupIcon(group) }}</v-icon>
              <span class="text-subtitle-2 font-weight-bold text-capitalize">{{ group }}</span>
              <v-chip size="x-small" variant="tonal" class="ms-2">
                {{ perms.filter(p => permSelected.includes(p.name)).length }} / {{ perms.length }}
              </v-chip>
            </div>
            <div class="d-flex flex-wrap" style="gap:6px;">
              <v-chip
                v-for="p in perms"
                :key="p.id"
                size="small"
                :color="permSelected.includes(p.name) ? 'primary' : 'default'"
                :variant="permSelected.includes(p.name) ? 'flat' : 'outlined'"
                @click="togglePerm(p.name)"
                style="cursor:pointer;"
              >
                <v-icon start size="14">{{ permSelected.includes(p.name) ? 'mdi-check' : 'mdi-plus' }}</v-icon>
                {{ p.name }}
              </v-chip>
            </div>
          </div>
        </v-card-text>

        <v-card-actions class="px-5 pb-4" style="border-top:1px solid var(--psicol-border);">
          <span class="text-caption" style="color:var(--psicol-muted);">
            <strong>{{ permSelected.length }}</strong> permiso(s) directos
          </span>
          <v-spacer />
          <v-btn variant="text" @click="permissionsDialog = false" class="text-none">Cancelar</v-btn>
          <v-btn color="primary" :loading="savingPerms" @click="saveGranularPermissions" class="text-none">
            <v-icon start>mdi-content-save-outline</v-icon>Aplicar cambios
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Eliminar -->
    <v-dialog v-model="deleteDialog" max-width="420">
      <v-card class="pa-2 rounded-xl">
        <v-card-title>Eliminar usuario</v-card-title>
        <v-card-text>¿Eliminar a <strong>{{ toDelete?.name }}</strong>? Esta acción no se puede deshacer.</v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="deleteDialog = false" class="text-none">Cancelar</v-btn>
          <v-btn color="error" :loading="deleting" @click="confirmDelete" class="text-none">Eliminar</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <v-snackbar v-model="snack.show" :color="snack.color" location="bottom right" :timeout="3000">
      <v-icon start>{{ snack.icon }}</v-icon>{{ snack.text }}
    </v-snackbar>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import api from '../services/api'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

const headers = [
  { title: 'Usuario', key: 'user', sortable: false },
  { title: 'Rol', key: 'roles', sortable: false },
  { title: 'Permisos directos', key: 'permissions', sortable: false, align: 'center' },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'end', width: 160 },
]

const users = ref([])
const loading = ref(false)
const saving = ref(false)
const savingPerms = ref(false)
const formDialog = ref(false)
const permissionsDialog = ref(false)
const deleteDialog = ref(false)
const formValid = ref(false)
const formError = ref(null)
const formRef = ref(null)
const toDelete = ref(null)
const deleting = ref(false)
const permTarget = ref(null)
const permSelected = ref([])
const allPermissions = ref({})
const allRoles = ref([])
const snack = reactive({ show: false, color: 'success', text: '', icon: 'mdi-check' })

const roleOptions = [
  { title: 'Administrador (acceso total)', value: 'admin' },
  { title: 'Agente (gestiona incidentes)', value: 'agent' },
  { title: 'Usuario (solo crea y ve los suyos)', value: 'user' },
]

const form = reactive({ id: null, name: '', email: '', password: '', role: 'user' })

const groupedPermissions = computed(() => allPermissions.value || {})
const rolePermissions = computed(() => {
  const map = {}
  for (const r of allRoles.value) map[r.name] = r.permissions
  return map
})

async function loadUsers () {
  loading.value = true
  try {
    const { data } = await api.get('/users')
    users.value = data.data || []
  } finally { loading.value = false }
}

async function loadMeta () {
  try {
    const [perms, roles] = await Promise.all([
      api.get('/users/permissions'),
      api.get('/users/roles'),
    ])
    allPermissions.value = perms.data
    allRoles.value = roles.data
  } catch (_) {}
}

function openCreate () {
  Object.assign(form, { id: null, name: '', email: '', password: '', role: 'user' })
  formError.value = null
  formDialog.value = true
}
function openEdit (u) {
  Object.assign(form, { id: u.id, name: u.name, email: u.email, password: '', role: u.roles?.[0] || 'user' })
  formError.value = null
  formDialog.value = true
}
function openPermissions (u) {
  permTarget.value = u
  permSelected.value = [...(u.permissions || [])]
  permissionsDialog.value = true
}
function askDelete (u) { toDelete.value = u; deleteDialog.value = true }

async function saveForm () {
  saving.value = true; formError.value = null
  try {
    const payload = { name: form.name, email: form.email, role: form.role }
    if (form.password) payload.password = form.password
    if (form.id) {
      await api.put(`/users/${form.id}`, payload)
      notify('Usuario actualizado', 'success', 'mdi-check')
    } else {
      payload.password = form.password
      await api.post('/users', payload)
      notify('Usuario creado', 'success', 'mdi-account-plus')
    }
    formDialog.value = false
    await loadUsers()
  } catch (e) {
    if (e?.response?.status === 403) { /* lo maneja modal global */ }
    else if (e?.response?.data?.errors) {
      const errs = e.response.data.errors
      const messages = Object.entries(errs).map(([field, msgs]) => {
        const fieldEs = ({ name: 'Nombre', email: 'Correo', password: 'Contraseña', role: 'Rol' })[field] || field
        return `${fieldEs}: ${(msgs[0] || '').replace('The ', '').replace('field', '').replace('has already been taken', 'ya está en uso').replace('must be a valid email address', 'debe ser un correo válido').replace('is required', 'es obligatorio').replace('must be at least', 'debe tener al menos')}`
      })
      formError.value = messages.join(' · ')
    } else {
      formError.value = e?.response?.data?.message || 'Error al guardar'
    }
    console.error('Validation error response:', e?.response?.data)
  } finally { saving.value = false }
}

async function confirmDelete () {
  deleting.value = true
  try {
    await api.delete(`/users/${toDelete.value.id}`)
    deleteDialog.value = false
    notify('Usuario eliminado', 'success', 'mdi-delete')
    await loadUsers()
  } catch (e) {
    notify(e?.response?.data?.message || 'Error', 'error', 'mdi-alert')
  } finally { deleting.value = false }
}

function togglePerm (name) {
  const i = permSelected.value.indexOf(name)
  if (i >= 0) permSelected.value.splice(i, 1)
  else permSelected.value.push(name)
}

async function saveGranularPermissions () {
  savingPerms.value = true
  try {
    await api.put(`/users/${permTarget.value.id}/permissions`, { permissions: permSelected.value })
    permissionsDialog.value = false
    notify('Permisos actualizados en caliente', 'success', 'mdi-shield-key')
    await loadUsers()
  } catch (e) {
    if (e?.response?.status !== 403) {
      notify(e?.response?.data?.message || 'Error', 'error', 'mdi-alert')
    }
  } finally { savingPerms.value = false }
}

function notify (text, color, icon) {
  snack.text = text; snack.color = color; snack.icon = icon; snack.show = true
}

const countByRole = (r) => users.value.filter(u => u.roles?.includes(r)).length
function initials (name) { return (name || '?').split(' ').map(s => s[0]).slice(0,2).join('').toUpperCase() }
function avatarColor (name) {
  const palette = ['#3A8DC9', '#4BAE68', '#F47D20', '#5C73E0', '#E53E3E']
  const hash = (name || '').split('').reduce((a, c) => a + c.charCodeAt(0), 0)
  return palette[hash % palette.length]
}
function roleLabel (r) { return ({ admin: 'Admin', agent: 'Agente', user: 'Usuario' })[r] || r }
function roleColor (r) { return ({ admin: 'error', agent: 'primary', user: 'secondary' })[r] || 'default' }
function groupIcon (g) {
  return ({
    incidents: 'mdi-clipboard-list-outline',
    users: 'mdi-account-group-outline',
    audits: 'mdi-history',
  })[g] || 'mdi-key-variant'
}
function groupColor (g) {
  return ({
    incidents: 'primary',
    users: 'warning',
    audits: 'success',
  })[g] || 'default'
}

onMounted(async () => {
  await auth.fetchMe()    // refrescar mis permisos por si cambiaron
  await loadMeta()
  await loadUsers()
})
</script>

<style scoped>
.permissions-banner {
  background: linear-gradient(135deg, #3A8DC9 0%, #1A4F76 100%);
  position: relative;
  overflow: hidden;
}
.permissions-banner::before {
  content: '';
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: rgba(255,255,255,0.07);
  top: -80px; right: -80px;
}
.permissions-icon {
  width: 48px; height: 48px;
  border-radius: 12px;
  background: rgba(255,255,255,0.2);
  display: flex; align-items: center; justify-content: center;
  border: 2px solid rgba(255,255,255,0.3);
}
</style>
