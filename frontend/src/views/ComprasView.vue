<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface Producto {
  id_producto: number
  codigo: string
  nombre: string
  costo_referencial: string
  estado: string
}

interface Almacen {
  id_almacen: number
  id_sucursal: number
  nombre: string
}

interface Sucursal {
  id_sucursal: number
  nombre: string
}

interface Proveedor {
  id_proveedor: number
  razon_social: string
  estado: boolean
}

interface Compra {
  id_compra: number
  id_sucursal: number
  numero: string
  fecha: string
  estado: string
  total: string
  proveedor: string
}

interface LineaCompra {
  id_producto: number | null
  cantidad: string
  costo_unitario: string
}

const session = useSessionStore()
const permisos = computed(() => session.usuario?.permisos ?? [])
const soloConsulta = computed(() => session.usuario?.rol === 'GERENTE')
const puedeGestionar = computed(() => !soloConsulta.value && permisos.value.includes('compras.gestionar'))
const puedeRecibir = computed(() => !soloConsulta.value && permisos.value.includes('compras.gestionar'))
const puedeAnular = computed(() => !soloConsulta.value && permisos.value.includes('compras.gestionar'))
const esGlobal = computed(() => session.usuario?.rol === 'ADMIN_GENERAL')

const compras = ref<Compra[]>([])
const productos = ref<Producto[]>([])
const almacenes = ref<Almacen[]>([])
const sucursales = ref<Sucursal[]>([])
const proveedores = ref<Proveedor[]>([])
const sucursal = ref<number | null>(session.usuario?.id_sucursal ?? null)
const pagina = ref(1)
const ultimaPagina = ref(1)
const buscando = ref('')
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const exito = ref('')
const formularioAbierto = ref(false)
const compra = ref({
  id_almacen: null as number | null,
  id_proveedor: null as number | null,
  observacion: '',
  items: [{ id_producto: null, cantidad: '1', costo_unitario: '0' }] as LineaCompra[],
})

const productosActivos = computed(() => productos.value.filter((producto) => producto.estado === 'ACTIVO'))
const almacenesVisibles = computed(() => almacenes.value.filter((almacen) =>
  sucursal.value === null || almacen.id_sucursal === sucursal.value))
const totalEstimado = computed(() => compra.value.items.reduce(
  (total, linea) => total + Number(linea.cantidad || 0) * Number(linea.costo_unitario || 0),
  0,
))

function mensajeError(causa: unknown): string {
  if (typeof causa === 'object' && causa !== null && 'response' in causa) {
    const response = (causa as { response?: { data?: { message?: string; mensaje?: string; errors?: Record<string, string[]> } } }).response
    const data = response?.data
    const validacion = data?.errors ? Object.values(data.errors).flat()[0] : undefined
    return data?.mensaje ?? data?.message ?? validacion ?? 'No se pudo completar la operación.'
  }
  return 'No se pudo completar la operación.'
}

function formatoBs(importe: string | number): string {
  return new Intl.NumberFormat('es-BO', { style: 'currency', currency: 'BOB' }).format(Number(importe))
}

function parametros(): Record<string, string | number> {
  const params: Record<string, string | number> = { page: pagina.value, por_pagina: 15 }
  if (sucursal.value !== null) params.id_sucursal = sucursal.value
  if (buscando.value.trim()) params.buscar = buscando.value.trim()
  return params
}

async function cargarCatalogos(): Promise<void> {
  const llamadas = [
    api.get('/inventario/productos'),
    api.get('/inventario/almacenes', { params: sucursal.value === null ? {} : { id_sucursal: sucursal.value } }),
    api.get('/proveedores', { params: { por_pagina: 100 } }),
  ]
  if (esGlobal.value) llamadas.push(api.get('/inventario/sucursales'))

  const respuestas = await Promise.all(llamadas)
  productos.value = respuestas[0].data.data
  almacenes.value = respuestas[1].data.data
  proveedores.value = respuestas[2].data.data.filter((proveedor: Proveedor) => proveedor.estado)
  if (esGlobal.value) sucursales.value = respuestas[3].data.data
  if (compra.value.id_almacen === null) {
    compra.value.id_almacen = almacenesVisibles.value[0]?.id_almacen ?? null
  }
  if (compra.value.items[0]?.costo_unitario === '0') {
    const producto = productosActivos.value[0]
    if (producto) {
      compra.value.items[0].id_producto = producto.id_producto
      compra.value.items[0].costo_unitario = producto.costo_referencial
    }
  }
}

async function cargarCompras(): Promise<void> {
  const { data } = await api.get('/compras', { params: parametros() })
  compras.value = data.data
  ultimaPagina.value = data.meta.last_page
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = ''
  try {
    await Promise.all([cargarCatalogos(), cargarCompras()])
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

function cambiarProducto(indice: number): void {
  const linea = compra.value.items[indice]
  const producto = productos.value.find((item) => item.id_producto === linea.id_producto)
  if (producto) linea.costo_unitario = producto.costo_referencial
}

function agregarLinea(): void {
  compra.value.items.push({ id_producto: null, cantidad: '1', costo_unitario: '0' })
}

function quitarLinea(indice: number): void {
  if (compra.value.items.length > 1) compra.value.items.splice(indice, 1)
}

async function guardarCompra(): Promise<void> {
  if (compra.value.id_almacen === null
    || compra.value.id_proveedor === null
    || compra.value.items.some((item) => item.id_producto === null)) {
    error.value = 'Selecciona un almacén, un proveedor y un producto en cada línea.'
    return
  }

  guardando.value = true
  error.value = ''
  exito.value = ''
  try {
    await api.post('/compras', {
      ...(sucursal.value === null ? {} : { id_sucursal: sucursal.value }),
      id_almacen: compra.value.id_almacen,
      id_proveedor: compra.value.id_proveedor,
      observacion: compra.value.observacion,
      items: compra.value.items.map((item) => ({
        id_producto: item.id_producto,
        cantidad: item.cantidad,
        costo_unitario: item.costo_unitario,
      })),
    })
    exito.value = 'Compra registrada. El inventario cambiará al recibirla.'
    formularioAbierto.value = false
    compra.value.items = [{ id_producto: null, cantidad: '1', costo_unitario: '0' }]
    compra.value.observacion = ''
    await cargarCompras()
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    guardando.value = false
  }
}

async function recibir(item: Compra): Promise<void> {
  if (!window.confirm(`¿Registrar la recepción de la compra ${item.numero}? El stock aumentará.`)) return
  error.value = ''
  try {
    await api.patch(`/compras/${item.id_compra}/recibir`)
    exito.value = `Compra ${item.numero} recibida.`
    await cargarCompras()
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

async function anular(item: Compra): Promise<void> {
  if (!window.confirm(`¿Anular la compra ${item.numero}? Si fue recibida, se retirará del stock disponible.`)) return
  error.value = ''
  try {
    await api.patch(`/compras/${item.id_compra}/anular`)
    exito.value = `Compra ${item.numero} anulada.`
    await cargarCompras()
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

async function imprimir(item: Compra): Promise<void> {
  error.value = ''
  try {
    const { data } = await api.get(`/compras/${item.id_compra}/comprobante`, { responseType: 'blob' })
    const url = URL.createObjectURL(data)
    if (!window.open(url, '_blank')) throw new Error('El navegador bloqueó la ventana de impresión.')
    window.setTimeout(() => URL.revokeObjectURL(url), 60_000)
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

async function cambiarSucursal(): Promise<void> {
  pagina.value = 1
  compra.value.id_almacen = null
  try {
    await cargarCatalogos()
    await cargarCompras()
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

onMounted(cargar)
</script>

<template>
  <v-container fluid>
    <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
      <div>
        <h1 class="text-h5">Compras</h1>
        <p class="text-body-2 text-medium-emphasis">Recepción de compras y movimientos de inventario</p>
      </div>
      <div class="d-flex ga-2">
        <v-select
          v-if="esGlobal"
          v-model="sucursal"
          :items="[{ id_sucursal: null, nombre: 'Todas las sucursales' }, ...sucursales]"
          item-title="nombre"
          item-value="id_sucursal"
          label="Sucursal"
          clearable
          hide-details
          style="min-width: 220px"
          @update:model-value="cambiarSucursal"
        />
        <v-btn v-if="puedeGestionar" color="primary" prepend-icon="mdi-plus" @click="formularioAbierto = !formularioAbierto">
          Nueva compra
        </v-btn>
      </div>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-3">{{ error }}</v-alert>
    <v-alert v-if="exito" type="success" variant="tonal" class="mb-3">{{ exito }}</v-alert>

    <v-card v-if="formularioAbierto" class="mb-4">
      <v-card-title>Registrar compra</v-card-title>
      <v-card-text>
        <v-form @submit.prevent="guardarCompra">
          <div class="d-flex flex-wrap ga-3">
            <v-select
              v-if="esGlobal"
              v-model="sucursal"
              :items="sucursales"
              item-title="nombre"
              item-value="id_sucursal"
              label="Sucursal de la compra"
              required
              style="min-width: 220px"
              @update:model-value="cambiarSucursal"
            />
            <v-select v-model="compra.id_almacen" :items="almacenesVisibles" item-title="nombre" item-value="id_almacen" label="Almacén" required style="min-width: 240px" />
            <v-select v-model="compra.id_proveedor" :items="proveedores" item-title="razon_social" item-value="id_proveedor" label="Proveedor" required style="min-width: 240px" />
          </div>
          <div v-for="(linea, indice) in compra.items" :key="indice" class="d-flex flex-wrap align-center ga-3">
            <v-select
              v-model="linea.id_producto"
              :items="productosActivos"
              :item-title="(producto: Producto) => `${producto.codigo} — ${producto.nombre}`"
              item-value="id_producto"
              label="Producto"
              required
              style="min-width: 280px; flex: 1"
              @update:model-value="cambiarProducto(indice)"
            />
            <v-text-field v-model="linea.cantidad" type="number" min="0.001" step="0.001" label="Cantidad" required style="max-width: 140px" />
            <v-text-field v-model="linea.costo_unitario" type="number" min="0" step="0.01" label="Costo unitario (Bs)" required style="max-width: 180px" />
            <v-btn icon="mdi-delete" aria-label="Quitar línea" variant="text" @click="quitarLinea(indice)" />
          </div>
          <v-textarea v-model="compra.observacion" label="Observación" rows="2" />
          <div class="d-flex flex-wrap align-center justify-space-between ga-3">
            <div class="d-flex ga-3">
              <v-btn variant="tonal" prepend-icon="mdi-plus" @click="agregarLinea">Agregar producto</v-btn>
              <v-btn variant="text" @click="formularioAbierto = false">Cancelar</v-btn>
            </div>
            <strong>Total estimado: {{ formatoBs(totalEstimado) }}</strong>
            <v-btn color="primary" type="submit" :loading="guardando">Registrar compra</v-btn>
          </div>
          <p class="text-caption text-medium-emphasis mt-2">Registrar la compra no modifica existencias; el stock cambia al recibirla.</p>
        </v-form>
      </v-card-text>
    </v-card>

    <v-card>
      <v-card-text class="d-flex flex-wrap ga-3">
        <v-text-field v-model="buscando" label="Buscar por número" prepend-inner-icon="mdi-magnify" hide-details style="max-width: 360px" />
        <v-btn variant="tonal" @click="pagina = 1; cargarCompras()">Buscar</v-btn>
      </v-card-text>
      <v-progress-linear v-if="cargando" indeterminate />
      <v-table>
        <thead><tr><th>Fecha</th><th>Número</th><th>Proveedor</th><th>Estado</th><th>Total</th><th>Acciones</th></tr></thead>
        <tbody>
          <tr v-for="item in compras" :key="item.id_compra">
            <td>{{ new Date(item.fecha).toLocaleString('es-BO', { timeZone: 'America/La_Paz' }) }}</td>
            <td>{{ item.numero }}</td>
            <td>{{ item.proveedor }}</td>
            <td><v-chip size="small" :color="item.estado === 'ANULADA' ? 'error' : item.estado === 'RECIBIDA' ? 'success' : 'warning'">{{ item.estado }}</v-chip></td>
            <td>{{ formatoBs(item.total) }}</td>
            <td class="text-no-wrap">
              <v-btn icon="mdi-printer-outline" aria-label="Imprimir comprobante interno" variant="text" @click="imprimir(item)" />
              <v-btn
                v-if="puedeRecibir && item.estado === 'REGISTRADA'"
                icon="mdi-package-down"
                aria-label="Recibir compra"
                color="success"
                variant="text"
                @click="recibir(item)"
              />
              <v-btn
                v-if="puedeAnular && ['REGISTRADA', 'RECIBIDA'].includes(item.estado)"
                icon="mdi-cancel"
                aria-label="Anular compra"
                color="error"
                variant="text"
                @click="anular(item)"
              />
            </td>
          </tr>
          <tr v-if="compras.length === 0"><td colspan="6" class="text-center text-medium-emphasis">No hay compras registradas.</td></tr>
        </tbody>
      </v-table>
      <v-pagination v-if="ultimaPagina > 1" v-model="pagina" :length="ultimaPagina" @update:model-value="cargarCompras" />
    </v-card>
  </v-container>
</template>
