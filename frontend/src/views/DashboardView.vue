<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import {
  Chart as ChartJS,
  CategoryScale,
  Filler,
  LinearScale,
  LineElement,
  PointElement,
  Tooltip,
} from 'chart.js'
import { Line } from 'vue-chartjs'
import api from '../services/api'

ChartJS.register(CategoryScale, Filler, LinearScale, LineElement, PointElement, Tooltip)

interface PanelResumen {
  sucursal: string
  ventas_hoy: { cantidad: number; total_bs: string }
  alertas_stock_minimo_pendientes: number
  transferencias_pendientes: number
  ventas_ultimos_7_dias: { fecha: string; total_bs: string }[]
}

const resumen = ref<PanelResumen | null>(null)
const cargando = ref(false)
const error = ref('')
const datosGrafico = computed(() => ({
  labels: resumen.value?.ventas_ultimos_7_dias.map((dia) =>
    new Intl.DateTimeFormat('es-BO', { weekday: 'short', timeZone: 'America/La_Paz' })
      .format(new Date(`${dia.fecha}T12:00:00-04:00`))) ?? [],
  datasets: [{
    label: 'Ventas (Bs)',
    data: resumen.value?.ventas_ultimos_7_dias.map((dia) => Number(dia.total_bs)) ?? [],
    fill: true,
    borderColor: '#315fbd',
    backgroundColor: 'rgba(49, 95, 189, 0.12)',
    tension: 0.3,
  }],
}))
const opcionesGrafico = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: { y: { beginAtZero: true } },
}

function formatoBs(importe: string): string {
  return new Intl.NumberFormat('es-BO', { style: 'currency', currency: 'BOB' }).format(Number(importe))
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = ''
  try {
    const { data } = await api.get('/panel')
    resumen.value = data.data
  } catch {
    error.value = 'No se pudo cargar el resumen del panel.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <v-container fluid>
    <div class="d-flex flex-wrap align-center justify-space-between mb-4">
      <div>
        <h1 class="text-h5">Panel</h1>
        <p class="text-body-2 text-medium-emphasis">{{ resumen?.sucursal ?? 'Resumen de operaciones' }}</p>
      </div>
      <v-btn icon="mdi-refresh" aria-label="Actualizar panel" variant="text" :loading="cargando" @click="cargar" />
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-4">{{ error }}</v-alert>
    <v-progress-linear v-if="cargando" indeterminate class="mb-3" />

    <v-row>
      <v-col cols="12" sm="6" lg="4">
        <v-card>
          <v-card-text>
            <div class="text-medium-emphasis">Ventas de hoy</div>
            <div class="text-h5 mt-2">{{ formatoBs(resumen?.ventas_hoy.total_bs ?? '0.00') }}</div>
            <div class="text-caption">{{ resumen?.ventas_hoy.cantidad ?? 0 }} ventas confirmadas</div>
          </v-card-text>
        </v-card>
      </v-col>
      <v-col cols="12" sm="6" lg="4">
        <v-card>
          <v-card-text>
            <div class="text-medium-emphasis">Alertas de stock mínimo pendientes</div>
            <div class="text-h5 mt-2">{{ resumen?.alertas_stock_minimo_pendientes ?? 0 }}</div>
          </v-card-text>
        </v-card>
      </v-col>
      <v-col cols="12" sm="6" lg="4">
        <v-card>
          <v-card-text>
            <div class="text-medium-emphasis">Transferencias pendientes</div>
            <div class="text-h5 mt-2">{{ resumen?.transferencias_pendientes ?? 0 }}</div>
          </v-card-text>
        </v-card>
      </v-col>
      <v-col cols="12">
        <v-card>
          <v-card-title>Ventas de los últimos 7 días</v-card-title>
          <v-card-text style="height: 320px">
            <Line :data="datosGrafico" :options="opcionesGrafico" />
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>
