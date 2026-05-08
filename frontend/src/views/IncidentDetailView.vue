<template>
  <div>
    <v-btn variant="text" prepend-icon="mdi-arrow-left" :to="{ name: 'incidents.index' }" class="mb-4">Volver al listado</v-btn>

    <v-row v-if="incident">
      <v-col cols="12" md="8">
        <v-card class="pa-5">
          <div class="d-flex align-start justify-space-between mb-4">
            <div>
              <div class="text-caption" style="color:#9BA3AD;">Incidente #{{ incident.id }}</div>
              <h1 class="text-h5 font-weight-bold ma-0" style="color:#1E2328;">{{ incident.title }}</h1>
            </div>
            <div class="d-flex" style="gap:8px;">
              <v-btn icon="mdi-pencil" size="small" :to="{ name: 'incidents.edit', params: { id: incident.id } }" v-if="auth.can('incidents.update')" />
            </div>
          </div>
          <div class="d-flex flex-wrap mb-4" style="gap:8px;">
            <v-chip size="small" :class="`priority-chip-${incident.priority}`" variant="flat">{{ priorityLabel(incident.priority) }}</v-chip>
            <v-chip size="small" :class="`status-chip-${incident.status}`" variant="flat">{{ statusLabel(incident.status) }}</v-chip>
            <v-chip v-if="incident.is_overdue" size="small" color="error" variant="flat" prepend-icon="mdi-alert">Vencido</v-chip>
          </div>
          <v-divider class="mb-4" />
          <div class="text-body-1" style="white-space:pre-wrap;color:#1E2328;">{{ incident.description }}</div>
        </v-card>

        <v-card class="mt-4 pa-5" v-if="auth.isAdmin || auth.isAgent">
          <div class="d-flex align-center mb-3">
            <v-icon class="me-2" color="primary">mdi-history</v-icon>
            <h3 class="text-h6 ma-0">Historial de auditoría</h3>
          </div>
          <div v-if="!audits.length" class="text-caption" style="color:#9BA3AD;">Sin movimientos registrados.</div>
          <v-timeline density="compact" side="end" v-else>
            <v-timeline-item v-for="a in audits" :key="a.id" dot-color="primary" size="small">
              <div class="text-body-2">
                <strong>{{ a.user?.name || 'Sistema' }}</strong> {{ eventLabel(a.event) }}
                <span class="text-caption" style="color:#9BA3AD;"> · {{ formatDateTime(a.created_at) }}</span>
              </div>
              <div v-if="a.new_values" class="mt-1">
                <v-chip v-for="(v, k) in parseJson(a.new_values)" :key="k" size="x-small" class="me-1 mb-1" variant="tonal" color="primary">
                  {{ k }}: {{ truncate(v) }}
                </v-chip>
              </div>
            </v-timeline-item>
          </v-timeline>
        </v-card>
      </v-col>

      <v-col cols="12" md="4">
        <v-card class="pa-4">
          <h3 class="text-subtitle-1 font-weight-bold mb-3">Detalles</h3>
          <div class="d-flex justify-space-between mb-3">
            <span style="color:#5C5C5C;">Creado por</span>
            <strong>{{ incident.creator?.name || '—' }}</strong>
          </div>
          <div class="d-flex justify-space-between mb-3">
            <span style="color:#5C5C5C;">Asignado a</span>
            <strong>{{ incident.assignee?.name || 'Sin asignar' }}</strong>
          </div>
          <div class="d-flex justify-space-between mb-3">
            <span style="color:#5C5C5C;">Vence</span>
            <strong :style="incident.is_overdue ? 'color:#D9534F;' : ''">{{ formatDate(incident.due_date) || '—' }}</strong>
          </div>
          <v-divider class="my-2" />
          <div class="d-flex justify-space-between mb-2">
            <span style="color:#5C5C5C;">Creado</span>
            <span class="text-caption">{{ formatDateTime(incident.created_at) }}</span>
          </div>
          <div class="d-flex justify-space-between">
            <span style="color:#5C5C5C;">Actualizado</span>
            <span class="text-caption">{{ formatDateTime(incident.updated_at) }}</span>
          </div>
        </v-card>
      </v-col>
    </v-row>
    <v-progress-circular v-else indeterminate color="primary" />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../services/api'
import { useAuthStore } from '../stores/auth'

const route = useRoute()
const auth = useAuthStore()
const incident = ref(null)
const audits = ref([])

async function load () {
  const { data } = await api.get(`/incidents/${route.params.id}`)
  incident.value = data.data || data
  if (auth.isAdmin || auth.isAgent) {
    try { const { data: a } = await api.get(`/incidents/${route.params.id}/audits`); audits.value = a } catch (_) {}
  }
}

function priorityLabel (p) { return ({ low:'Baja', medium:'Media', high:'Alta', critical:'Crítica' })[p] || p }
function statusLabel (s)   { return ({ open:'Abierto', in_progress:'En progreso', resolved:'Resuelto', closed:'Cerrado', cancelled:'Cancelado' })[s] || s }
function eventLabel (e)    { return ({ created: 'creó el incidente', updated: 'actualizó campos', deleted: 'eliminó el incidente', restored: 'restauró el incidente' })[e] || e }
function formatDate (d)    { if (!d) return '—'; return new Date(d).toLocaleDateString('es-CO', { year:'numeric', month:'short', day:'2-digit' }) }
function formatDateTime (d){ if (!d) return '—'; return new Date(d).toLocaleString('es-CO') }
function parseJson (v)     { try { return typeof v === 'string' ? JSON.parse(v) : v } catch { return {} } }
function truncate (v)      { const s = String(v ?? ''); return s.length > 30 ? s.slice(0, 30) + '…' : s }

onMounted(load)
</script>
