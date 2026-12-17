<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useSessionStore } from '../stores/session'

const router = useRouter()
const session = useSessionStore()
const puedeVerInventario = computed(() => session.usuario?.permisos.includes('inventario.ver') ?? false)
const permisos = computed(() => session.usuario?.permisos ?? [])
const puedeVerVentas = computed(() => permisos.value.includes('ventas.ver'))
const puedeVerCompras = computed(() => permisos.value.includes('compras.ver'))
const puedeVerContactos = computed(() => permisos.value.includes('ventas.ver') || puedeVerCompras.value)
const puedeVerTransferencias = computed(() => permisos.value.includes('transferencias.ver'))
const puedeVerReportes = computed(() => permisos.value.includes('reportes.ver'))
const puedeVerBitacora = computed(() => permisos.value.includes('bitacora.ver'))
const puedeUsarChatbot = computed(() => permisos.value.includes('chatbot.usar'))
const puedeAdministrar = computed(
  () => permisos.value.includes('usuarios.gestionar')
    && ['ADMIN_GENERAL', 'ADMIN_SUCURSAL'].includes(session.usuario?.rol ?? ''),
)
const sucursalActiva = computed(() => session.usuario?.id_sucursal ?? 'Todas')

async function salir() {
  await session.logout()
  await router.replace('/login')
}
</script>

<template>
  <v-app>
    <v-navigation-drawer permanent color="grey-lighten-5" width="240">
      <v-list nav>
        <v-list-item title="InventIA" subtitle="Sistema logístico" />
        <v-divider />
        <v-list-item prepend-icon="mdi-view-dashboard" title="Panel" to="/" />
        <v-list-item
          v-if="puedeAdministrar"
          prepend-icon="mdi-cog"
          title="Administración"
          to="/administracion"
        />
        <v-list-item
          v-if="puedeVerInventario"
          prepend-icon="mdi-warehouse"
          title="Inventario"
          to="/inventario"
        />
        <v-list-item
          v-if="puedeVerVentas"
          prepend-icon="mdi-point-of-sale"
          title="Ventas"
          to="/ventas"
        />
        <v-list-item
          v-if="puedeVerCompras"
          prepend-icon="mdi-cart-outline"
          title="Compras"
          to="/compras"
        />
        <v-list-item
          v-if="puedeVerContactos"
          prepend-icon="mdi-account-multiple"
          title="Clientes y proveedores"
          to="/contactos"
        />
        <v-list-item
          v-if="puedeVerTransferencias"
          prepend-icon="mdi-swap-horizontal"
          title="Transferencias"
          to="/transferencias"
        />
        <v-list-item
          v-if="puedeVerReportes"
          prepend-icon="mdi-chart-box-outline"
          title="Reportes"
          to="/reportes"
        />
        <v-list-item
          v-if="puedeVerReportes"
          prepend-icon="mdi-alert-outline"
          title="Alertas"
          to="/alertas"
        />
        <v-list-item
          v-if="puedeVerBitacora"
          prepend-icon="mdi-text-box-search-outline"
          title="Bitácora"
          to="/bitacora"
        />
        <v-list-item
          v-if="puedeUsarChatbot"
          prepend-icon="mdi-robot-outline"
          title="Asistente"
          to="/chatbot"
        />
      </v-list>
    </v-navigation-drawer>

    <v-app-bar flat elevation="1" color="white">
      <v-spacer />
      <v-chip variant="outlined" class="mr-2">Sucursal {{ sucursalActiva }}</v-chip>
      <span class="mr-2">{{ session.usuario?.nombres }}</span>
      <v-btn icon="mdi-account-circle" aria-label="Usuario" />
      <v-btn icon="mdi-logout" aria-label="Salir" @click="salir" />
    </v-app-bar>

    <v-main>
      <RouterView />
    </v-main>
  </v-app>
</template>
