<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useSessionStore } from '../stores/session'

const router = useRouter()
const session = useSessionStore()
const usuario = ref('')
const password = ref('')
const error = ref('')
const cargando = ref(false)

async function ingresar() {
  error.value = ''
  cargando.value = true

  try {
    await session.login(usuario.value, password.value)
    await router.replace('/')
  } catch {
    error.value = 'Usuario o contraseña incorrectos'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <v-app>
    <v-main class="d-flex align-center justify-center">
      <v-card width="420" elevation="2">
        <v-card-title class="text-h5">InventIA</v-card-title>
        <v-card-text>
          <v-alert v-if="error" type="error" variant="tonal" class="mb-4">
            {{ error }}
          </v-alert>
          <v-form @submit.prevent="ingresar">
            <v-text-field v-model="usuario" label="Usuario" autocomplete="username" required />
            <v-text-field
              v-model="password"
              label="Contraseña"
              type="password"
              autocomplete="current-password"
              required
            />
            <v-btn type="submit" color="primary" block :loading="cargando">
              Iniciar sesión
            </v-btn>
          </v-form>
        </v-card-text>
      </v-card>
    </v-main>
  </v-app>
</template>
