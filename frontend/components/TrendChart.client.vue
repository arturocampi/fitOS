<script setup lang="ts">
import { init, use, type ECharts } from 'echarts/core'
import { LineChart } from 'echarts/charts'
import {
  GridComponent,
  TooltipComponent,
  AriaComponent,
} from 'echarts/components'
import { CanvasRenderer } from 'echarts/renderers'
import type { SeriesPoint } from '~/types/api'
import { fields, formatNumber, measurementDate, toUtc } from '~/services/measurements'
import { displayUnit, toDisplay, type UnitSystem } from '~/services/units'
import { formatInstant } from '~/services/dates'
use([LineChart, GridComponent, TooltipComponent, AriaComponent, CanvasRenderer])
const props = defineProps<{
  points: SeriesPoint[]
  metricKey: string
  timezone: string
  unitSystem?: UnitSystem
}>()
const { chartColors } = useTheme()
const host = ref<HTMLElement>()
const { dateFormat } = useDates()
let chart: ECharts | undefined
let observer: ResizeObserver | undefined
const metricUnit = () => fields.find((field) => field.key === props.metricKey)?.unit ?? ''
const shown = (value: number | null | undefined) => toDisplay(value, metricUnit(), props.unitSystem ?? 'metric')
const timestamp = (point: SeriesPoint) => new Date(point.time_precision === 'date' && point.measurement_date
  ? toUtc(`${point.measurement_date}T12:00`, props.timezone)
  : point.measured_at).getTime()
function render() {
  chart?.setOption(
    {
      animation: false,
      aria: { enabled: true, label: { description: `Evolución de ${fields.find(field => field.key === props.metricKey)?.label}, ${props.points.length} registros. Consulta las fechas y valores en la tabla de datos del gráfico.` } },
      grid: { top: 24, left: 54, right: 24, bottom: 38 },
      tooltip: { backgroundColor: chartColors.value.background, borderColor: chartColors.value.line, textStyle: { color: chartColors.value.foreground }, trigger: 'axis', formatter: (items: { dataIndex: number; value: [number, number | null] }[]) => {
        const item = items[0]
        const point = item ? props.points[item.dataIndex] : undefined
        return point ? `${measurementDate(point, props.timezone, dateFormat.value)}<br/>${formatNumber(item!.value[1])}` : ''
      } },
      xAxis: {
        type: 'time',
        axisLabel: { color: chartColors.value.text, hideOverlap: true, formatter: (value: number) => formatInstant(value, props.timezone, dateFormat.value) },
        axisLine: { lineStyle: { color: chartColors.value.line } },
      },
      yAxis: {
        type: 'value',
        scale: true,
        axisLabel: { color: chartColors.value.text },
        splitLine: { lineStyle: { color: chartColors.value.line } },
      },
      series: [
        {
          name: fields.find((f) => f.key === props.metricKey)?.label,
          type: 'line',
          data: props.points.map(
            (p) => [timestamp(p), shown(p.metrics[props.metricKey]?.value)],
          ),
          connectNulls: false,
          showSymbol: true,
          symbolSize: 8,
          lineStyle: { color: chartColors.value.accent, width: 3 },
          itemStyle: { color: chartColors.value.accent },
          areaStyle: { color: chartColors.value.accent, opacity: 0.06 },
        },
      ],
    },
    true,
  )
}
onMounted(() => {
  if (host.value) {
    chart = init(host.value)
    observer = new ResizeObserver(() => chart?.resize())
    observer.observe(host.value)
    render()
  }
})
watch(() => [props.points, props.metricKey, props.timezone, props.unitSystem, dateFormat.value, chartColors.value], render, {
  deep: true,
})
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
      :aria-label="`Evolución de ${fields.find((f) => f.key === metricKey)?.label}, ${points.length} registros`"
      data-testid="trend-chart"
    />
    <details>
      <summary>Ver datos del gráfico</summary>
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Valor</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in points" :key="p.id">
              <td>{{ measurementDate(p, timezone, dateFormat) }}</td>
              <td>
                {{ formatNumber(shown(p.metrics[metricKey]?.value)) }}
                {{ displayUnit(p.metrics[metricKey]?.unit || '', unitSystem || 'metric') }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </details>
  </div>
</template>
