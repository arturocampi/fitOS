<script setup lang="ts">
import { init, use, type ECharts } from 'echarts/core'
import { BarChart } from 'echarts/charts'
import { AriaComponent, GridComponent, TooltipComponent, LegendComponent } from 'echarts/components'
import { CanvasRenderer } from 'echarts/renderers'
import { energyMacros, type MealEnergy } from '~/services/nutritionEnergy'
use([BarChart, AriaComponent, GridComponent, TooltipComponent, LegendComponent, CanvasRenderer])
const props = defineProps<{ rows: MealEnergy[] }>()
const description = 'Gráfico por comida: proteínas en azul, carbohidratos en amarillo y grasas en rosa. Energía estimada por macronutrientes. Consulta los gramos y las kcal registradas en la tabla de valores del gráfico.'
const { chartColors } = useTheme()
const host = ref<HTMLElement>()
let chart: ECharts | undefined
let observer: ResizeObserver | undefined
function render() {
  chart?.setOption({
    animation: false,
    aria: { enabled: true, label: { description } },
    legend: { data: energyMacros.map(macro => macro.label), textStyle: { color: chartColors.value.text }, top: 4 },
    grid: { top: 52, right: 20, bottom: 65, left: 58 },
    tooltip: { backgroundColor: chartColors.value.background, borderColor: chartColors.value.line, textStyle: { color: chartColors.value.foreground }, trigger: 'axis', valueFormatter: (value: number | null) => value === null ? 'Dato desconocido' : `${value} kcal` },
    xAxis: { type: 'category', data: props.rows.map(row => row.label), axisLabel: { color: chartColors.value.text, interval: 0, rotate: 20 } },
    yAxis: { type: 'value', name: 'kcal', min: 0, axisLabel: { color: chartColors.value.text }, nameTextStyle: { color: chartColors.value.text }, splitLine: { lineStyle: { color: chartColors.value.line } } },
    series: energyMacros.map((macro, index) => ({ type: 'bar', stack: 'macros', name: macro.label,
      data: props.rows.map(row => row[macro.key] === null ? null : Math.round(row[macro.key]! * macro.factor * 100) / 100),
      itemStyle: { color: chartColors.value.macros[index] }, barMaxWidth: 58 })),
  }, true)
}
onMounted(() => {
  if (!host.value) return
  chart = init(host.value)
  observer = new ResizeObserver(() => chart?.resize())
  observer.observe(host.value)
  render()
})
watch(() => [props.rows, chartColors.value], render, { deep: true })
onBeforeUnmount(() => { observer?.disconnect(); chart?.dispose() })
</script>
<template><div ref="host" class="nutrition-energy-chart" role="img" :aria-label="description" data-testid="nutrition-energy-chart" /></template>
