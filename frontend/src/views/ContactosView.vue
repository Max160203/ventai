<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import { useSessionStore } from '../stores/session'

interface Contacto {
  id_cliente?: number
  id_proveedor?: number
  nombre?: string
  razon_social?: string
  documento?: string | null
  nit_documento?: string | null
  telefono?: string | null
  correo?: string | null
  direccion?: string | null
  contacto?: string | null
  estado: boolean
}

const session = useSessionStore()
const permisos = computed(() => session.usuario?.permisos ?? [])
const puedeVerClientes = computed(() => permisos.value.includes('ventas.ver'))
const puedeGestionarClientes = computed(() => permisos.value.includes('ventas.crear'))
const puedeVerProveedores = computed(() => permisos.value.includes('compras.ver'))
const puedeGestionarProveedores = computed(() => permisos.value.includes('compras.gestionar'))
const pestana = ref('')
const clientes = ref<Contacto[]>([])
const proveedores = ref<Contacto[]>([])
const buscando = ref('')
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const exito = ref('')
const dialogo = ref(false)
const editandoId = ref<number | null>(null)
const formulario = ref({
  nombre: '',
  razon_social: '',
  documento: '',
  nit_documento: '',
  contacto: '',
  telefono: '',
  correo: '',
  direccion: '',
  estado: true,
})

const contactos = computed(() => pestana.value === 'clientes' ? clientes.value : proveedores.value)
const puedeGestionar = computed(() => pestana.value === 'clientes'
  ? puedeGestionarClientes.value
  : puedeGestionarProveedores.value)
const soloLectura = computed(() => pestana.value === 'clientes'
  ? puedeVerClientes.value
  : puedeVerProveedores.value)

function mensajeError(causa: unknown): string {
  if (typeof causa === 'object' && causa !== null && 'response' in causa) {
    const response = (causa as { response?: { data?: { message?: string; mensaje?: string; errors?: Record<string, string[]> } } }).response
    const data = response?.data
    const validacion = data?.errors ? Object.values(data.errors).flat()[0] : undefined
    return data?.mensaje ?? data?.message ?? validacion ?? 'No se pudo completar la operación.'
  }
  return 'No se pudo completar la operación.'
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = ''
  try {
    const llamadas: Promise<unknown>[] = []
    if (puedeVerClientes.value) llamadas.push(api.get('/clientes', { params: { buscar: buscando.value, por_pagina: 100 } }))
    if (puedeVerProveedores.value) llamadas.push(api.get('/proveedores', { params: { buscar: buscando.value, por_pagina: 100 } }))
    const respuestas = await Promise.all(llamadas) as { data: { data: Contacto[] } }[]
    let indice = 0
    if (puedeVerClientes.value) clientes.value = respuestas[indice++].data.data
    if (puedeVerProveedores.value) proveedores.value = respuestas[indice].data.data
    if (!pestana.value) pestana.value = puedeVerClientes.value ? 'clientes' : 'proveedores'
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    cargando.value = false
  }
}

function nuevo(): void {
  editandoId.value = null
  formulario.value = {
    nombre: '',
    razon_social: '',
    documento: '',
    nit_documento: '',
    contacto: '',
    telefono: '',
    correo: '',
    direccion: '',
    estado: true,
  }
  dialogo.value = true
}

function editar(item: Contacto): void {
  editandoId.value = pestana.value === 'clientes' ? item.id_cliente ?? null : item.id_proveedor ?? null
  formulario.value = {
    nombre: item.nombre ?? '',
    razon_social: item.razon_social ?? '',
    documento: item.documento ?? '',
    nit_documento: item.nit_documento ?? '',
    contacto: item.contacto ?? '',
    telefono: item.telefono ?? '',
    correo: item.correo ?? '',
    direccion: item.direccion ?? '',
    estado: item.estado,
  }
  dialogo.value = true
}

async function guardar(): Promise<void> {
  guardando.value = true
  error.value = ''
  exito.value = ''
  const esCliente = pestana.value === 'clientes'
  const endpoint = esCliente ? '/clientes' : '/proveedores'
  const payload = esCliente
    ? {
        nombre: formulario.value.nombre,
        documento: formulario.value.documento || null,
        telefono: formulario.value.telefono || null,
        correo: formulario.value.correo || null,
        direccion: formulario.value.direccion || null,
        estado: formulario.value.estado,
      }
    : {
        razon_social: formulario.value.razon_social,
        nit_documento: formulario.value.nit_documento || null,
        contacto: formulario.value.contacto || null,
        telefono: formulario.value.telefono || null,
        correo: formulario.value.correo || null,
        direccion: formulario.value.direccion || null,
        estado: formulario.value.estado,
      }
  try {
    if (editandoId.value === null) {
      await api.post(endpoint, payload)
      exito.value = esCliente ? 'Cliente creado.' : 'Proveedor creado.'
    } else {
      await api.put(`${endpoint}/${editandoId.value}`, payload)
      exito.value = esCliente ? 'Cliente actualizado.' : 'Proveedor actualizado.'
    }
    dialogo.value = false
    await cargar()
  } catch (causa) {
    error.value = mensajeError(causa)
  } finally {
    guardando.value = false
  }
}

async function desactivar(item: Contacto): Promise<void> {
  const nombre = pestana.value === 'clientes' ? item.nombre : item.razon_social
  if (!window.confirm(`¿Desactivar ${nombre}?`)) return
  const esCliente = pestana.value === 'clientes'
  const id = esCliente ? item.id_cliente : item.id_proveedor
  error.value = ''
  try {
    await api.delete(`${esCliente ? '/clientes' : '/proveedores'}/${id}`)
    exito.value = 'Registro desactivado; se conserva su historial.'
    await cargar()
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
        <h1 class="text-h5">Clientes y proveedores</h1>
        <p class="text-body-2 text-medium-emphasis">Contactos comerciales globales</p>
      </div>
      <v-btn v-if="puedeGestionar && soloLectura" color="primary" prepend-icon="mdi-plus" @click="nuevo">
        {{ pestana === 'clientes' ? 'Nuevo cliente' : 'Nuevo proveedor' }}
      </v-btn>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-3">{{ error }}</v-alert>
    <v-alert v-if="exito" type="success" variant="tonal" class="mb-3">{{ exito }}</v-alert>

    <v-tabs v-model="pestana" color="primary" @update:model-value="cargar">
      <v-tab v-if="puedeVerClientes" value="clientes">Clientes</v-tab>
      <v-tab v-if="puedeVerProveedores" value="proveedores">Proveedores</v-tab>
    </v-tabs>

    <v-card class="mt-4">
      <v-card-text class="d-flex flex-wrap ga-3">
        <v-text-field v-model="buscando" label="Buscar contacto" prepend-inner-icon="mdi-magnify" hide-details style="max-width: 360px" />
        <v-btn variant="tonal" @click="cargar">Buscar</v-btn>
      </v-card-text>
      <v-progress-linear v-if="cargando" indeterminate />
      <v-table>
        <thead>
          <tr>
            <th>{{ pestana === 'clientes' ? 'Nombre' : 'Razón social' }}</th>
            <th>{{ pestana === 'clientes' ? 'Documento' : 'NIT / documento' }}</th>
            <th>Teléfono</th>
            <th>Correo</th>
            <th>Estado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in contactos" :key="String(item.id_cliente ?? item.id_proveedor)">
            <td>{{ item.nombre ?? item.razon_social }}</td>
            <td>{{ item.documento ?? item.nit_documento ?? '—' }}</td>
            <td>{{ item.telefono ?? '—' }}</td>
            <td>{{ item.correo ?? '—' }}</td>
            <td><v-chip size="small" :color="item.estado ? 'success' : 'default'">{{ item.estado ? 'Activo' : 'Inactivo' }}</v-chip></td>
            <td class="text-no-wrap">
              <v-btn v-if="puedeGestionar" icon="mdi-pencil" aria-label="Editar contacto" variant="text" @click="editar(item)" />
              <v-btn v-if="puedeGestionar && item.estado" icon="mdi-cancel" aria-label="Desactivar contacto" color="error" variant="text" @click="desactivar(item)" />
            </td>
          </tr>
          <tr v-if="contactos.length === 0"><td colspan="6" class="text-center text-medium-emphasis">No hay contactos para mostrar.</td></tr>
        </tbody>
      </v-table>
    </v-card>

    <v-dialog v-model="dialogo" max-width="640">
      <v-card>
        <v-card-title>{{ editandoId === null ? 'Crear' : 'Editar' }} {{ pestana === 'clientes' ? 'cliente' : 'proveedor' }}</v-card-title>
        <v-card-text>
          <v-form @submit.prevent="guardar">
            <v-text-field v-if="pestana === 'clientes'" v-model="formulario.nombre" label="Nombre" required />
            <v-text-field v-else v-model="formulario.razon_social" label="Razón social" required />
            <v-text-field v-if="pestana === 'clientes'" v-model="formulario.documento" label="Documento" />
            <v-text-field v-else v-model="formulario.nit_documento" label="NIT / documento" />
            <v-text-field v-if="pestana === 'proveedores'" v-model="formulario.contacto" label="Persona de contacto" />
            <v-text-field v-model="formulario.telefono" label="Teléfono" />
            <v-text-field v-model="formulario.correo" label="Correo" type="email" />
            <v-text-field v-model="formulario.direccion" label="Dirección" />
            <v-switch v-model="formulario.estado" label="Activo" color="primary" />
            <div class="d-flex justify-end ga-2">
              <v-btn variant="text" @click="dialogo = false">Cancelar</v-btn>
              <v-btn color="primary" type="submit" :loading="guardando">Guardar</v-btn>
            </div>
          </v-form>
        </v-card-text>
      </v-card>
    </v-dialog>
  </v-container>
</template>
