<script setup lang="ts">
import { onMounted, ref } from 'vue'
import api from '../services/api'

const pestaña = ref('sucursales')
const sucursales = ref<Record<string, unknown>[]>([])
const almacenes = ref<Record<string, unknown>[]>([])
const categorias = ref<Record<string, unknown>[]>([])
const productos = ref<Record<string, unknown>[]>([])
const usuarios = ref<Record<string, unknown>[]>([])
const cargando = ref(false)

async function cargar() {
  cargando.value = true

  try {
    const [sucursalRes, almacenRes, categoriaRes, productoRes, usuarioRes] = await Promise.all([
      api.get('/sucursales'),
      api.get('/almacenes'),
      api.get('/categorias'),
      api.get('/productos'),
      api.get('/usuarios'),
    ])

    sucursales.value = sucursalRes.data.data ?? []
    almacenes.value = almacenRes.data.data ?? []
    categorias.value = categoriaRes.data.data ?? []
    productos.value = productoRes.data.data ?? []
    usuarios.value = usuarioRes.data.data ?? []
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <v-container fluid>
    <h1 class="text-h5 mb-4">Administración</h1>
    <v-tabs v-model="pestaña" color="primary">
      <v-tab value="sucursales">Sucursales</v-tab>
      <v-tab value="almacenes">Almacenes</v-tab>
      <v-tab value="categorias">Categorías</v-tab>
      <v-tab value="productos">Productos</v-tab>
      <v-tab value="usuarios">Usuarios</v-tab>
    </v-tabs>

    <v-progress-linear v-if="cargando" indeterminate class="mt-2" />

    <v-card v-else class="mt-4">
      <v-table>
        <thead>
          <tr>
            <th>Código</th>
            <th>Nombre</th>
            <th>Estado</th>
          </tr>
        </thead>
        <tbody v-if="pestaña === 'sucursales'">
          <tr v-for="item in sucursales" :key="String(item.id_sucursal)">
            <td>{{ item.codigo }}</td>
            <td>{{ item.nombre }}</td>
            <td>{{ item.estado }}</td>
          </tr>
        </tbody>
        <tbody v-else-if="pestaña === 'almacenes'">
          <tr v-for="item in almacenes" :key="String(item.id_almacen)">
            <td>{{ item.codigo }}</td>
            <td>{{ item.nombre }}</td>
            <td>{{ item.estado }}</td>
          </tr>
        </tbody>
        <tbody v-else-if="pestaña === 'categorias'">
          <tr v-for="item in categorias" :key="String(item.id_categoria)">
            <td>-</td>
            <td>{{ item.nombre }}</td>
            <td>{{ item.estado ? 'ACTIVO' : 'INACTIVO' }}</td>
          </tr>
        </tbody>
        <tbody v-else-if="pestaña === 'productos'">
          <tr v-for="item in productos" :key="String(item.id_producto)">
            <td>{{ item.codigo }}</td>
            <td>{{ item.nombre }}</td>
            <td>{{ item.estado }}</td>
          </tr>
        </tbody>
        <tbody v-else>
          <tr v-for="item in usuarios" :key="String(item.id_usuario)">
            <td>{{ item.usuario }}</td>
            <td>{{ item.nombres }} {{ item.apellidos }}</td>
            <td>{{ item.estado }}</td>
          </tr>
        </tbody>
      </v-table>
    </v-card>
  </v-container>
</template>
