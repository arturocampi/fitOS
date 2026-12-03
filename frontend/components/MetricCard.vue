<script setup lang="ts">
import { computed } from 'vue'
import type { Metric, Difference } from '../types/api'
import { formatNumber, kinds } from '../services/measurements'
import { displayUnit, toDisplay, type UnitSystem } from '../services/units'
const props = withDefaults(defineProps<{
  label: string
  metric?: Metric
  difference?: Difference
  date?: string
  unitSystem?: UnitSystem
}>(), { metric: undefined, difference: undefined, date: undefined, unitSystem: 'metric' })
const value = computed(() => toDisplay(props.metric?.value, props.metric?.unit ?? '', props.unitSystem))
const differenceValue = computed(() => toDisplay(props.difference?.absolute, props.metric?.unit ?? '', props.unitSystem))
const unit = computed(() => displayUnit(props.metric?.unit ?? '', props.unitSystem))
</script>
<template>
  <article class="metric-card">
    <p>{{ label }}</p>
    <div class="metric-value">
      {{ formatNumber(value) }} <small>{{ unit }}</small>
    </div>
    <div class="metric-detail">
      <span v-if="difference?.absolute != null"
        >{{ differenceValue! > 0 ? '+' : ''
        }}{{ formatNumber(differenceValue) }} {{ difference.unit === 'pp' ? 'pp' : unit }}
        <span class="muted">vs. anterior</span></span
      ><span v-else class="muted">Sin variación disponible</span>
    </div>
    <small class="muted"
      >{{ metric?.value != null ? kinds[metric.kind] : 'Sin datos'
      }}<template v-if="date && metric?.value != null"> · {{ date }}</template></small
    >
  </article>
</template>
