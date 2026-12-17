<script setup lang="ts">
import { nextTick, ref } from 'vue'
import api from '../services/api'

interface MensajeChat {
  emisor: 'USUARIO' | 'ASISTENTE'
  contenido: string
  fuentes?: string[]
}

interface RespuestaChat {
  id_conversacion: number
  respuesta: string
  fuentes_consultadas: string[]
}

const mensajes = ref<MensajeChat[]>([])
const entrada = ref('')
const idConversacion = ref<number | null>(null)
const enviando = ref(false)
const error = ref('')
const historialRef = ref<HTMLElement | null>(null)

function mensajeError(causa: unknown): string {
  if (typeof causa === 'object' && causa !== null && 'response' in causa) {
    const response = (causa as {
      response?: { data?: { message?: string; mensaje?: string; errors?: Record<string, string[]> } }
    }).response
    const data = response?.data
    const validacion = data?.errors ? Object.values(data.errors).flat()[0] : undefined
    return data?.mensaje ?? data?.message ?? validacion ?? 'No se pudo consultar el chatbot.'
  }

  return 'No se pudo consultar el chatbot.'
}

async function enviar(textoSugerido?: string): Promise<void> {
  const texto = (textoSugerido ?? entrada.value).trim()
  if (!texto || enviando.value) return

  entrada.value = ''
  error.value = ''
  mensajes.value.push({ emisor: 'USUARIO', contenido: texto })
  enviando.value = true
  await desplazarAlFinal()

  try {
    const { data } = await api.post<{ data: RespuestaChat }>('/chatbot/consultar', {
      mensaje: texto,
      id_conversacion: idConversacion.value,
    })
    idConversacion.value = data.data.id_conversacion
    mensajes.value.push({
      emisor: 'ASISTENTE',
      contenido: data.data.respuesta,
      fuentes: data.data.fuentes_consultadas,
    })
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    enviando.value = false
    await desplazarAlFinal()
  }
}

async function desplazarAlFinal(): Promise<void> {
  await nextTick()
  if (historialRef.value) historialRef.value.scrollTop = historialRef.value.scrollHeight
}
</script>

<template>
  <v-container class="chatbot-container">
    <div class="mb-4">
      <h1 class="text-h5">Asistente de inventario</h1>
      <p class="text-body-2 text-medium-emphasis">
        Consultas de solo lectura sobre productos, existencias y stock mínimo.
      </p>
    </div>

    <v-card class="chatbot-card">
      <div ref="historialRef" class="chatbot-history pa-4">
        <v-alert type="info" variant="tonal" class="mb-4">
          Este asistente solo consulta información. No registra ventas, modifica existencias ni realiza operaciones.
        </v-alert>

        <div v-if="mensajes.length === 0" class="text-center py-8">
          <p class="text-body-1 mb-4">Puedes preguntarme, por ejemplo:</p>
          <div class="d-flex flex-wrap justify-center ga-2">
            <v-btn variant="tonal" @click="enviar('Consulta el stock')">Stock de un producto</v-btn>
            <v-btn variant="tonal" @click="enviar('¿En qué sucursal hay disponibilidad?')">Disponibilidad por sucursal</v-btn>
            <v-btn variant="tonal" @click="enviar('¿Qué productos están bajo el mínimo?')">Productos bajo el mínimo</v-btn>
          </div>
        </div>

        <div
          v-for="(mensaje, indice) in mensajes"
          :key="`${indice}-${mensaje.emisor}`"
          class="chat-message mb-4"
          :class="mensaje.emisor === 'USUARIO' ? 'chat-message-user' : 'chat-message-assistant'"
        >
          <div class="text-caption font-weight-bold mb-1">
            {{ mensaje.emisor === 'USUARIO' ? 'Tú' : 'InventIA' }}
          </div>
          <div class="chat-message-content">{{ mensaje.contenido }}</div>
          <div v-if="mensaje.fuentes?.length" class="d-flex flex-wrap ga-1 mt-2">
            <v-chip v-for="fuente in mensaje.fuentes" :key="fuente" size="x-small" variant="outlined">
              {{ fuente }}
            </v-chip>
          </div>
        </div>

        <div v-if="enviando" class="text-body-2 text-medium-emphasis">Consultando datos...</div>
      </div>

      <v-divider />
      <v-alert v-if="error" type="error" variant="tonal" class="ma-4 mb-0">{{ error }}</v-alert>
      <div class="d-flex align-end ga-2 pa-4">
        <v-textarea
          v-model="entrada"
          label="Escribe tu consulta"
          rows="2"
          auto-grow
          max-rows="5"
          hide-details
          maxlength="500"
          @keydown.ctrl.enter.prevent="enviar()"
        />
        <v-btn
          color="primary"
          icon="mdi-send"
          aria-label="Enviar consulta"
          :disabled="!entrada.trim() || enviando"
          :loading="enviando"
          @click="enviar()"
        />
      </div>
      <div class="px-4 pb-3 text-caption text-medium-emphasis">Máximo 500 caracteres · Ctrl + Enter para enviar</div>
    </v-card>
  </v-container>
</template>

<style scoped>
.chatbot-container {
  max-width: 1000px;
}

.chatbot-card {
  display: flex;
  flex-direction: column;
  min-height: min(72vh, 760px);
}

.chatbot-history {
  flex: 1;
  min-height: 360px;
  max-height: 65vh;
  overflow-y: auto;
}

.chat-message {
  max-width: 85%;
  padding: 12px 16px;
  border-radius: 12px;
  white-space: pre-line;
}

.chat-message-user {
  margin-left: auto;
  background: rgb(var(--v-theme-primary));
  color: rgb(var(--v-theme-on-primary));
}

.chat-message-assistant {
  margin-right: auto;
  background: rgb(var(--v-theme-surface-variant));
}

.chat-message-content {
  overflow-wrap: anywhere;
}
</style>
