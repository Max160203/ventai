<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface RegistroAuditoria {
  id_auditoria: number
  id_usuario: number
  usuario: string
  id_sucursal: number | null
  sucursal: string | null
  tabla_afectada: string
  id_registro: number
  accion: string
  detalle: string
  fecha: string
  direccion_ip: string | null
}

interface Sucursal {
  id_sucursal: number
  nombre: string
}

const session = useSessionStore()
const esGlobal = computed(() => session.usuario?.rol === 'ADMIN_GENERAL')
const puedeListarSucursales = computed(() => session.usuario?.permisos.includes('inventario.ver') ?? false)
const registros = ref<RegistroAuditoria[]>([])
const sucursales = ref<Sucursal[]>([])
const idSucursal = ref<number | null>(null)
const accion = ref('')
const tabla = ref('')
const desde = ref('')
const hasta = ref('')
const pagina = ref(1)
const ultimaPagina = ref(1)
const cargando = ref(false)
const error = ref('')

function mensajeError(causa: unknown): string {
  if (typeof causa === 'object' && causa !== null && 'response' in causa) {
    const response = (causa as { response?: { data?: { message?: string; mensaje?: string; errors?: Record<string, string[]> } } }).response
    const data = response?.data
    const validacion = data?.errors ? Object.values(data.errors).flat()[0] : undefined
    return data?.mensaje ?? data?.message ?? validacion ?? 'No se pudo cargar la bitácora.'
  }
  return 'No se pudo cargar la bitácora.'
}

async function cargarSucursales(): Promise<void> {
  if (!esGlobal.value || !puedeListarSucursales.value) return
  const { data } = await api.get('/inventario/sucursales')
  sucursales.value = data.data
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = ''
  try {
    const params: Record<string, string | number> = { page: pagina.value, por_pagina: 25 }
    if (idSucursal.value !== null) params.id_sucursal = idSucursal.value
    if (accion.value.trim()) params.accion = accion.value.trim()
    if (tabla.value.trim()) params.tabla_afectada = tabla.value.trim()
    if (desde.value) params.desde = desde.value
    if (hasta.value) params.hasta = hasta.value
    const { data } = await api.get('/bitacora', { params })
    registros.value = data.data
    ultimaPagina.value = data.meta.last_page
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

async function cambiarFiltros(): Promise<void> {
  pagina.value = 1
  await cargar()
}

function fechaLocal(fecha: string): string {
  return new Intl.DateTimeFormat('es-BO', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'America/La_Paz',
  }).format(new Date(fecha))
}

function detalleBreve(detalle: string): string {
  return detalle
}

onMounted(async () => {
  let errorSucursales = ''
  try {
    await cargarSucursales()
  } catch (causa) {
    errorSucursales = mensajeError(causa)
  }
  await cargar()
  if (errorSucursales) error.value = errorSucursales
})
</script>

<template>
  <v-container fluid>
    <div class="mb-4">
      <h1 class="text-h5">Bitácora de auditoría</h1>
      <p class="text-body-2 text-medium-emphasis">Historial de operaciones con alcance por sucursal</p>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-3">{{ error }}</v-alert>
    <v-card>
      <v-card-text class="d-flex flex-wrap ga-3">
        <v-select
          v-if="esGlobal && puedeListarSucursales"
          v-model="idSucursal"
          :items="[{ id_sucursal: null, nombre: 'Todas las sucursales' }, ...sucursales]"
          item-title="nombre"
          item-value="id_sucursal"
          label="Sucursal"
          clearable
          hide-details
          style="min-width: 220px"
          @update:model-value="cambiarFiltros"
        />
        <v-text-field v-model="accion" label="Acción" hide-details style="max-width: 200px" />
        <v-text-field v-model="tabla" label="Tabla" hide-details style="max-width: 200px" />
        <v-text-field v-model="desde" type="date" label="Desde" hide-details style="max-width: 180px" />
        <v-text-field v-model="hasta" type="date" label="Hasta" hide-details style="max-width: 180px" />
        <v-btn variant="tonal" @click="cambiarFiltros">Filtrar</v-btn>
      </v-card-text>
      <v-progress-linear v-if="cargando" indeterminate />
      <v-table>
        <thead>
          <tr><th>Fecha</th><th>Usuario</th><th>Sucursal</th><th>Operación</th><th>Registro</th><th>Detalle</th></tr>
        </thead>
        <tbody>
          <tr v-for="registro in registros" :key="registro.id_auditoria">
            <td>{{ fechaLocal(registro.fecha) }}</td>
            <td>{{ registro.usuario ?? registro.id_usuario }}</td>
            <td>{{ registro.sucursal ?? 'Global' }}</td>
            <td>{{ registro.accion }} · {{ registro.tabla_afectada }}</td>
            <td>{{ registro.id_registro }}</td>
            <td class="text-truncate" style="max-width: 360px" :title="detalleBreve(registro.detalle)">{{ detalleBreve(registro.detalle) }}</td>
          </tr>
          <tr v-if="registros.length === 0"><td colspan="6" class="text-center text-medium-emphasis">No hay registros para los filtros seleccionados.</td></tr>
        </tbody>
      </v-table>
      <v-pagination v-if="ultimaPagina > 1" v-model="pagina" :length="ultimaPagina" @update:model-value="cargar" />
    </v-card>
  </v-container>
</template>
