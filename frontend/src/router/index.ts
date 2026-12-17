import { createRouter, createWebHistory } from 'vue-router'
import AppLayout from '../layouts/AppLayout.vue'
import DashboardView from '../views/DashboardView.vue'
import LoginView from '../views/LoginView.vue'
import AdministracionView from '../views/AdministracionView.vue'
import InventarioView from '../views/InventarioView.vue'
import VentasView from '../views/VentasView.vue'
import ComprasView from '../views/ComprasView.vue'
import ContactosView from '../views/ContactosView.vue'
import TransferenciasView from '../views/TransferenciasView.vue'
import ReportesView from '../views/ReportesView.vue'
import AlertasView from '../views/AlertasView.vue'
import BitacoraView from '../views/BitacoraView.vue'
import ChatbotView from '../views/ChatbotView.vue'
import { useSessionStore } from '../stores/session'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', name: 'login', component: LoginView },
    {
      path: '/',
      component: AppLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'panel', component: DashboardView },
        {
          path: 'administracion',
          name: 'administracion',
          component: AdministracionView,
          meta: { permission: 'usuarios.gestionar', roles: ['ADMIN_GENERAL', 'ADMIN_SUCURSAL'] },
        },
        {
          path: 'inventario',
          name: 'inventario',
          component: InventarioView,
          meta: { permission: 'inventario.ver' },
        },
        {
          path: 'ventas',
          name: 'ventas',
          component: VentasView,
          meta: { permission: 'ventas.ver' },
        },
        {
          path: 'compras',
          name: 'compras',
          component: ComprasView,
          meta: { permission: 'compras.ver' },
        },
        {
          path: 'contactos',
          name: 'contactos',
          component: ContactosView,
          meta: { anyPermissions: ['ventas.ver', 'compras.ver'] },
        },
        {
          path: 'transferencias',
          name: 'transferencias',
          component: TransferenciasView,
          meta: { permission: 'transferencias.ver' },
        },
        {
          path: 'reportes',
          name: 'reportes',
          component: ReportesView,
          meta: { permission: 'reportes.ver' },
        },
        {
          path: 'alertas',
          name: 'alertas',
          component: AlertasView,
          meta: { permission: 'reportes.ver' },
        },
        {
          path: 'bitacora',
          name: 'bitacora',
          component: BitacoraView,
          meta: { permission: 'bitacora.ver' },
        },
        {
          path: 'chatbot',
          name: 'chatbot',
          component: ChatbotView,
          meta: { permission: 'chatbot.usar' },
        },
      ],
    },
  ],
})

router.beforeEach(async (to) => {
  const store = useSessionStore()

  if (store.token && !store.usuario) {
    try {
      await store.me()
    } catch {
      store.clear()
      return { name: 'login' }
    }
  }

  if (to.meta.requiresAuth && !store.token) {
    return { name: 'login' }
  }

  const permiso = to.meta.permission
  if (typeof permiso === 'string' && !store.usuario?.permisos.includes(permiso)) {
    return { name: 'panel' }
  }

  const permisosAlternativos = to.meta.anyPermissions
  if (Array.isArray(permisosAlternativos)
    && !permisosAlternativos.some((permiso) => store.usuario?.permisos.includes(String(permiso)))) {
    return { name: 'panel' }
  }

  const rolesPermitidos = to.meta.roles
  if (Array.isArray(rolesPermitidos) && !rolesPermitidos.includes(store.usuario?.rol ?? '')) {
    return { name: 'panel' }
  }

  if (to.name === 'login' && store.token) {
    return { name: 'panel' }
  }

  return true
})

export default router
