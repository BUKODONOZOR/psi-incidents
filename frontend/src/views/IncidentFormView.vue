<template>
  <div>
    <v-btn variant="text" prepend-icon="mdi-arrow-left" :to="{ name: 'incidents.index' }" class="mb-4">Cancelar</v-btn>

    <v-row>
      <v-col cols="12" md="8">
        <v-card class="pa-5">
          <h1 class="text-h5 font-weight-bold mb-1" style="color:#1E2328;">
            {{ isEdit ? 'Editar incidente' : 'Nuevo incidente' }}
          </h1>
          <p class="text-body-2 mb-5" style="color:#5C5C5C;">
            {{ isEdit ? 'Actualiza los detalles del caso.' : 'Completa la información para registrar un nuevo caso.' }}
          </p>

          <v-alert v-if="error" type="error" variant="tonal" class="mb-4" closable @click:close="error = null">{{ error }}</v-alert>

          <v-form ref="formRef" v-model="valid" @submit.prevent="submit">
            <v-text-field
              v-model="form.title"
              label="Título *"
              :rules="[v => !!v || 'Requerido', v => (v?.length <= 200) || 'Máximo 200 caracteres']"
              counter="200"
            />
            <v-textarea
              v-model="form.description"
              label="Descripción *"
              rows="6"
              auto-grow
              :rules="[v => !!v || 'Requerido', v => (v?.length <= 5000) || 'Máximo 5000 caracteres']"
            />
            <v-row>
              <v-col cols="12" sm="6">
                <v-select v-model="form.priority" :items="priorityOptions" label="Prioridad *" :rules="[v => !!v || 'Requerido']" />
              </v-col>
              <v-col cols="12" sm="6" v-if="isEdit">
                <v-select v-model="form.status" :items="statusOptions" label="Estado" />
              </v-col>
              <v-col cols="12" sm="6">
                <v-autocomplete
                  v-model="form.assigned_to"
                  :items="assignees"
                  item-title="name"
                  item-value="id"
                  label="Asignar a"
                  clearable
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field v-model="form.due_date" type="date" label="Fecha de vencimiento" />
              </v-col>
            </v-row>
            <div class="d-flex justify-end mt-4" style="gap:8px;">
              <v-btn variant="text" :to="{ name: 'incidents.index' }">Cancelar</v-btn>
              <v-btn color="primary" type="submit" :loading="saving" :disabled="!valid">
                {{ isEdit ? 'Guardar cambios' : 'Crear incidente' }}
              </v-btn>
            </div>
          </v-form>
        </v-card>
      </v-col>

      <v-col cols="12" md="4">
        <v-card class="pa-4">
          <h3 class="text-subtitle-1 font-weight-bold mb-2">Sugerencias</h3>
          <ul class="text-body-2" style="color:#5C5C5C;line-height:1.8;padding-left:1.2rem;">
            <li>Usa un título corto y descriptivo.</li>
            <li>En la descripción incluye pasos para reproducir y el impacto.</li>
            <li>Asigna prioridad <strong>Crítica</strong> solo si bloquea operación.</li>
            <li>La fecha de vencimiento ayuda a priorizar el SLA.</li>
          </ul>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { ref, computed, reactive, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api'

const route = useRoute(); const router = useRouter()
const formRef = ref(null)
const valid = ref(false)
const saving = ref(false)
const error = ref(null)
const assignees = ref([])

const isEdit = computed(() => !!route.params.id)

const priorityOptions = [
  { title: 'Baja', value: 'low' }, { title: 'Media', value: 'medium' },
  { title: 'Alta', value: 'high' }, { title: 'Crítica', value: 'critical' },
]
const statusOptions = [
  { title: 'Abierto', value: 'open' }, { title: 'En progreso', value: 'in_progress' },
  { title: 'Resuelto', value: 'resolved' }, { title: 'Cerrado', value: 'closed' }, { title: 'Cancelado', value: 'cancelled' },
]

const form = reactive({
  title: '', description: '', priority: 'medium', status: 'open',
  assigned_to: null, due_date: '',
})

async function loadAssignees () {
  try { const { data } = await api.get('/users/assignable'); assignees.value = data } catch (_) {}
}

async function loadIncident () {
  if (!isEdit.value) return
  const { data } = await api.get(`/incidents/${route.params.id}`)
  const i = data.data || data
  Object.assign(form, {
    title: i.title, description: i.description, priority: i.priority, status: i.status,
    assigned_to: i.assigned_to, due_date: i.due_date || '',
  })
}

async function submit () {
  const { valid: ok } = await formRef.value.validate()
  if (!ok) return
  saving.value = true; error.value = null
  try {
    const payload = { ...form }
    if (!payload.due_date) payload.due_date = null
    if (!payload.assigned_to) payload.assigned_to = null
    if (isEdit.value) {
      await api.put(`/incidents/${route.params.id}`, payload)
      router.push({ name: 'incidents.show', params: { id: route.params.id } })
    } else {
      const { data } = await api.post('/incidents', payload)
      const id = data.data?.id || data.id
      router.push({ name: 'incidents.show', params: { id } })
    }
  } catch (e) {
    if (e?.response?.data?.errors) {
      const first = Object.values(e.response.data.errors)[0]
      error.value = Array.isArray(first) ? first[0] : String(first)
    } else {
      error.value = e?.response?.data?.message || 'Error al guardar'
    }
  } finally {
    saving.value = false
  }
}

onMounted(async () => { await loadAssignees(); await loadIncident() })
</script>
