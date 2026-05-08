<template>
  <div>
    <!-- Header -->
    <div class="d-flex flex-wrap align-center justify-space-between mb-4">
      <div>
        <h1 class="text-h4 font-weight-bold mb-1" style="color:var(--psicol-text);letter-spacing:-1px;">Incidentes</h1>
        <p class="text-body-2 ma-0" style="color:var(--psicol-muted);">{{ totalText }}</p>
      </div>
      <div class="d-flex flex-wrap" style="gap:8px;">
        <v-btn v-if="auth.can('incidents.export')" color="default" variant="outlined" prepend-icon="mdi-file-delimited-outline" @click="exportFile('csv')" class="text-none">CSV</v-btn>
        <v-btn v-if="auth.can('incidents.export')" color="default" variant="outlined" prepend-icon="mdi-microsoft-excel" @click="exportFile('xlsx')" class="text-none">Excel</v-btn>
        <v-btn v-if="auth.can('incidents.create')" color="primary" prepend-icon="mdi-plus" :to="{ name: 'incidents.create' }" class="text-none">Nuevo</v-btn>
      </div>
    </div>

    <!-- Filter chips (vistas rápidas) -->
    <div class="d-flex flex-wrap align-center mb-4" style="gap:8px;">
      <div
        v-for="v in quickViews"
        :key="v.id"
        class="filter-chip"
        :class="{ active: activeView === v.id }"
        @click="applyView(v)"
      >
        {{ v.label }} <span style="opacity:.7;margin-left:4px;">({{ v.count ?? '—' }})</span>
      </div>

      <v-spacer />

      <v-btn variant="text" size="small" prepend-icon="mdi-filter-variant" @click="showAdvanced = !showAdvanced" class="text-none">
        {{ showAdvanced ? 'Ocultar filtros' : 'Filtros avanzados' }}
      </v-btn>
    </div>

    <!-- Filtros avanzados (colapsables) -->
    <v-expand-transition>
      <v-card v-if="showAdvanced" class="pa-3 mb-4" elevation="0" style="border:1px solid var(--psicol-border);">
        <v-row dense>
          <v-col cols="12" md="4">
            <v-text-field v-model="filters.search" label="Buscar por título o descripción" prepend-inner-icon="mdi-magnify" clearable density="comfortable" hide-details @update:modelValue="debouncedReload" />
          </v-col>
          <v-col cols="6" md="2">
            <v-select v-model="filters.priority" :items="priorityOptions" label="Prioridad" multiple chips clearable density="comfortable" hide-details @update:modelValue="reload" />
          </v-col>
          <v-col cols="6" md="2">
            <v-select v-model="filters.status" :items="statusOptions" label="Estado" multiple chips clearable density="comfortable" hide-details @update:modelValue="reload" />
          </v-col>
          <v-col cols="6" md="2">
            <v-autocomplete v-model="filters.assigned_to" :items="assignees" item-title="name" item-value="id" label="Asignado" multiple chips clearable density="comfortable" hide-details @update:modelValue="reload" />
          </v-col>
          <v-col cols="6" md="2">
            <v-switch v-model="filters.only_overdue" color="error" hide-details density="comfortable" label="Solo vencidos" @update:modelValue="reload" />
          </v-col>
          <v-col cols="6" md="3">
            <v-text-field v-model="filters.date_from" type="date" label="Creado desde" density="comfortable" hide-details @update:modelValue="reload" />
          </v-col>
          <v-col cols="6" md="3">
            <v-text-field v-model="filters.date_to" type="date" label="Creado hasta" density="comfortable" hide-details @update:modelValue="reload" />
          </v-col>
          <v-col cols="12" md="6" class="d-flex align-center justify-end">
            <v-btn variant="text" @click="resetFilters" prepend-icon="mdi-filter-off" class="text-none">Limpiar</v-btn>
          </v-col>
        </v-row>
      </v-card>
    </v-expand-transition>

    <!-- Bulk actions bar -->
    <v-expand-transition>
      <v-card v-if="selected.length" class="pa-3 mb-3 d-flex align-center" elevation="0" style="border:1px solid var(--psicol-blue);background:var(--psicol-blue-50);">
        <v-icon color="primary" class="me-2">mdi-checkbox-multiple-marked-outline</v-icon>
        <span class="font-weight-medium" style="color:var(--psicol-blue-800);">{{ selected.length }} seleccionado(s)</span>
        <v-spacer />
        <v-menu v-if="auth.can('incidents.update')">
          <template #activator="{ props }">
            <v-btn v-bind="props" color="primary" variant="tonal" size="small" prepend-icon="mdi-flag-variant" class="text-none me-2">Cambiar estado</v-btn>
          </template>
          <v-list density="compact">
            <v-list-item v-for="s in statusOptions" :key="s.value" @click="bulkStatus(s.value)" :prepend-icon="'mdi-circle'">
              <template #prepend>
                <span class="rounded-circle me-3" :style="`width:8px;height:8px;display:inline-block;background:${statusColorMap[s.value]};`" />
              </template>
              <v-list-item-title>{{ s.title }}</v-list-item-title>
            </v-list-item>
          </v-list>
        </v-menu>
        <v-btn variant="text" size="small" @click="selected = []" class="text-none">Cancelar</v-btn>
      </v-card>
    </v-expand-transition>

    <!-- Tabla -->
    <v-card elevation="0" style="border:1px solid var(--psicol-border);overflow:hidden;">
      <v-data-table-server
        v-model="selected"
        :headers="headers"
        :items="items"
        :items-length="total"
        :loading="loading"
        v-model:items-per-page="perPage"
        v-model:page="page"
        v-model:sort-by="sortBy"
        @update:options="onOptions"
        :items-per-page-options="[10, 15, 25, 50, 100]"
        item-value="id"
        density="comfortable"
        show-select
        hover
      >
        <template #[`item.title`]="{ item }">
          <div class="d-flex align-center" style="gap:10px;">
            <span class="rounded-circle" :style="`width:7px;height:7px;background:${priorityColorMap[item.priority]};flex-shrink:0;`" />
            <div style="min-width:0;">
              <div class="font-weight-medium text-truncate" style="font-size:13px;color:var(--psicol-text);">{{ item.title }}</div>
              <div class="text-caption font-mono" style="color:var(--psicol-muted);">#{{ String(item.id).padStart(4,'0') }}</div>
            </div>
          </div>
        </template>
        <template #[`item.priority`]="{ item }">
          <v-chip size="small" :class="`priority-chip-${item.priority}`" variant="flat">{{ priorityLabel(item.priority) }}</v-chip>
        </template>
        <template #[`item.status`]="{ item }">
          <v-chip size="small" :class="`status-chip-${item.status}`" variant="flat">{{ statusLabel(item.status) }}</v-chip>
        </template>
        <template #[`item.assignee`]="{ item }">
          <div v-if="item.assignee" class="d-flex align-center" style="gap:8px;">
            <span class="mini-av" :style="`background:${avatarColor(item.assignee.name)};`">{{ initials(item.assignee.name) }}</span>
            <span class="text-body-2">{{ item.assignee.name }}</span>
          </div>
          <span v-else style="color:var(--psicol-muted);font-size:12px;">— Sin asignar</span>
        </template>
        <template #[`item.due_date`]="{ item }">
          <SLABadge :due-date="item.due_date" :status="item.status" />
        </template>
        <template #[`item.actions`]="{ item }">
          <v-btn icon="mdi-eye-outline" size="x-small" variant="text" :to="{ name: 'incidents.show', params: { id: item.id } }" />
          <v-btn v-if="auth.can('incidents.update')" icon="mdi-pencil-outline" size="x-small" variant="text" :to="{ name: 'incidents.edit', params: { id: item.id } }" />
          <v-btn v-if="auth.can('incidents.delete')" icon="mdi-delete-outline" size="x-small" variant="text" color="error" @click="askDelete(item)" />
        </template>
        <template #no-data>
          <div class="text-center pa-8">
            <v-icon size="48" color="grey-lighten-1" class="mb-3">mdi-clipboard-search-outline</v-icon>
            <div class="text-body-1 font-weight-medium" style="color:var(--psicol-body);">No hay incidentes que coincidan</div>
            <div class="text-caption" style="color:var(--psicol-muted);">Prueba ajustando los filtros o crea uno nuevo.</div>
          </div>
        </template>
      </v-data-table-server>
    </v-card>

    <v-dialog v-model="deleteDialog" max-width="420">
      <v-card class="pa-2">
        <v-card-title>Eliminar incidente</v-card-title>
        <v-card-text>¿Seguro que deseas eliminar <strong>{{ toDelete?.title }}</strong>?</v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="deleteDialog = false" class="text-none">Cancelar</v-btn>
          <v-btn color="error" :loading="deleting" @click="confirmDelete" class="text-none">Eliminar</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount, h } from 'vue'
import api from '../services/api'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

// ===== SLA Badge component (inline) — countdown urgente =====
const SLABadge = {
  props: { dueDate: String, status: String },
  setup (props) {
    const now = ref(Date.now())
    const intervalId = setInterval(() => { now.value = Date.now() }, 60000)
    onBeforeUnmount(() => clearInterval(intervalId))

    return () => {
      if (!props.dueDate) return h('span', { style: 'color:var(--psicol-muted);font-size:12px;' }, '—')
      if (['resolved', 'closed', 'cancelled'].includes(props.status)) {
        return h('span', { style: 'color:var(--psicol-muted);font-size:12px;' }, formatDate(props.dueDate))
      }
      const due = new Date(props.dueDate).getTime()
      const diff = due - now.value
      const hoursLeft = diff / 3600000
      let color = 'var(--psicol-body)', label = formatDate(props.dueDate), weight = 'normal'
      if (diff < 0) { color = 'var(--psicol-red)'; label = 'Vencido'; weight = '600' }
      else if (hoursLeft < 24) { color = 'var(--psicol-orange)'; label = 'Hoy'; weight = '600' }
      else if (hoursLeft < 72) { color = '#C77B16'; label = formatDate(props.dueDate); weight = '500' }
      return h('span', { style: `color:${color};font-size:12px;font-weight:${weight};` }, label)
    }
  }
}

const headers = [
  { title: 'Título', key: 'title', sortable: true },
  { title: 'Prioridad', key: 'priority', sortable: true, align: 'center' },
  { title: 'Estado', key: 'status', sortable: true, align: 'center' },
  { title: 'Asignado', key: 'assignee', sortable: false },
  { title: 'Vence', key: 'due_date', sortable: true, align: 'center' },
  { title: '', key: 'actions', sortable: false, align: 'end', width: 130 },
]

const priorityOptions = [
  { title: 'Baja', value: 'low' }, { title: 'Media', value: 'medium' },
  { title: 'Alta', value: 'high' }, { title: 'Crítica', value: 'critical' },
]
const statusOptions = [
  { title: 'Abierto', value: 'open' }, { title: 'En progreso', value: 'in_progress' },
  { title: 'Resuelto', value: 'resolved' }, { title: 'Cerrado', value: 'closed' }, { title: 'Cancelado', value: 'cancelled' },
]
const priorityColorMap = { low: '#4BAE68', medium: '#F47D20', high: '#E07B1A', critical: '#E53E3E' }
const statusColorMap = { open: '#3A8DC9', in_progress: '#5C73E0', resolved: '#4BAE68', closed: '#9BA3AD', cancelled: '#E53E3E' }

const items = ref([])
const total = ref(0)
const loading = ref(false)
const page = ref(1)
const perPage = ref(15)
const sortBy = ref([{ key: 'created_at', order: 'desc' }])
const assignees = ref([])
const selected = ref([])
const showAdvanced = ref(false)
const activeView = ref('all')

const filters = reactive({
  search: '', priority: [], status: [], assigned_to: [],
  date_from: '', date_to: '', only_overdue: false,
})

const quickViews = ref([
  { id: 'all', label: 'Todos', count: null, apply: (f) => Object.assign(f, { status: [], priority: [], only_overdue: false }) },
  { id: 'open', label: 'Abiertos', count: null, apply: (f) => Object.assign(f, { status: ['open'], priority: [], only_overdue: false }) },
  { id: 'progress', label: 'En progreso', count: null, apply: (f) => Object.assign(f, { status: ['in_progress'], priority: [], only_overdue: false }) },
  { id: 'critical', label: 'Críticos', count: null, apply: (f) => Object.assign(f, { priority: ['critical', 'high'], status: [], only_overdue: false }) },
  { id: 'overdue', label: 'Vencidos', count: null, apply: (f) => Object.assign(f, { only_overdue: true, status: [], priority: [] }) },
])

const totalText = computed(() => loading.value ? 'Cargando…' : `${total.value} incidente${total.value === 1 ? '' : 's'} encontrados`)

let debounceId = null
function debouncedReload () { clearTimeout(debounceId); debounceId = setTimeout(reload, 350) }

function applyView (v) {
  activeView.value = v.id
  v.apply(filters)
  page.value = 1
  reload()
}

async function reload () {
  loading.value = true
  try {
    const params = {
      page: page.value, per_page: perPage.value,
      sort: sortBy.value[0]?.key || 'created_at',
      direction: sortBy.value[0]?.order || 'desc',
      ...(filters.search ? { search: filters.search } : {}),
      ...(filters.priority?.length ? { priority: filters.priority } : {}),
      ...(filters.status?.length   ? { status: filters.status } : {}),
      ...(filters.assigned_to?.length ? { assigned_to: filters.assigned_to } : {}),
      ...(filters.date_from ? { date_from: filters.date_from } : {}),
      ...(filters.date_to   ? { date_to:   filters.date_to } : {}),
      ...(filters.only_overdue ? { only_overdue: 1 } : {}),
    }
    const { data } = await api.get('/incidents', { params })
    items.value = data.data
    total.value = data.meta?.total ?? data.data.length
  } finally { loading.value = false }
}

async function loadCounts () {
  try {
    const { data } = await api.get('/dashboard')
    quickViews.value[0].count = data.total
    quickViews.value[1].count = data.by_status?.open || 0
    quickViews.value[2].count = data.by_status?.in_progress || 0
    quickViews.value[3].count = (data.by_priority?.critical || 0) + (data.by_priority?.high || 0)
    quickViews.value[4].count = data.overdue || 0
  } catch (_) {}
}

function onOptions ({ page: p, itemsPerPage: ipp, sortBy: sb }) {
  page.value = p; perPage.value = ipp; if (sb) sortBy.value = sb
  reload()
}

function resetFilters () {
  Object.assign(filters, { search:'', priority:[], status:[], assigned_to:[], date_from:'', date_to:'', only_overdue:false })
  activeView.value = 'all'; page.value = 1; reload()
}

async function loadAssignees () {
  try { const { data } = await api.get('/users/assignable'); assignees.value = data } catch (_) {}
}

const deleteDialog = ref(false)
const toDelete = ref(null)
const deleting = ref(false)
function askDelete (item) { toDelete.value = item; deleteDialog.value = true }
async function confirmDelete () {
  deleting.value = true
  try { await api.delete(`/incidents/${toDelete.value.id}`); deleteDialog.value = false; await reload(); await loadCounts() }
  finally { deleting.value = false }
}

async function bulkStatus (status) {
  const ids = [...selected.value]
  for (const id of ids) {
    try { await api.put(`/incidents/${id}`, { status }) } catch (_) {}
  }
  selected.value = []
  await reload(); await loadCounts()
}

async function exportFile (kind) {
  const params = new URLSearchParams()
  if (filters.search) params.append('search', filters.search)
  filters.priority.forEach(v => params.append('priority[]', v))
  filters.status.forEach(v => params.append('status[]', v))
  filters.assigned_to.forEach(v => params.append('assigned_to[]', v))
  if (filters.date_from) params.append('date_from', filters.date_from)
  if (filters.date_to)   params.append('date_to', filters.date_to)
  if (filters.only_overdue) params.append('only_overdue', '1')

  const url = `${import.meta.env.VITE_API_URL}/incidents-export/${kind}?${params.toString()}`
  const res = await fetch(url, { headers: { Authorization: `Bearer ${localStorage.getItem('psicol_token')}` } })
  const blob = await res.blob()
  const a = document.createElement('a')
  a.href = URL.createObjectURL(blob)
  a.download = `incidentes_${Date.now()}.${kind}`
  a.click()
  URL.revokeObjectURL(a.href)
}

const priorityLabel = (p) => ({ low:'Baja', medium:'Media', high:'Alta', critical:'Crítica' })[p] || p
const statusLabel = (s) => ({ open:'Abierto', in_progress:'En progreso', resolved:'Resuelto', closed:'Cerrado', cancelled:'Cancelado' })[s] || s
function formatDate (d) { if (!d) return '—'; return new Date(d).toLocaleDateString('es-CO', { year:'numeric', month:'short', day:'2-digit' }) }
function initials (name) { return (name || '?').split(' ').map(s => s[0]).slice(0,2).join('').toUpperCase() }
function avatarColor (name) {
  const palette = ['#3A8DC9', '#4BAE68', '#F47D20', '#5C73E0', '#E53E3E', '#9BA3AD']
  const hash = (name || '').split('').reduce((a, c) => a + c.charCodeAt(0), 0)
  return palette[hash % palette.length]
}

onMounted(() => { loadAssignees(); loadCounts(); reload() })
window.addEventListener('incident:changed', () => { reload(); loadCounts() })
onBeforeUnmount(() => window.removeEventListener('incident:changed', () => { reload(); loadCounts() }))
</script>
