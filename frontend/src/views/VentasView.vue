<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface Producto {
  id_producto: number
  codigo: string
  nombre: string
  precio_venta: string
  unidad_medida: string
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

interface Cliente {
  id_cliente: number
  nombre: string
  estado: boolean
}

interface DetalleVenta {
  id_producto: number
  producto: string
  cantidad: string
  subtotal: string
}

interface Venta {
  id_venta: number
  id_sucursal: number
  numero: string
  fecha: string
  estado: string
  total: string
  cliente: string | null
  detalles?: DetalleVenta[]
}

interface LineaVenta {
  id_producto: number | null
  cantidad: string
  descuento: string
}

const session = useSessionStore()
const permisos = computed(() => session.usuario?.permisos ?? [])
const soloConsulta = computed(() => session.usuario?.rol === 'GERENTE')
const puedeCrear = computed(() => !soloConsulta.value && permisos.value.includes('ventas.crear'))
const puedeAnular = computed(() => !soloConsulta.value && permisos.value.includes('ventas.anular'))
const esGlobal = computed(() => session.usuario?.rol === 'ADMIN_GENERAL')
const puedeElegirSucursal = computed(() => esGlobal.value)

const ventas = ref<Venta[]>([])
const productos = ref<Producto[]>([])
const almacenes = ref<Almacen[]>([])
const sucursales = ref<Sucursal[]>([])
const clientes = ref<Cliente[]>([])
const sucursal = ref<number | null>(session.usuario?.id_sucursal ?? null)
const pagina = ref(1)
const ultimaPagina = ref(1)
const buscando = ref('')
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const exito = ref('')
const formularioAbierto = ref(false)
const venta = ref({
  id_almacen: null as number | null,
  id_cliente: null as number | null,
  metodo_pago: 'EFECTIVO',
  items: [{ id_producto: null, cantidad: '1', descuento: '0' }] as LineaVenta[],
})

const productosActivos = computed(() => productos.value.filter((producto) => producto.estado === 'ACTIVO'))
const almacenesVisibles = computed(() => almacenes.value.filter((almacen) =>
  sucursal.value === null || almacen.id_sucursal === sucursal.value))
const totalEstimado = computed(() => venta.value.items.reduce((total, linea) => {
  const producto = productos.value.find((item) => item.id_producto === linea.id_producto)
  const bruto = Number(linea.cantidad || 0) * Number(producto?.precio_venta ?? 0)
  return total + Math.max(0, bruto - Number(linea.descuento || 0))
}, 0))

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
  ]
  if (permisos.value.includes('ventas.ver')) llamadas.push(api.get('/clientes'))
  if (puedeElegirSucursal.value) llamadas.push(api.get('/inventario/sucursales'))

  const respuestas = await Promise.all(llamadas)
  productos.value = respuestas[0].data.data
  almacenes.value = respuestas[1].data.data
  const clientesRespuesta = permisos.value.includes('ventas.ver') ? respuestas[2] : null
  clientes.value = clientesRespuesta?.data.data.filter((cliente: Cliente) => cliente.estado) ?? []
  if (puedeElegirSucursal.value) {
    const indice = permisos.value.includes('ventas.ver') ? 3 : 2
    sucursales.value = respuestas[indice].data.data
  }
  if (venta.value.id_almacen === null) {
    venta.value.id_almacen = almacenesVisibles.value[0]?.id_almacen ?? null
  }
}

async function cargarVentas(): Promise<void> {
  const { data } = await api.get('/ventas', { params: parametros() })
  ventas.value = data.data
  ultimaPagina.value = data.meta.last_page
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = ''
  try {
    await Promise.all([cargarCatalogos(), cargarVentas()])
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

function agregarLinea(): void {
  venta.value.items.push({ id_producto: null, cantidad: '1', descuento: '0' })
}

function quitarLinea(indice: number): void {
  if (venta.value.items.length > 1) venta.value.items.splice(indice, 1)
}

async function guardarVenta(): Promise<void> {
  if (venta.value.id_almacen === null || venta.value.items.some((item) => item.id_producto === null)) {
    error.value = 'Selecciona un almacén y un producto en cada línea.'
    return
  }

  guardando.value = true
  error.value = ''
  exito.value = ''
  try {
    await api.post('/ventas', {
      ...(sucursal.value === null ? {} : { id_sucursal: sucursal.value }),
      id_almacen: venta.value.id_almacen,
      id_cliente: venta.value.id_cliente,
      metodo_pago: venta.value.metodo_pago,
      items: venta.value.items.map((item) => ({
        id_producto: item.id_producto,
        cantidad: item.cantidad,
        descuento: item.descuento || '0',
      })),
    })
    exito.value = 'Venta registrada y stock actualizado.'
    formularioAbierto.value = false
    venta.value.items = [{ id_producto: null, cantidad: '1', descuento: '0' }]
    await cargarVentas()
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    guardando.value = false
  }
}

async function anularVenta(item: Venta): Promise<void> {
  if (!window.confirm(`¿Anular la venta ${item.numero} y restituir su stock?`)) return
  error.value = ''
  try {
    await api.post(`/ventas/${item.id_venta}/anular`)
    exito.value = `Venta ${item.numero} anulada.`
    await cargarVentas()
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

async function imprimir(item: Venta): Promise<void> {
  error.value = ''
  try {
    const { data } = await api.get(`/ventas/${item.id_venta}/comprobante`, { responseType: 'blob' })
    const url = URL.createObjectURL(data)
    const ventana = window.open(url, '_blank')
    if (!ventana) throw new Error('El navegador bloqueó la ventana de impresión.')
    window.setTimeout(() => URL.revokeObjectURL(url), 60_000)
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

async function cambiarSucursal(): Promise<void> {
  pagina.value = 1
  venta.value.id_almacen = null
  try {
    await cargarCatalogos()
    await cargarVentas()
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
        <h1 class="text-h5">Ventas</h1>
        <p class="text-body-2 text-medium-emphasis">Ventas, comprobantes internos y anulaciones</p>
      </div>
      <div class="d-flex ga-2">
        <v-select
          v-if="puedeElegirSucursal"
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
        <v-btn v-if="puedeCrear" color="primary" prepend-icon="mdi-plus" @click="formularioAbierto = !formularioAbierto">
          Nueva venta
        </v-btn>
      </div>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-3">{{ error }}</v-alert>
    <v-alert v-if="exito" type="success" variant="tonal" class="mb-3">{{ exito }}</v-alert>

    <v-card v-if="formularioAbierto" class="mb-4">
      <v-card-title>Registrar venta</v-card-title>
      <v-card-text>
        <v-form @submit.prevent="guardarVenta">
          <div class="d-flex flex-wrap ga-3">
            <v-select
              v-if="puedeElegirSucursal"
              v-model="sucursal"
              :items="sucursales"
              item-title="nombre"
              item-value="id_sucursal"
              label="Sucursal de la venta"
              required
              style="min-width: 220px"
              @update:model-value="cambiarSucursal"
            />
            <v-select
              v-model="venta.id_almacen"
              :items="almacenesVisibles"
              item-title="nombre"
              item-value="id_almacen"
              label="Almacén"
              required
              style="min-width: 240px"
            />
            <v-select
              v-if="clientes.length"
              v-model="venta.id_cliente"
              :items="clientes"
              item-title="nombre"
              item-value="id_cliente"
              label="Cliente"
              clearable
              style="min-width: 240px"
            />
            <v-select
              v-model="venta.metodo_pago"
              :items="['EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'OTRO']"
              label="Método de pago"
              required
              style="min-width: 200px"
            />
          </div>

          <div v-for="(linea, indice) in venta.items" :key="indice" class="d-flex flex-wrap align-center ga-3">
            <v-select
              v-model="linea.id_producto"
              :items="productosActivos"
              :item-title="(producto: Producto) => `${producto.codigo} — ${producto.nombre}`"
              item-value="id_producto"
              label="Producto"
              required
              style="min-width: 280px; flex: 1"
            />
            <v-text-field v-model="linea.cantidad" type="number" min="0.001" step="0.001" label="Cantidad" required style="max-width: 140px" />
            <v-text-field v-model="linea.descuento" type="number" min="0" step="0.01" label="Descuento (Bs)" style="max-width: 160px" />
            <v-btn icon="mdi-delete" aria-label="Quitar línea" variant="text" @click="quitarLinea(indice)" />
          </div>
          <div class="d-flex flex-wrap align-center justify-space-between ga-3 mt-2">
            <div class="d-flex ga-3">
              <v-btn variant="tonal" prepend-icon="mdi-plus" @click="agregarLinea">Agregar producto</v-btn>
              <v-btn variant="text" @click="formularioAbierto = false">Cancelar</v-btn>
            </div>
            <strong>Total estimado: {{ formatoBs(totalEstimado) }}</strong>
            <v-btn color="primary" type="submit" :loading="guardando">Registrar venta</v-btn>
          </div>
          <p class="text-caption text-medium-emphasis mt-2">El precio y el total definitivos se calculan y validan en el servidor.</p>
        </v-form>
      </v-card-text>
    </v-card>

    <v-card>
      <v-card-text class="d-flex flex-wrap ga-3">
        <v-text-field v-model="buscando" label="Buscar por número" prepend-inner-icon="mdi-magnify" hide-details style="max-width: 360px" />
        <v-btn variant="tonal" @click="pagina = 1; cargarVentas()">Buscar</v-btn>
      </v-card-text>
      <v-progress-linear v-if="cargando" indeterminate />
      <v-table>
        <thead>
          <tr><th>Fecha</th><th>Número</th><th>Cliente</th><th>Estado</th><th>Total</th><th>Acciones</th></tr>
        </thead>
        <tbody>
          <tr v-for="item in ventas" :key="item.id_venta">
            <td>{{ new Date(item.fecha).toLocaleString('es-BO', { timeZone: 'America/La_Paz' }) }}</td>
            <td>{{ item.numero }}</td>
            <td>{{ item.cliente ?? 'Consumidor final' }}</td>
            <td><v-chip size="small" :color="item.estado === 'ANULADA' ? 'error' : 'success'">{{ item.estado }}</v-chip></td>
            <td>{{ formatoBs(item.total) }}</td>
            <td class="text-no-wrap">
              <v-btn icon="mdi-printer-outline" aria-label="Imprimir comprobante interno" variant="text" @click="imprimir(item)" />
              <v-btn
                v-if="puedeAnular && item.estado === 'CONFIRMADA'"
                icon="mdi-cancel"
                aria-label="Anular venta"
                color="error"
                variant="text"
                @click="anularVenta(item)"
              />
            </td>
          </tr>
          <tr v-if="ventas.length === 0"><td colspan="6" class="text-center text-medium-emphasis">No hay ventas registradas.</td></tr>
        </tbody>
      </v-table>
      <v-pagination v-if="ultimaPagina > 1" v-model="pagina" :length="ultimaPagina" @update:model-value="cargarVentas" />
    </v-card>
  </v-container>
</template>
