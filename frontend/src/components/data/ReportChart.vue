<script setup>
import { computed } from 'vue'
import { Bar, Doughnut } from 'vue-chartjs'
import {
  ArcElement,
  BarElement,
  CategoryScale,
  Chart as ChartJS,
  Legend,
  LinearScale,
  Tooltip,
} from 'chart.js'

ChartJS.register(ArcElement, BarElement, CategoryScale, LinearScale, Tooltip, Legend)

const props = defineProps({
  title: { type: String, required: true },
  type: { type: String, default: 'bar' },
  labels: { type: Array, default: () => [] },
  values: { type: Array, default: () => [] },
  datasetLabel: { type: String, default: 'Total' },
})

const colors = ['#174a7e', '#f4c542', '#38a169', '#8b5cf6', '#ef6b61', '#38a3a5', '#ed8936', '#607d9a']
const isDoughnut = computed(() => props.type === 'doughnut')
const chartData = computed(() => ({
  labels: props.labels,
  datasets: [{
    label: props.datasetLabel,
    data: props.values,
    backgroundColor: isDoughnut.value ? colors : '#174a7e',
    borderColor: isDoughnut.value ? '#ffffff' : '#174a7e',
    borderWidth: isDoughnut.value ? 2 : 0,
    borderRadius: isDoughnut.value ? 0 : 6,
    hoverOffset: isDoughnut.value ? 5 : 0,
    maxBarThickness: 30,
  }],
}))
const chartOptions = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  indexAxis: isDoughnut.value ? 'x' : 'y',
  plugins: {
    legend: { display: isDoughnut.value, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
    tooltip: { intersect: false },
  },
  scales: isDoughnut.value ? {} : {
    x: { beginAtZero: true, grid: { color: '#e8edf2' }, ticks: { precision: 0 } },
    y: { grid: { display: false } },
  },
}))
</script>

<template>
  <article class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <h3 class="mb-3 text-sm font-semibold text-slate-800">{{ title }}</h3>
    <div v-if="labels.length && values.length" class="h-64">
      <component :is="isDoughnut ? Doughnut : Bar" :data="chartData" :options="chartOptions" />
    </div>
    <div v-else class="grid h-64 place-items-center rounded-lg bg-slate-50 px-5 text-center text-sm text-slate-500">
      No hay datos suficientes para mostrar este gráfico.
    </div>
  </article>
</template>
