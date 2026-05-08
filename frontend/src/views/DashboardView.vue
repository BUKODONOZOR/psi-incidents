<template>
  <div>
    <!-- Header -->
    <div class="d-flex flex-wrap align-center justify-space-between mb-6">
      <div>
        <h1 class="text-h4 font-weight-bold mb-1" style="color:var(--psicol-text);letter-spacing:-1px;">Dashboard</h1>
        <p class="text-body-2 ma-0" style="color:var(--psicol-muted);">Resumen general de la operación</p>
      </div>
      <v-btn v-if="auth.can('incidents.create')" color="primary" :to="{ name: 'incidents.create' }" prepend-icon="mdi-plus" class="text-none">
        Nuevo incidente
      </v-btn>
    </div>

    <!-- ===== Stat cards ===== -->
    <v-row dense>
      <v-col cols="12" sm="6" lg="3">
        <div class="metric-card">
          <div class="metric-icon icon-bg-blue">
            <v-icon size="18">mdi-clipboard-text-outline</v-icon>
          </div>
          <div class="metric-label">Total incidentes</div>
          <div class="metric-value counter">
            <span v-if="loading" class="skeleton d-inline-block" style="width:80px;height:32px;" />
            <AnimatedNumber v-else :to="data.total || 0" />
          </div>
          <div class="metric-sub" style="color:var(--psicol-green);">
            <v-icon size="12">mdi-arrow-up</v-icon> {{ recentlyCreated }} esta semana
          </div>
        </div>
      </v-col>

      <v-col cols="12" sm="6" lg="3">
        <div class="metric-card">
          <div class="metric-icon icon-bg-orange">
            <v-icon size="18">mdi-alert-circle-outline</v-icon>
          </div>
          <div class="metric-label">Abiertos</div>
          <div class="metric-value">
            <span v-if="loading" class="skeleton d-inline-block" style="width:80px;height:32px;" />
            <AnimatedNumber v-else :to="data.by_status?.open || 0" />
          </div>
          <div class="metric-sub" style="color:var(--psicol-orange);">
            {{ unassigned }} sin asignar
          </div>
        </div>
      </v-col>

      <v-col cols="12" sm="6" lg="3">
        <div class="metric-card">
          <div class="metric-icon icon-bg-green">
            <v-icon size="18">mdi-check-circle-outline</v-icon>
          </div>
          <div class="metric-label">Resueltos</div>
          <div class="metric-value">
            <span v-if="loading" class="skeleton d-inline-block" style="width:80px;height:32px;" />
            <AnimatedNumber v-else :to="data.by_status?.resolved || 0" />
          </div>
          <div class="metric-sub" style="color:var(--psicol-green);">
            {{ closeRate }}% tasa de cierre
          </div>
        </div>
      </v-col>

      <v-col cols="12" sm="6" lg="3">
        <div class="metric-card">
          <div class="metric-icon icon-bg-red">
            <v-icon size="18">mdi-clock-alert-outline</v-icon>
          </div>
          <div class="metric-label">Vencidos</div>
          <div class="metric-value" style="color:var(--psicol-red);">
            <span v-if="loading" class="skeleton d-inline-block" style="width:80px;height:32px;" />
            <AnimatedNumber v-else :to="data.overdue || 0" />
          </div>
          <div class="metric-sub" style="color:var(--psicol-red);">
            <v-icon size="12">mdi-alert</v-icon> Requieren atención
          </div>
        </div>
      </v-col>
    </v-row>

    <!-- ===== Charts ===== -->
    <v-row class="mt-3">
      <!-- Tendencia + lista reciente -->
      <v-col cols="12" md="8">
        <v-card class="pa-5" style="border:1px solid var(--psicol-border);">
          <div class="d-flex align-center justify-space-between mb-3">
            <div>
              <div class="text-subtitle-2 font-weight-bold">Tendencia · últimos 14 días</div>
              <div class="text-caption" style="color:var(--psicol-muted);">Incidentes creados por día</div>
            </div>
            <v-chip color="primary" variant="tonal" size="small">
              <v-icon start size="14">mdi-chart-line</v-icon>{{ trendTotal }} en el periodo
            </v-chip>
          </div>
          <div class="chart-wrap" style="height:240px;">
            <Line v-if="!loading && data.trend_14d" :data="trendChart" :options="chartOptions" />
            <div v-else class="skeleton" style="height:100%;border-radius:10px;" />
          </div>

          <v-divider class="my-4" />

          <div class="text-subtitle-2 font-weight-bold mb-3">Incidentes recientes</div>
          <div v-if="loading">
            <div v-for="i in 4" :key="i" class="skeleton mb-2" style="height:34px;" />
          </div>
          <div v-else>
            <div v-for="inc in recentIncidents" :key="inc.id" class="d-flex align-center py-2" style="border-bottom:1px solid var(--psicol-border-soft);gap:12px;">
              <span class="font-mono" style="font-size:11px;color:var(--psicol-muted);min-width:48px;">#{{ String(inc.id).padStart(4,'0') }}</span>
              <span class="rounded-circle" :style="`width:7px;height:7px;background:${priorityColor(inc.priority)};flex-shrink:0;`" />
              <span class="text-body-2 flex-grow-1 text-truncate">{{ inc.title }}</span>
              <v-chip size="x-small" :class="`status-chip-${inc.status}`" variant="flat">{{ statusLabel(inc.status) }}</v-chip>
              <span class="text-caption" style="color:var(--psicol-muted);min-width:80px;text-align:right;">{{ relativeTime(inc.created_at) }}</span>
            </div>
          </div>
        </v-card>
      </v-col>

      <!-- Por prioridad + estado -->
      <v-col cols="12" md="4">
        <v-card class="pa-5 mb-3" style="border:1px solid var(--psicol-border);">
          <div class="text-subtitle-2 font-weight-bold mb-3">Por prioridad</div>
          <div v-if="loading" class="skeleton" style="height:200px;border-radius:10px;" />
          <div v-else class="d-flex align-center" style="gap:18px;">
            <div style="width:120px;height:120px;flex-shrink:0;">
              <Doughnut :data="priorityChart" :options="doughnutOptions" />
            </div>
            <div class="flex-grow-1">
              <div v-for="(p, key) in priorityData" :key="key" class="d-flex align-center py-1" style="gap:8px;">
                <span class="rounded-circle" :style="`width:7px;height:7px;background:${priorityColor(key)};flex-shrink:0;`" />
                <span class="text-caption flex-grow-1" style="color:var(--psicol-body);">{{ priorityLabel(key) }}</span>
                <span class="text-caption font-weight-bold">{{ p }}</span>
              </div>
            </div>
          </div>
        </v-card>

        <v-card class="pa-5" style="border:1px solid var(--psicol-border);">
          <div class="text-subtitle-2 font-weight-bold mb-3">Por estado</div>
          <div v-if="loading">
            <div v-for="i in 5" :key="i" class="skeleton mb-2" style="height:24px;" />
          </div>
          <div v-else>
            <div v-for="(count, status) in data.by_status || {}" :key="status" class="d-flex align-center justify-space-between py-2" style="gap:10px;">
              <div class="d-flex align-center" style="gap:8px;">
                <span class="rounded-sm" :style="`width:10px;height:10px;background:${statusColor(status)};`" />
                <span class="text-body-2" style="color:var(--psicol-body);">{{ statusLabel(status) }}</span>
              </div>
              <div class="d-flex align-center" style="gap:10px;">
                <div style="width:90px;height:6px;background:var(--psicol-border-soft);border-radius:3px;overflow:hidden;">
                  <div :style="`width:${(count / Math.max(data.total || 1, 1)) * 100}%;height:100%;background:${statusColor(status)};`" />
                </div>
                <span class="text-caption font-weight-bold" style="min-width:32px;text-align:right;">{{ count }}</span>
              </div>
            </div>
          </div>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { onMounted, ref, computed, h } from 'vue'
import api from '../services/api'
import { useAuthStore } from '../stores/auth'
import { Bar, Line, Doughnut } from 'vue-chartjs'
import { Chart, Title, Tooltip, Legend, BarElement, LineElement, PointElement, ArcElement, CategoryScale, LinearScale, Filler } from 'chart.js'

Chart.register(Title, Tooltip, Legend, BarElement, LineElement, PointElement, ArcElement, CategoryScale, LinearScale, Filler)

// ===== AnimatedNumber component (inline) =====
const AnimatedNumber = {
  props: { to: { type: Number, default: 0 }, duration: { type: Number, default: 800 } },
  setup (props) {
    const value = ref(0)
    const animate = (target) => {
      const start = value.value
      const diff = target - start
      const startTs = performance.now()
      const step = (now) => {
        const t = Math.min((now - startTs) / props.duration, 1)
        const eased = 1 - Math.pow(1 - t, 3)
        value.value = Math.round(start + diff * eased)
        if (t < 1) requestAnimationFrame(step)
      }
      requestAnimationFrame(step)
    }
    onMounted(() => animate(props.to))
    return () => h('span', value.value.toLocaleString('es-CO'))
  }
}

const auth = useAuthStore()
const loading = ref(true)
const data = ref({})
const recentIncidents = ref([])

const STATUS_LABELS = { open: 'Abierto', in_progress: 'En progreso', resolved: 'Resuelto', closed: 'Cerrado', cancelled: 'Cancelado' }
const PRIORITY_LABELS = { low: 'Baja', medium: 'Media', high: 'Alta', critical: 'Crítica' }
const PRIORITY_COLORS = { low: '#4BAE68', medium: '#F47D20', high: '#E07B1A', critical: '#E53E3E' }
const STATUS_COLORS = { open: '#3A8DC9', in_progress: '#5C73E0', resolved: '#4BAE68', closed: '#9BA3AD', cancelled: '#E53E3E' }

const priorityData = computed(() => data.value.by_priority || {})
const trendTotal = computed(() => (data.value.trend_14d || []).reduce((a, d) => a + Number(d.total || 0), 0))
const recentlyCreated = computed(() => (data.value.trend_14d || []).slice(-7).reduce((a, d) => a + Number(d.total || 0), 0))
const closeRate = computed(() => {
  const total = data.value.total || 0
  const resolved = data.value.by_status?.resolved || 0
  return total ? Math.round((resolved / total) * 100) : 0
})
const unassigned = computed(() => 0) // requiere endpoint extra; por ahora 0

async function load () {
  loading.value = true
  try {
    const [d, recent] = await Promise.all([
      api.get('/dashboard'),
      api.get('/incidents', { params: { per_page: 5, sort: 'created_at', direction: 'desc' } }),
    ])
    data.value = d.data
    recentIncidents.value = recent.data.data || []
  } finally {
    loading.value = false
  }
}
onMounted(load)
window.addEventListener('incident:changed', load)

const priorityColor = (p) => PRIORITY_COLORS[p] || '#9BA3AD'
const statusColor = (s) => STATUS_COLORS[s] || '#9BA3AD'
const priorityLabel = (p) => PRIORITY_LABELS[p] || p
const statusLabel = (s) => STATUS_LABELS[s] || s
function relativeTime (ts) {
  if (!ts) return ''
  const diff = (Date.now() - new Date(ts).getTime()) / 1000
  if (diff < 60) return 'hace seg'
  if (diff < 3600) return `hace ${Math.floor(diff/60)}m`
  if (diff < 86400) return `hace ${Math.floor(diff/3600)}h`
  return `hace ${Math.floor(diff/86400)}d`
}

const trendChart = computed(() => ({
  labels: (data.value.trend_14d || []).map(d => d.day?.slice(5)),
  datasets: [{
    label: 'Incidentes',
    data: (data.value.trend_14d || []).map(d => d.total),
    borderColor: '#3A8DC9',
    backgroundColor: 'rgba(58,141,201,0.12)',
    fill: true, tension: 0.4,
    pointRadius: 3, pointBackgroundColor: '#3A8DC9', pointBorderColor: '#fff', pointBorderWidth: 2,
    pointHoverRadius: 6,
  }]
}))

const priorityChart = computed(() => ({
  labels: Object.keys(priorityData.value).map(k => PRIORITY_LABELS[k] || k),
  datasets: [{
    data: Object.values(priorityData.value),
    backgroundColor: Object.keys(priorityData.value).map(k => PRIORITY_COLORS[k] || '#9BA3AD'),
    borderWidth: 0, cutout: '70%',
  }]
}))

const chartOptions = {
  responsive: true, maintainAspectRatio: false,
  plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1E2328', titleFont: { family: 'DM Sans' }, bodyFont: { family: 'DM Sans' } } },
  scales: { x: { grid: { display: false }, ticks: { font: { size: 10 } } }, y: { grid: { color: 'rgba(216,220,226,0.4)' }, ticks: { font: { size: 10 } } } },
}
const doughnutOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
</script>

<style scoped>
.chart-wrap {
  position: relative;
  width: 100%;
}
.chart-wrap > canvas { max-height: 100% !important; }
</style>
