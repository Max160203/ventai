<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface Alerta {
  id_alerta: number
  id_sucursal: number
  sucursal: string
  id_almacen: number
  almacen: string
  id_producto: number
  codigo_producto: string
  producto: string
  cantidad_actual: string
  stock_minimo: string
  tipo: string
  fecha: string
  estado: string
}

interface Sucursal {
  id_sucursal: number
  nombre: string
}

const session = useSessionStore()
const esGlobal = computed(() => session.usuario?.rol === 'ADMIN_GENERAL')
const puedeListarSucursales = computed(() => session.usuario?.permisos.includes('inventario.ver') ?? false)
const alertas = ref<Alerta[]>([])
const sucursales = ref<Sucursal[]>([])
const idSucursal = ref<number | null>(null)
const tipo = ref('')
const estado = ref('PENDIENTE')
const pagina = ref(1)
const ultimaPagina = ref(1)
const cargando = ref(false)
const error = ref('')

function mensajeError(causa: unknown): string {
  if (typeof causa === 'object' && causa !== null && 'response' in causa) {
    const response = (causa as { response?: { data?: { message?: string; mensaje?: string } } }).response
    return response?.data?.mensaje ?? response?.data?.message ?? 'No se pudieron cargar las alertas.'
  }
  return 'No se pudieron cargar las alertas.'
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
    if (tipo.value) params.tipo = tipo.value
    if (estado.value) params.estado = estado.value
    const { data } = await api.get('/alertas', { params })
    alertas.value = data.data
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
      <h1 class="text-h5">Alertas de inventario</h1>
      <p class="text-body-2 text-medium-emphasis">Stock mínimo y baja rotación por sucursal y almacén</p>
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
        <v-select
          v-model="tipo"
          :items="[
            { title: 'Todos los tipos', value: '' },
            { title: 'Stock mínimo', value: 'STOCK_MINIMO' },
            { title: 'Baja rotación', value: 'BAJA_ROTACION' },
          ]"
          label="Tipo"
          hide-details
          style="min-width: 200px"
          @update:model-value="cambiarFiltros"
        />
        <v-select
          v-model="estado"
          :items="[
            { title: 'Pendientes', value: 'PENDIENTE' },
            { title: 'Atendidas / resueltas', value: 'ATENDIDA' },
            { title: 'Todos', value: '' },
          ]"
          label="Estado"
          hide-details
          style="min-width: 200px"
          @update:model-value="cambiarFiltros"
        />
      </v-card-text>
      <v-progress-linear v-if="cargando" indeterminate />
      <v-table>
        <thead>
          <tr><th>Fecha</th><th>Sucursal</th><th>Almacén</th><th>Producto</th><th>Tipo</th><th>Actual</th><th>Mínimo</th><th>Estado</th></tr>
        </thead>
        <tbody>
          <tr v-for="alerta in alertas" :key="alerta.id_alerta">
            <td>{{ fechaLocal(alerta.fecha) }}</td>
            <td>{{ alerta.sucursal }}</td>
            <td>{{ alerta.almacen }}</td>
            <td>{{ alerta.codigo_producto }} — {{ alerta.producto }}</td>
            <td>{{ alerta.tipo === 'STOCK_MINIMO' ? 'Stock mínimo' : 'Baja rotación' }}</td>
            <td>{{ alerta.cantidad_actual }}</td>
            <td>{{ alerta.stock_minimo }}</td>
            <td><v-chip size="small" :color="alerta.estado === 'PENDIENTE' ? 'warning' : 'success'">{{ alerta.estado }}</v-chip></td>
          </tr>
          <tr v-if="alertas.length === 0"><td colspan="8" class="text-center text-medium-emphasis">No hay alertas para los filtros seleccionados.</td></tr>
        </tbody>
      </v-table>
      <v-pagination v-if="ultimaPagina > 1" v-model="pagina" :length="ultimaPagina" @update:model-value="cargar" />
    </v-card>
  </v-container>
</template>
