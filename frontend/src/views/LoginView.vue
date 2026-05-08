<template>
  <div class="login-bg d-flex align-center justify-center" style="min-height:100vh;">
    <v-container>
      <v-row justify="center" align="center" no-gutters>
        <v-col cols="12" md="9" lg="8">
          <v-card elevation="12" class="overflow-hidden" rounded="xl">
            <v-row no-gutters>
              <v-col cols="12" md="6" class="psicol-gradient pa-8 d-flex flex-column justify-center text-white">
                <div class="d-flex align-center mb-6">
                  <div class="psicol-logo-mark me-3"></div>
                  <h2 class="text-h5 font-weight-bold ma-0">Psicol</h2>
                </div>
                <h1 class="text-h4 font-weight-bold mb-4">Sistema de Gestión de Incidentes</h1>
                <p class="text-body-1 mb-6" style="opacity:.92;">
                  Crea, asigna y resuelve solicitudes con visibilidad total. Diseñado para escalar con grandes volúmenes y mantener la operación bajo control.
                </p>
                <div class="d-flex flex-wrap" style="gap:8px;">
                  <v-chip color="white" variant="outlined">Tiempo real</v-chip>
                  <v-chip color="white" variant="outlined">Auditoría</v-chip>
                  <v-chip color="white" variant="outlined">Roles</v-chip>
                  <v-chip color="white" variant="outlined">Exportación</v-chip>
                </div>
              </v-col>
              <v-col cols="12" md="6" class="pa-8">
                <h2 class="text-h5 font-weight-bold mb-1" style="color:#1E2328;">Iniciar sesión</h2>
                <p class="text-body-2 mb-6" style="color:#5C5C5C;">Bienvenido. Ingresa tus credenciales para continuar.</p>

                <v-alert v-if="auth.error" type="error" variant="tonal" class="mb-4" closable @click:close="auth.error = null">
                  {{ auth.error }}
                </v-alert>

                <v-form ref="formRef" @submit.prevent="submit" v-model="valid">
                  <v-text-field
                    v-model="email"
                    label="Correo electrónico"
                    type="email"
                    prepend-inner-icon="mdi-email-outline"
                    :rules="[v => !!v || 'Requerido', v => /.+@.+\..+/.test(v) || 'Correo inválido']"
                    autocomplete="username"
                    autofocus
                  />
                  <v-text-field
                    v-model="password"
                    label="Contraseña"
                    :type="show ? 'text' : 'password'"
                    prepend-inner-icon="mdi-lock-outline"
                    :append-inner-icon="show ? 'mdi-eye-off' : 'mdi-eye'"
                    @click:append-inner="show = !show"
                    :rules="[v => !!v || 'Requerido', v => v.length >= 6 || 'Mínimo 6 caracteres']"
                    autocomplete="current-password"
                  />
                  <v-btn type="submit" block color="primary" size="large" :loading="auth.loading" :disabled="!valid" class="mt-2">
                    Ingresar
                  </v-btn>
                </v-form>

                <v-divider class="my-6" />
                <div class="text-caption" style="color:#5C5C5C;">
                  <strong>Credenciales de prueba:</strong><br />
                  admin@psicol.co · agente@psicol.co · usuario@psicol.co<br />
                  Contraseña: <code>password</code>
                </div>
              </v-col>
            </v-row>
          </v-card>
          <p class="text-center text-caption mt-4" style="color:#5C5C5C;">
            &copy; {{ year }} Psicol Colombia · Todos los derechos reservados
          </p>
        </v-col>
      </v-row>
    </v-container>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const email = ref('admin@psicol.co')
const password = ref('password')
const show = ref(false)
const valid = ref(false)
const formRef = ref(null)
const year = new Date().getFullYear()

async function submit () {
  const { valid: ok } = await formRef.value.validate()
  if (!ok) return
  const success = await auth.login(email.value, password.value)
  if (success) router.push({ name: 'dashboard' })
}
</script>

<style scoped>
.login-bg {
  background: linear-gradient(135deg, #EAF4FB 0%, #F5F7FA 50%, #FEF3EA 100%);
}
.psicol-logo-mark {
  width: 40px; height: 40px;
  border-radius: 10px;
  background:
    radial-gradient(circle at 30% 30%, #FFFFFF 0 35%, transparent 36%),
    radial-gradient(circle at 70% 30%, #B8E5C8 0 35%, transparent 36%),
    radial-gradient(circle at 50% 75%, #FAD2AF 0 35%, transparent 36%),
    rgba(255,255,255,0.1);
  border: 1px solid rgba(255,255,255,0.3);
}
</style>
