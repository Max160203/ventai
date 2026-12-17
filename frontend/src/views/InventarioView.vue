<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface Sucursal {
  id_sucursal: number
  nombre: string
}

interface Almacen {
  id_almacen: number
  id_sucursal: number
  codigo: string
  nombre: string
}

interface Producto {
  id_producto: number
  codigo: string
  nombre: string
  unidad_medida: string
}

interface Existencia {
  id_existencia: number
  id_sucursal: number
  id_almacen: number
  almacen: string
  id_producto: number
  codigo_producto: string
  producto: string
  unidad_medida: string
  cantidad: string
  stock_minimo_efectivo: string
  stock_bajo: boolean
  actualizado_en: string
}

interface Movimiento {
  id_movimiento: number
  id_sucursal: number
  id_almacen: number
  almacen: string
  codigo_producto: string
  producto: string
  tipo: string
  cantidad: string
  motivo: string
  fecha: string
}

const session = useSessionStore()
const esGlobal = computed(() => session.usuario?.rol === 'ADMIN_GENERAL')
const soloConsulta = computed(() => session.usuario?.rol === 'GERENTE')
const puedeAjustar = computed(
  () => !soloConsulta.value && (session.usuario?.permisos.includes('inventario.ajustar') ?? false),
)

const pestaña = ref('existencias')
const sucursales = ref<Sucursal[]>([])
const almacenes = ref<Almacen[]>([])
const productos = ref<Producto[]>([])
const existencias = ref<Existencia[]>([])
const movimientos = ref<Movimiento[]>([])
const paginaExistencias = ref(1)
const paginaMovimientos = ref(1)
const paginasExistencias = ref(1)
const paginasMovimientos = ref(1)
const sucursalSeleccionada = ref<number | null>(session.usuario?.id_sucursal ?? null)
const almacenSeleccionado = ref<number | null>(null)
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const exito = ref('')
const ajuste = ref({
  id_almacen: null as number | null,
  id_producto: null as number | null,
  tipo: 'AJUSTE_ENTRADA',
  cantidad: '',
  motivo: '',
})

const opcionesSucursales = computed(() => [
  ...(esGlobal.value ? [{ id_sucursal: null, nombre: 'Todas las sucursales' }] : []),
  ...sucursales.value,
])

function parametrosFiltro(): Record<string, number> {
  const params: Record<string, number> = {}

  if (sucursalSeleccionada.value !== null) {
    params.id_sucursal = sucursalSeleccionada.value
  }

  if (almacenSeleccionado.value !== null) {
    params.id_almacen = almacenSeleccionado.value
  }

  return params
}

function mensajeError(causa: unknown): string {
  if (typeof causa === 'object' && causa !== null && 'response' in causa) {
    const response = (causa as { response?: { data?: { message?: string; mensaje?: string; errors?: Record<string, string[]> } } }).response
    const data = response?.data
    const validationMessage = data?.errors ? Object.values(data.errors).flat()[0] : undefined
    return data?.mensaje ?? data?.message ?? validationMessage ?? 'No se pudo completar la operación.'
  }

  return 'No se pudo completar la operación.'
}

async function cargarSucursales(): Promise<void> {
  const { data } = await api.get('/inventario/sucursales')
  sucursales.value = data.data

  if (!esGlobal.value) {
    sucursalSeleccionada.value = session.usuario?.id_sucursal ?? null
  }
}

async function cargarAlmacenes(): Promise<void> {
  const { data } = await api.get('/inventario/almacenes', {
    params: sucursalSeleccionada.value === null ? {} : { id_sucursal: sucursalSeleccionada.value },
  })
  almacenes.value = data.data
  ajuste.value.id_almacen = almacenes.value[0]?.id_almacen ?? null

  if (almacenSeleccionado.value !== null
    && !almacenes.value.some((almacen) => almacen.id_almacen === almacenSeleccionado.value)) {
    almacenSeleccionado.value = null
  }
}

async function cargarProductos(): Promise<void> {
  const { data } = await api.get('/inventario/productos')
  productos.value = data.data
}

async function cargarDatos(): Promise<void> {
  cargando.value = true
  error.value = ''

  try {
    const params = parametrosFiltro()
    const [existenciasResponse, movimientosResponse] = await Promise.all([
      api.get('/inventario', { params: { ...params, page: paginaExistencias.value, por_pagina: 15 } }),
      api.get('/inventario/movimientos', { params: { ...params, page: paginaMovimientos.value, por_pagina: 15 } }),
    ])

    existencias.value = existenciasResponse.data.data
    movimientos.value = movimientosResponse.data.data
    paginasExistencias.value = existenciasResponse.data.meta.last_page
    paginasMovimientos.value = movimientosResponse.data.meta.last_page
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

async function cargarTodo(): Promise<void> {
  cargando.value = true
  error.value = ''

  try {
    await Promise.all([cargarSucursales(), cargarProductos()])
    await cargarAlmacenes()
    await cargarDatos()
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

async function guardarAjuste(): Promise<void> {
  if (ajuste.value.id_almacen === null || ajuste.value.id_producto === null) {
    error.value = 'Selecciona un almacén y un producto.'
    return
  }

  guardando.value = true
  error.value = ''
  exito.value = ''

  try {
    await api.post('/inventario/ajustes', {
      ...ajuste.value,
      id_almacen: ajuste.value.id_almacen,
      id_producto: ajuste.value.id_producto,
      ...(sucursalSeleccionada.value === null ? {} : { id_sucursal: sucursalSeleccionada.value }),
    })
    exito.value = 'El ajuste de inventario se registró correctamente.'
    ajuste.value.cantidad = ''
    ajuste.value.motivo = ''
    await cargarDatos()
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    guardando.value = false
  }
}

function fechaLocal(fecha: string): string {
  return new Intl.DateTimeFormat('es-BO', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'America/La_Paz',
  }).format(new Date(fecha))
}

watch(sucursalSeleccionada, async () => {
  if (!esGlobal.value) return
  try {
    almacenSeleccionado.value = null
    paginaExistencias.value = 1
    paginaMovimientos.value = 1
    await cargarAlmacenes()
    await cargarDatos()
  } catch (causa) {
    error.value = mensajeError(causa)
  }
})

watch(almacenSeleccionado, () => {
  paginaExistencias.value = 1
  paginaMovimientos.value = 1
  void cargarDatos()
})

watch(paginaExistencias, () => void cargarDatos())
watch(paginaMovimientos, () => void cargarDatos())

onMounted(cargarTodo)
</script>

<template>
  <v-container fluid>
    <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
      <div>
        <h1 class="text-h5">Inventario</h1>
        <p class="text-body-2 text-medium-emphasis">Existencias y movimientos por sucursal y almacén</p>
      </div>
      <div class="d-flex flex-wrap ga-3">
        <v-select
          v-if="esGlobal"
          v-model="sucursalSeleccionada"
          :items="opcionesSucursales"
          item-title="nombre"
          item-value="id_sucursal"
          label="Sucursal"
          clearable
          density="comfortable"
          hide-details
          style="min-width: 220px"
        />
        <v-select
          v-model="almacenSeleccionado"
          :items="almacenes"
          item-title="nombre"
          item-value="id_almacen"
          label="Almacén"
          clearable
          density="comfortable"
          hide-details
          style="min-width: 200px"
        />
      </div>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-4">{{ error }}</v-alert>
    <v-alert v-if="exito" type="success" variant="tonal" class="mb-4">{{ exito }}</v-alert>
    <v-progress-linear v-if="cargando" indeterminate class="mb-3" />

    <v-tabs v-model="pestaña" color="primary">
      <v-tab value="existencias">Existencias</v-tab>
      <v-tab v-if="puedeAjustar" value="ajustes">Ajustes</v-tab>
      <v-tab value="movimientos">Historial de movimientos</v-tab>
    </v-tabs>

    <v-window v-model="pestaña" class="mt-4">
      <v-window-item value="existencias">
        <v-card>
          <v-table>
            <thead>
              <tr>
                <th>Producto</th>
                <th>Almacén</th>
                <th>Existencia</th>
                <th>Mínimo efectivo</th>
                <th>Estado</th>
                <th>Actualizado</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="fila in existencias" :key="fila.id_existencia">
                <td>{{ fila.codigo_producto }} — {{ fila.producto }}</td>
                <td>{{ fila.almacen }}</td>
                <td>{{ fila.cantidad }} {{ fila.unidad_medida }}</td>
                <td>{{ fila.stock_minimo_efectivo }} {{ fila.unidad_medida }}</td>
                <td>
                  <v-chip size="small" :color="fila.stock_bajo ? 'error' : 'success'">
                    {{ fila.stock_bajo ? 'Stock bajo' : 'Normal' }}
                  </v-chip>
                </td>
                <td>{{ fechaLocal(fila.actualizado_en) }}</td>
              </tr>
              <tr v-if="existencias.length === 0">
                <td colspan="6" class="text-center text-medium-emphasis">No hay existencias para los filtros seleccionados.</td>
              </tr>
            </tbody>
          </v-table>
          <v-pagination
            v-if="paginasExistencias > 1"
            v-model="paginaExistencias"
            :length="paginasExistencias"
            class="py-3"
          />
        </v-card>
      </v-window-item>

      <v-window-item v-if="puedeAjustar" value="ajustes">
        <v-card max-width="760">
          <v-card-title>Registrar ajuste</v-card-title>
          <v-card-text>
            <v-form @submit.prevent="guardarAjuste">
              <v-select
                v-model="ajuste.tipo"
                :items="[
                  { title: 'Entrada', value: 'AJUSTE_ENTRADA' },
                  { title: 'Salida', value: 'AJUSTE_SALIDA' },
                ]"
                label="Tipo de ajuste"
                required
              />
              <v-select
                v-model="ajuste.id_almacen"
                :items="almacenes"
                item-title="nombre"
                item-value="id_almacen"
                label="Almacén"
                required
              />
              <v-select
                v-model="ajuste.id_producto"
                :items="productos"
                :item-title="(producto: Producto) => `${producto.codigo} — ${producto.nombre}`"
                item-value="id_producto"
                label="Producto"
                required
              />
              <v-text-field
                v-model="ajuste.cantidad"
                label="Cantidad"
                type="number"
                min="0.001"
                step="0.001"
                required
              />
              <v-textarea v-model="ajuste.motivo" label="Motivo" rows="3" maxlength="1000" required />
              <v-btn color="primary" type="submit" :loading="guardando">Registrar ajuste</v-btn>
            </v-form>
          </v-card-text>
        </v-card>
      </v-window-item>

      <v-window-item value="movimientos">
        <v-card>
          <v-table>
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Producto</th>
                <th>Almacén</th>
                <th>Tipo</th>
                <th>Cantidad</th>
                <th>Motivo</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="movimiento in movimientos" :key="movimiento.id_movimiento">
                <td>{{ fechaLocal(movimiento.fecha) }}</td>
                <td>{{ movimiento.codigo_producto }} — {{ movimiento.producto }}</td>
                <td>{{ movimiento.almacen }}</td>
                <td>{{ movimiento.tipo }}</td>
                <td>{{ movimiento.cantidad }}</td>
                <td>{{ movimiento.motivo }}</td>
              </tr>
              <tr v-if="movimientos.length === 0">
                <td colspan="6" class="text-center text-medium-emphasis">No hay movimientos para los filtros seleccionados.</td>
              </tr>
            </tbody>
          </v-table>
          <v-pagination
            v-if="paginasMovimientos > 1"
            v-model="paginaMovimientos"
            :length="paginasMovimientos"
            class="py-3"
          />
        </v-card>
      </v-window-item>
    </v-window>
  </v-container>
</template>
