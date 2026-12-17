<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface Sucursal {
  id_sucursal: number
  nombre: string
}

type FilaReporte = Record<string, string | number | null>

const session = useSessionStore()
const esGlobal = computed(() => session.usuario?.rol === 'ADMIN_GENERAL')
const puedeListarSucursales = computed(() => session.usuario?.permisos.includes('inventario.ver') ?? false)
const sucursales = ref<Sucursal[]>([])
const tipo = ref('existencias')
const idSucursal = ref<number | null>(null)
const desde = ref('')
const hasta = ref('')
const estado = ref('')
const filas = ref<FilaReporte[]>([])
const columnas = computed(() => filas.value.length ? Object.keys(filas.value[0]) : columnasPorTipo[tipo.value])
const pagina = ref(1)
const ultimaPagina = ref(1)
const cargando = ref(false)
const exportando = ref(false)
const error = ref('')

const tiposReporte = [
  { title: 'Existencias por sucursal y almacén', value: 'existencias' },
  { title: 'Stock bajo el mínimo', value: 'stock-bajo' },
  { title: 'Ventas por día y vendedor', value: 'ventas' },
  { title: 'Compras por proveedor', value: 'compras' },
  { title: 'Transferencias', value: 'transferencias' },
]

const columnasPorTipo: Record<string, string[]> = {
  existencias: ['id_sucursal', 'sucursal', 'id_almacen', 'almacen', 'id_producto', 'codigo_producto', 'producto', 'unidad_medida', 'cantidad', 'stock_minimo_efectivo'],
  'stock-bajo': ['id_sucursal', 'sucursal', 'id_almacen', 'almacen', 'id_producto', 'codigo_producto', 'producto', 'unidad_medida', 'cantidad', 'stock_minimo_efectivo'],
  ventas: ['id_sucursal', 'sucursal', 'id_usuario', 'fecha', 'vendedor', 'cantidad_ventas', 'total_bs'],
  compras: ['id_sucursal', 'sucursal', 'id_proveedor', 'proveedor', 'cantidad_compras', 'total_bs'],
  transferencias: ['id_transferencia', 'codigo', 'sucursal_origen', 'sucursal_destino', 'fecha_solicitud', 'estado', 'fecha_envio', 'fecha_recepcion'],
}

function mensajeError(causa: unknown): string {
  if (typeof causa === 'object' && causa !== null && 'response' in causa) {
    const response = (causa as { response?: { data?: { message?: string; mensaje?: string; errors?: Record<string, string[]> } } }).response
    const data = response?.data
    const validacion = data?.errors ? Object.values(data.errors).flat()[0] : undefined
    return data?.mensaje ?? data?.message ?? validacion ?? 'No se pudo completar el reporte.'
  }
  return 'No se pudo completar el reporte.'
}

function parametros(): Record<string, string | number> {
  const params: Record<string, string | number> = { page: pagina.value, por_pagina: 25 }
  if (idSucursal.value !== null) params.id_sucursal = idSucursal.value
  if (desde.value) params.desde = desde.value
  if (hasta.value) params.hasta = hasta.value
  if (tipo.value === 'transferencias' && estado.value) params.estado = estado.value
  return params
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
    const { data } = await api.get(`/reportes/${tipo.value}`, { params: parametros() })
    filas.value = data.data
    ultimaPagina.value = data.last_page
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

async function exportarCsv(): Promise<void> {
  exportando.value = true
  error.value = ''
  try {
    const { data } = await api.get(`/reportes/${tipo.value}/csv`, {
      params: {
        id_sucursal: idSucursal.value ?? undefined,
        desde: desde.value || undefined,
        hasta: hasta.value || undefined,
        estado: tipo.value === 'transferencias' ? estado.value || undefined : undefined,
      },
      responseType: 'blob',
    })
    const url = URL.createObjectURL(data)
    const enlace = document.createElement('a')
    enlace.href = url
    enlace.download = `inventia_${tipo.value}.csv`
    document.body.appendChild(enlace)
    enlace.click()
    enlace.remove()
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    exportando.value = false
  }
}

function presentar(valor: string | number | null): string {
  if (valor === null) return '—'
  return String(valor)
}

async function cambiarFiltros(): Promise<void> {
  pagina.value = 1
  await cargar()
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
    <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
      <div>
        <h1 class="text-h5">Reportes</h1>
        <p class="text-body-2 text-medium-emphasis">Consultas por sucursal con exportación CSV</p>
      </div>
      <v-btn color="primary" prepend-icon="mdi-download" :loading="exportando" @click="exportarCsv">Exportar CSV</v-btn>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-3">{{ error }}</v-alert>
    <v-card>
      <v-card-text class="d-flex flex-wrap align-center ga-3">
        <v-select
          v-model="tipo"
          :items="tiposReporte"
          label="Reporte"
          hide-details
          style="min-width: 260px"
          @update:model-value="cambiarFiltros"
        />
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
          v-if="tipo === 'transferencias'"
          v-model="estado"
          :items="[
            { title: 'Todos los estados', value: '' },
            { title: 'Solicitada', value: 'SOLICITADA' },
            { title: 'Autorizada', value: 'AUTORIZADA' },
            { title: 'Enviada', value: 'ENVIADA' },
            { title: 'Recibida', value: 'RECIBIDA' },
            { title: 'Rechazada', value: 'RECHAZADA' },
            { title: 'Cancelada', value: 'CANCELADA' },
          ]"
          label="Estado"
          hide-details
          style="min-width: 200px"
          @update:model-value="cambiarFiltros"
        />
        <v-text-field v-model="desde" type="date" label="Desde" hide-details style="max-width: 180px" />
        <v-text-field v-model="hasta" type="date" label="Hasta" hide-details style="max-width: 180px" />
        <v-btn variant="tonal" @click="cambiarFiltros">Consultar</v-btn>
      </v-card-text>
      <v-progress-linear v-if="cargando" indeterminate />
      <v-table>
        <thead>
          <tr><th v-for="columna in columnas" :key="columna">{{ columna.replaceAll('_', ' ') }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="(fila, indice) in filas" :key="indice">
            <td v-for="columna in columnas" :key="columna">{{ presentar(fila[columna]) }}</td>
          </tr>
          <tr v-if="filas.length === 0"><td class="text-center text-medium-emphasis">Sin datos para los filtros seleccionados.</td></tr>
        </tbody>
      </v-table>
      <v-pagination v-if="ultimaPagina > 1" v-model="pagina" :length="ultimaPagina" @update:model-value="cargar" />
    </v-card>
  </v-container>
</template>
