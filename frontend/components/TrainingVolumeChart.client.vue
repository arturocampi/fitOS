<script setup lang="ts">
import { init, use, type ECharts } from 'echarts/core'
import { LineChart } from 'echarts/charts'
import { AriaComponent, GridComponent, TooltipComponent } from 'echarts/components'
import { CanvasRenderer } from 'echarts/renderers'
import type { TrainingVolumePoint } from '~/types/api'
import { formatNumber } from '~/services/measurements'
import { displayUnit, toDisplay, type UnitSystem } from '~/services/units'
import { formatInstant } from '~/services/dates'

use([LineChart, GridComponent, TooltipComponent, AriaComponent, CanvasRenderer])
const props = defineProps<{
  points: TrainingVolumePoint[]
  timezone: string
  unitSystem: UnitSystem
}>()
const { chartColors } = useTheme()
const host = ref<HTMLElement>()
const { dateFormat } = useDates()
let chart: ECharts | undefined
let observer: ResizeObserver | undefined
const shown = (value: number | null) => toDisplay(value, 'kg', props.unitSystem)
const date = (iso: string) => formatInstant(iso, props.timezone, dateFormat.value, true)

function render() {
  chart?.setOption({
    animation: false,
    aria: { enabled: true, label: { description: `Volumen externo por entrenamiento, ${props.points.length} sesiones completadas. Consulta las fechas y valores en la tabla de datos del gráfico.` } },
    grid: { top: 24, left: 58, right: 24, bottom: 38 },
    tooltip: { backgroundColor: chartColors.value.background, borderColor: chartColors.value.line, textStyle: { color: chartColors.value.foreground }, trigger: 'axis', formatter: (items: { dataIndex: number; value: [number, number | null] }[]) => {
      const item = items[0]
      const point = item ? props.points[item.dataIndex] : undefined
      return point ? `${date(point.started_at)}<br/>${formatNumber(item!.value[1])} ${displayUnit('kg', props.unitSystem)}` : ''
    } },
    xAxis: {
      type: 'time',
      axisLabel: {
        color: chartColors.value.text,
        hideOverlap: true,
        formatter: (value: number) => formatInstant(value, props.timezone, dateFormat.value),
      },
      axisLine: { lineStyle: { color: chartColors.value.line } },
    },
    yAxis: {
      type: 'value',
      scale: true,
      name: displayUnit('kg', props.unitSystem),
      nameTextStyle: { color: chartColors.value.text },
      axisLabel: { color: chartColors.value.text },
      splitLine: { lineStyle: { color: chartColors.value.line } },
    },
    series: [{
      name: 'Volumen externo',
      type: 'line',
      data: props.points.map(point => [new Date(point.started_at).getTime(), shown(point.volume_kg)]),
      connectNulls: false,
      showSymbol: true,
      symbolSize: 8,
      lineStyle: { color: chartColors.value.accent, width: 3 },
      itemStyle: { color: chartColors.value.accent },
      areaStyle: { color: chartColors.value.accent, opacity: 0.06 },
    }],
  }, true)
}

onMounted(() => {
  if (!host.value) return
  chart = init(host.value)
  observer = new ResizeObserver(() => chart?.resize())
  observer.observe(host.value)
  render()
})
watch(() => [props.points, props.timezone, props.unitSystem, dateFormat.value, chartColors.value], render, { deep: true })
onBeforeUnmount(() => {
  observer?.disconnect()
  chart?.dispose()
})
</script>

<template>
  <div>
    <div
      ref="host"
      class="trend-chart"
      role="img"
      :aria-label="`Volumen externo por entrenamiento, ${points.length} sesiones completadas`"
      data-testid="training-volume-chart"
    />
    <details>
      <summary>Ver datos del gráfico</summary>
      <div class="table-scroll">
        <table>
          <thead><tr><th>Fecha</th><th>Sesión</th><th>Volumen</th><th>Series conocidas</th></tr></thead>
          <tbody>
            <tr v-for="point in points" :key="point.session_id">
              <td>{{ date(point.started_at) }}</td>
              <td>{{ point.day_name || 'Sesión libre' }}</td>
              <td>{{ formatNumber(shown(point.volume_kg)) }} {{ point.volume_kg == null ? '' : displayUnit('kg', unitSystem) }}</td>
              <td>{{ point.known_volume_sets }} / {{ point.completed_working_sets }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </details>
  </div>
</template>
