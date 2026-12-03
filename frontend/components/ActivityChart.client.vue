<script setup lang="ts">
import { init, use, type ECharts } from 'echarts/core'
import { LineChart } from 'echarts/charts'
import { AriaComponent, GridComponent, TooltipComponent } from 'echarts/components'
import { CanvasRenderer } from 'echarts/renderers'
import type { ActivityDay } from '~/types/api'
import { activityDayValue, activityTabs, type ActivityKind } from '~/services/activity'
import { formatNumber } from '~/services/measurements'
use([LineChart, AriaComponent, GridComponent, TooltipComponent, CanvasRenderer])
const props = defineProps<{ days: ActivityDay[]; kind: ActivityKind }>()
const { calendarDate, dateFormat } = useDates()
const meta = computed(() => activityTabs.find(tab => tab.kind === props.kind)!)
const description = computed(() => `${meta.value.label} por día. Los días sin datos son huecos. Consulta fechas y valores en la tabla de datos del gráfico.`)
const { chartColors } = useTheme()
const host = ref<HTMLElement>()
let chart: ECharts | undefined
let observer: ResizeObserver | undefined
function render() {
  chart?.setOption({
    animation: false, aria: { enabled: true, label: { description: description.value } },
    grid: { top: 32, left: 62, right: 24, bottom: 45 },
    tooltip: { backgroundColor: chartColors.value.background, borderColor: chartColors.value.line, textStyle: { color: chartColors.value.foreground }, trigger: 'axis', formatter: (items: { dataIndex: number }[]) => {
      const day = items[0] ? props.days[items[0].dataIndex] : undefined
      return day ? `${calendarDate(day.date)}<br/>${formatNumber(activityDayValue(day, props.kind))} ${meta.value.unit}` : ''
    } },
    xAxis: { type: 'category', data: props.days.map(day => day.date), axisLabel: { color: chartColors.value.text, hideOverlap: true, formatter: (value: string) => calendarDate(value) }, axisLine: { lineStyle: { color: chartColors.value.line } } },
    yAxis: { type: 'value', name: meta.value.unit, min: 0, nameTextStyle: { color: chartColors.value.text }, axisLabel: { color: chartColors.value.text }, splitLine: { lineStyle: { color: chartColors.value.line } } },
    series: [{ type: 'line', name: meta.value.label, data: props.days.map(day => activityDayValue(day, props.kind)), connectNulls: false, showSymbol: true, symbolSize: 7, lineStyle: { color: chartColors.value.accent, width: 3 }, itemStyle: { color: chartColors.value.accent } }],
  }, true)
}
onMounted(() => {
  if (!host.value) return
  chart = init(host.value)
  observer = new ResizeObserver(() => chart?.resize())
  observer.observe(host.value)
  render()
})
watch(() => [props.days, props.kind, dateFormat.value, chartColors.value], render, { deep: true })
onBeforeUnmount(() => { observer?.disconnect(); chart?.dispose() })
</script>
<template>
  <div>
    <div ref="host" class="trend-chart" role="img" :aria-label="description" data-testid="activity-chart" />
    <details><summary>Ver datos del gráfico</summary><div class="table-scroll bounded-table-scroll" tabindex="0" role="region" aria-label="Datos diarios de actividad"><table><thead><tr><th>Fecha</th><th>{{ meta.label }} ({{ meta.unit }})</th></tr></thead><tbody><tr v-for="day in days" :key="day.date"><td>{{ calendarDate(day.date) }}</td><td>{{ formatNumber(activityDayValue(day, kind)) }}</td></tr></tbody></table></div></details>
  </div>
</template>
