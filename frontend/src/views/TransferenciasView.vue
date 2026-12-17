<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface Sucursal {
  id_sucursal: number
  codigo: string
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

interface DetalleTransferencia {
  id_detalle_transferencia: number
  id_producto: number
  codigo_producto: string
  producto: string
  unidad_medida: string
  cantidad_solicitada: string
  cantidad_enviada: string
  cantidad_recibida: string
  observacion: string | null
}

interface Transferencia {
  id_transferencia: number
  codigo: string
  id_sucursal_origen: number
  sucursal_origen: string
  id_sucursal_destino: number
  sucursal_destino: string
  almacen_origen: string
  almacen_destino: string
  fecha_solicitud: string
  estado: string
  observacion: string | null
  detalles?: DetalleTransferencia[]
}

interface LineaSolicitud {
  id_producto: number | null
  cantidad_solicitada: string
}

interface LineaAccion {
  id_detalle_transferencia: number
  cantidad: string
  observacion: string
}

const session = useSessionStore()
const permisos = computed(() => session.usuario?.permisos ?? [])
const rol = computed(() => session.usuario?.rol ?? '')
const soloConsulta = computed(() => rol.value === 'GERENTE')
const puedeSolicitar = computed(() => !soloConsulta.value && permisos.value.includes('transferencias.solicitar'))
const puedeAutorizar = computed(() => !soloConsulta.value && permisos.value.includes('transferencias.autorizar'))
const puedeDespachar = computed(() => !soloConsulta.value && permisos.value.includes('transferencias.despachar'))
const puedeRecibir = computed(() => !soloConsulta.value && permisos.value.includes('transferencias.recibir'))
const esGlobal = computed(() => rol.value === 'ADMIN_GENERAL')
const idSucursalUsuario = computed(() => session.usuario?.id_sucursal ?? null)

const transferencias = ref<Transferencia[]>([])
const sucursales = ref<Sucursal[]>([])
const almacenesOrigen = ref<Almacen[]>([])
const almacenesDestino = ref<Almacen[]>([])
const productos = ref<Producto[]>([])
const sucursalFiltro = ref<number | null>(null)
const estadoFiltro = ref('')
const pagina = ref(1)
const ultimaPagina = ref(1)
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const exito = ref('')
const dialogoSolicitud = ref(false)
const dialogoAccion = ref(false)
const dialogoDetalle = ref(false)
const tipoAccion = ref<'autorizar' | 'despachar' | 'recibir' | 'rechazar' | 'cancelar'>('despachar')
const transferenciaActiva = ref<Transferencia | null>(null)
const observacionAccion = ref('')
const lineasAccion = ref<LineaAccion[]>([])
const solicitud = ref({
  id_sucursal_origen: idSucursalUsuario.value,
  id_sucursal_destino: null as number | null,
  id_almacen_origen: null as number | null,
  id_almacen_destino: null as number | null,
  observacion: '',
  items: [{ id_producto: null, cantidad_solicitada: '1' }] as LineaSolicitud[],
})

const sucursalesDestino = computed(() => sucursales.value.filter(
  (sucursal) => sucursal.id_sucursal !== solicitud.value.id_sucursal_origen,
))
const almacenesOrigenDisponibles = computed(() => almacenesOrigen.value.filter(
  (almacen) => almacen.id_sucursal === solicitud.value.id_sucursal_origen,
))
const almacenesDestinoDisponibles = computed(() => almacenesDestino.value.filter(
  (almacen) => almacen.id_sucursal === solicitud.value.id_sucursal_destino,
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

function parametros(): Record<string, string | number> {
  const params: Record<string, string | number> = { page: pagina.value, por_pagina: 15 }
  if (sucursalFiltro.value !== null) params.id_sucursal = sucursalFiltro.value
  if (estadoFiltro.value) params.estado = estadoFiltro.value
  return params
}

async function cargarOpciones(): Promise<void> {
  if (!puedeSolicitar.value) return
  const { data } = await api.get('/transferencias/opciones')
  sucursales.value = data.data.sucursales
  almacenesOrigen.value = data.data.almacenes_origen
  almacenesDestino.value = data.data.almacenes_destino
  productos.value = data.data.productos

  if (!esGlobal.value) solicitud.value.id_sucursal_origen = idSucursalUsuario.value
}

async function cargarTransferencias(): Promise<void> {
  const { data } = await api.get('/transferencias', { params: parametros() })
  transferencias.value = data.data
  ultimaPagina.value = data.meta.last_page
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = ''
  try {
    await Promise.all([cargarOpciones(), cargarTransferencias()])
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

function nuevaSolicitud(): void {
  solicitud.value = {
    id_sucursal_origen: idSucursalUsuario.value,
    id_sucursal_destino: null,
    id_almacen_origen: null,
    id_almacen_destino: null,
    observacion: '',
    items: [{ id_producto: null, cantidad_solicitada: '1' }],
  }
  dialogoSolicitud.value = true
}

function cambiarOrigen(): void {
  solicitud.value.id_almacen_origen = null
  if (solicitud.value.id_sucursal_destino === solicitud.value.id_sucursal_origen) {
    solicitud.value.id_sucursal_destino = null
    solicitud.value.id_almacen_destino = null
  }
}

function cambiarDestino(): void {
  solicitud.value.id_almacen_destino = null
}

function agregarLineaSolicitud(): void {
  solicitud.value.items.push({ id_producto: null, cantidad_solicitada: '1' })
}

function quitarLineaSolicitud(indice: number): void {
  if (solicitud.value.items.length > 1) solicitud.value.items.splice(indice, 1)
}

async function guardarSolicitud(): Promise<void> {
  if (solicitud.value.id_sucursal_origen === null
    || solicitud.value.id_sucursal_destino === null
    || solicitud.value.id_almacen_origen === null
    || solicitud.value.id_almacen_destino === null
    || solicitud.value.items.some((item) => item.id_producto === null)) {
    error.value = 'Completa origen, destino, almacenes y productos solicitados.'
    return
  }

  guardando.value = true
  error.value = ''
  exito.value = ''
  try {
    await api.post('/transferencias', {
      id_sucursal_origen: solicitud.value.id_sucursal_origen,
      id_sucursal_destino: solicitud.value.id_sucursal_destino,
      id_almacen_origen: solicitud.value.id_almacen_origen,
      id_almacen_destino: solicitud.value.id_almacen_destino,
      observacion: solicitud.value.observacion,
      items: solicitud.value.items,
    })
    dialogoSolicitud.value = false
    exito.value = 'Solicitud registrada y enviada para autorización.'
    await cargarTransferencias()
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    guardando.value = false
  }
}

function esDeSucursal(item: Transferencia, tipo: 'origen' | 'destino'): boolean {
  if (esGlobal.value) return true
  const branch = idSucursalUsuario.value
  return branch !== null && branch === (tipo === 'origen' ? item.id_sucursal_origen : item.id_sucursal_destino)
}

function puedeActuarEn(item: Transferencia, sucursal: 'origen' | 'destino'): boolean {
  return esGlobal.value || esDeSucursal(item, sucursal)
}

async function abrirAccion(
  item: Transferencia,
  accion: 'autorizar' | 'despachar' | 'recibir' | 'rechazar' | 'cancelar',
): Promise<void> {
  error.value = ''
  try {
    let transferenciaDetallada = item
    if ((accion === 'despachar' || accion === 'recibir') && !item.detalles) {
      const { data } = await api.get(`/transferencias/${item.id_transferencia}`)
      transferenciaDetallada = data.data
    }

    transferenciaActiva.value = transferenciaDetallada
    tipoAccion.value = accion
    observacionAccion.value = ''
    lineasAccion.value = (transferenciaDetallada.detalles ?? []).map((detalle) => ({
      id_detalle_transferencia: detalle.id_detalle_transferencia,
      cantidad: accion === 'recibir' ? detalle.cantidad_enviada : detalle.cantidad_solicitada,
      observacion: '',
    }))
    dialogoAccion.value = true
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

async function abrirDetalle(item: Transferencia): Promise<void> {
  error.value = ''
  try {
    const { data } = await api.get(`/transferencias/${item.id_transferencia}`)
    transferenciaActiva.value = data.data
    dialogoDetalle.value = true
  } catch (causa) {
    error.value = mensajeError(causa)
  }
}

async function ejecutarAccion(): Promise<void> {
  if (!transferenciaActiva.value) return
  guardando.value = true
  error.value = ''
  exito.value = ''
  try {
    if (['autorizar', 'rechazar', 'cancelar'].includes(tipoAccion.value)) {
      await api.patch(`/transferencias/${transferenciaActiva.value.id_transferencia}/${tipoAccion.value}`, {
        observacion: observacionAccion.value || null,
      })
      exito.value = tipoAccion.value === 'autorizar'
        ? 'Transferencia autorizada.'
        : tipoAccion.value === 'rechazar'
          ? 'Transferencia rechazada.'
          : 'Transferencia cancelada.'
    } else {
      const items = lineasAccion.value.map((linea) => tipoAccion.value === 'despachar'
        ? {
            id_detalle_transferencia: linea.id_detalle_transferencia,
            cantidad_enviada: linea.cantidad,
          }
        : {
            id_detalle_transferencia: linea.id_detalle_transferencia,
            cantidad_recibida: linea.cantidad,
            observacion: linea.observacion || null,
          })
      await api.patch(`/transferencias/${transferenciaActiva.value.id_transferencia}/${tipoAccion.value}`, {
        observacion: observacionAccion.value || null,
        items,
      })
      exito.value = tipoAccion.value === 'despachar' ? 'Transferencia despachada.' : 'Transferencia recibida.'
    }

    dialogoAccion.value = false
    await cargarTransferencias()
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    guardando.value = false
  }
}

async function cambiarFiltros(): Promise<void> {
  pagina.value = 1
  try {
    await cargarTransferencias()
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
        <h1 class="text-h5">Transferencias</h1>
        <p class="text-body-2 text-medium-emphasis">Flujo controlado entre sucursales y almacenes</p>
      </div>
      <v-btn v-if="puedeSolicitar" color="primary" prepend-icon="mdi-plus" @click="nuevaSolicitud">Solicitar transferencia</v-btn>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-3">{{ error }}</v-alert>
    <v-alert v-if="exito" type="success" variant="tonal" class="mb-3">{{ exito }}</v-alert>

    <v-card>
      <v-card-text class="d-flex flex-wrap ga-3">
        <v-select
          v-if="esGlobal"
          v-model="sucursalFiltro"
          :items="[{ id_sucursal: null, nombre: 'Todas las sucursales' }, ...sucursales]"
          item-title="nombre"
          item-value="id_sucursal"
          label="Sucursal involucrada"
          clearable
          hide-details
          style="min-width: 240px"
          @update:model-value="cambiarFiltros"
        />
        <v-select
          v-model="estadoFiltro"
          :items="['SOLICITADA', 'AUTORIZADA', 'ENVIADA', 'RECIBIDA', 'RECHAZADA', 'CANCELADA']"
          label="Estado"
          clearable
          hide-details
          style="min-width: 200px"
          @update:model-value="cambiarFiltros"
        />
      </v-card-text>
      <v-progress-linear v-if="cargando" indeterminate />
      <v-table>
        <thead>
          <tr><th>Fecha</th><th>Código</th><th>Origen</th><th>Destino</th><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
          <tr v-for="item in transferencias" :key="item.id_transferencia">
            <td>{{ new Date(item.fecha_solicitud).toLocaleString('es-BO', { timeZone: 'America/La_Paz' }) }}</td>
            <td>{{ item.codigo }}</td>
            <td>{{ item.sucursal_origen }} — {{ item.almacen_origen }}</td>
            <td>{{ item.sucursal_destino }} — {{ item.almacen_destino }}</td>
            <td><v-chip size="small">{{ item.estado }}</v-chip></td>
            <td class="text-no-wrap">
              <v-btn icon="mdi-eye" aria-label="Ver detalle" variant="text" @click="abrirDetalle(item)" />
              <v-btn
                v-if="puedeAutorizar && item.estado === 'SOLICITADA' && puedeActuarEn(item, 'destino')"
                icon="mdi-check"
                aria-label="Autorizar transferencia"
                color="success"
                variant="text"
                @click="abrirAccion(item, 'autorizar')"
              />
              <v-btn
                v-if="puedeAutorizar && item.estado === 'SOLICITADA' && puedeActuarEn(item, 'destino')"
                icon="mdi-close"
                aria-label="Rechazar transferencia"
                color="error"
                variant="text"
                @click="abrirAccion(item, 'rechazar')"
              />
              <v-btn
                v-if="puedeDespachar && item.estado === 'AUTORIZADA' && puedeActuarEn(item, 'origen')"
                icon="mdi-truck"
                aria-label="Despachar transferencia"
                color="primary"
                variant="text"
                @click="abrirAccion(item, 'despachar')"
              />
              <v-btn
                v-if="puedeRecibir && item.estado === 'ENVIADA' && puedeActuarEn(item, 'destino')"
                icon="mdi-package-down"
                aria-label="Recibir transferencia"
                color="primary"
                variant="text"
                @click="abrirAccion(item, 'recibir')"
              />
              <v-btn
                v-if="puedeSolicitar && ['SOLICITADA', 'AUTORIZADA'].includes(item.estado) && puedeActuarEn(item, 'origen')"
                icon="mdi-cancel"
                aria-label="Cancelar transferencia"
                color="warning"
                variant="text"
                @click="abrirAccion(item, 'cancelar')"
              />
            </td>
          </tr>
          <tr v-if="transferencias.length === 0"><td colspan="6" class="text-center text-medium-emphasis">No hay transferencias para mostrar.</td></tr>
        </tbody>
      </v-table>
      <v-pagination v-if="ultimaPagina > 1" v-model="pagina" :length="ultimaPagina" @update:model-value="cargarTransferencias" />
    </v-card>

    <v-dialog v-model="dialogoSolicitud" max-width="900">
      <v-card>
        <v-card-title>Solicitar transferencia</v-card-title>
        <v-card-text>
          <v-form @submit.prevent="guardarSolicitud">
            <div class="d-flex flex-wrap ga-3">
              <v-select
                v-if="esGlobal"
                v-model="solicitud.id_sucursal_origen"
                :items="sucursales"
                item-title="nombre"
                item-value="id_sucursal"
                label="Sucursal de origen"
                required
                style="min-width: 220px"
                @update:model-value="cambiarOrigen"
              />
              <v-select
                v-model="solicitud.id_almacen_origen"
                :items="almacenesOrigenDisponibles"
                :item-title="(almacen: Almacen) => `${almacen.codigo} — ${almacen.nombre}`"
                item-value="id_almacen"
                label="Almacén de origen"
                required
                style="min-width: 220px"
              />
              <v-select
                v-model="solicitud.id_sucursal_destino"
                :items="sucursalesDestino"
                item-title="nombre"
                item-value="id_sucursal"
                label="Sucursal de destino"
                required
                style="min-width: 220px"
                @update:model-value="cambiarDestino"
              />
              <v-select
                v-model="solicitud.id_almacen_destino"
                :items="almacenesDestinoDisponibles"
                :item-title="(almacen: Almacen) => `${almacen.codigo} — ${almacen.nombre}`"
                item-value="id_almacen"
                label="Almacén de destino"
                required
                style="min-width: 220px"
              />
            </div>
            <div v-for="(linea, indice) in solicitud.items" :key="indice" class="d-flex flex-wrap align-center ga-3">
              <v-select
                v-model="linea.id_producto"
                :items="productos"
                :item-title="(producto: Producto) => `${producto.codigo} — ${producto.nombre}`"
                item-value="id_producto"
                label="Producto"
                required
                style="min-width: 300px; flex: 1"
              />
              <v-text-field v-model="linea.cantidad_solicitada" type="number" min="0.001" step="0.001" label="Cantidad" required style="max-width: 160px" />
              <v-btn icon="mdi-delete" aria-label="Quitar línea" variant="text" @click="quitarLineaSolicitud(indice)" />
            </div>
            <v-textarea v-model="solicitud.observacion" label="Observación" rows="2" />
            <div class="d-flex justify-end ga-2">
              <v-btn variant="text" @click="dialogoSolicitud = false">Cancelar</v-btn>
              <v-btn variant="tonal" prepend-icon="mdi-plus" @click="agregarLineaSolicitud">Agregar producto</v-btn>
              <v-btn color="primary" type="submit" :loading="guardando">Enviar solicitud</v-btn>
            </div>
          </v-form>
        </v-card-text>
      </v-card>
    </v-dialog>

    <v-dialog v-model="dialogoAccion" max-width="720">
      <v-card>
        <v-card-title>
          {{ tipoAccion === 'autorizar' ? 'Autorizar transferencia' : tipoAccion === 'despachar' ? 'Despachar transferencia' : tipoAccion === 'recibir' ? 'Registrar recepción' : tipoAccion === 'rechazar' ? 'Rechazar transferencia' : 'Cancelar transferencia' }}
        </v-card-title>
        <v-card-text>
          <p v-if="transferenciaActiva" class="mb-3">{{ transferenciaActiva.codigo }} — {{ transferenciaActiva.estado }}</p>
          <template v-if="tipoAccion === 'despachar' || tipoAccion === 'recibir'">
            <div v-for="linea in lineasAccion" :key="linea.id_detalle_transferencia" class="d-flex flex-wrap align-center ga-3">
              <span class="flex-grow-1">{{ transferenciaActiva?.detalles?.find((detalle) => detalle.id_detalle_transferencia === linea.id_detalle_transferencia)?.producto }}</span>
              <v-text-field
                v-model="linea.cantidad"
                type="number"
                min="0"
                step="0.001"
                :label="tipoAccion === 'despachar' ? 'Cantidad enviada' : 'Cantidad recibida'"
                required
                style="max-width: 180px"
              />
              <v-text-field
                v-if="tipoAccion === 'recibir'"
                v-model="linea.observacion"
                label="Observación si difiere"
                style="min-width: 220px"
              />
            </div>
          </template>
          <v-textarea v-model="observacionAccion" label="Observación general" rows="2" />
          <div class="d-flex justify-end ga-2">
            <v-btn variant="text" @click="dialogoAccion = false">Cancelar</v-btn>
            <v-btn color="primary" :loading="guardando" @click="ejecutarAccion">
              Confirmar
            </v-btn>
          </div>
        </v-card-text>
      </v-card>
    </v-dialog>

    <v-dialog v-model="dialogoDetalle" max-width="900">
      <v-card v-if="transferenciaActiva">
        <v-card-title>{{ transferenciaActiva.codigo }} · {{ transferenciaActiva.estado }}</v-card-title>
        <v-card-text>
          <p>{{ transferenciaActiva.sucursal_origen }} / {{ transferenciaActiva.almacen_origen }} → {{ transferenciaActiva.sucursal_destino }} / {{ transferenciaActiva.almacen_destino }}</p>
          <v-table>
            <thead><tr><th>Producto</th><th>Solicitada</th><th>Enviada</th><th>Recibida</th><th>Observación</th></tr></thead>
            <tbody>
              <tr v-for="detalle in transferenciaActiva.detalles" :key="detalle.id_detalle_transferencia">
                <td>{{ detalle.codigo_producto }} — {{ detalle.producto }}</td>
                <td>{{ detalle.cantidad_solicitada }} {{ detalle.unidad_medida }}</td>
                <td>{{ detalle.cantidad_enviada }}</td>
                <td>{{ detalle.cantidad_recibida }}</td>
                <td>{{ detalle.observacion ?? '—' }}</td>
              </tr>
            </tbody>
          </v-table>
          <p v-if="transferenciaActiva.observacion" class="mt-3">{{ transferenciaActiva.observacion }}</p>
        </v-card-text>
        <v-card-actions><v-spacer /><v-btn @click="dialogoDetalle = false">Cerrar</v-btn></v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>
