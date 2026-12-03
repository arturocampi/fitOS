import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { ref } from 'vue'
import { mount } from '@vue/test-utils'
import MetricCard from '../../components/MetricCard.vue'
import MeasurementForm from '../../components/MeasurementForm.vue'
import DateInput from '../../components/DateInput.vue'
import ErrorNotice from '../../components/ErrorNotice.vue'
import { ApiError } from '../../services/api'
const global = {
  components: { DateInput },
  stubs: {
    UButton: { template: '<button><slot /></button>' },
    NuxtLink: { template: '<a><slot /></a>' },
  },
}
describe('Componentes de registro', () => {
  beforeEach(() => { vi.stubGlobal('useDates', () => ({ dateFormat: ref('DD/MM/YYYY') })) })
  afterEach(() => { vi.unstubAllGlobals() })
  it('distingue estimaciones, ausencia y puntos porcentuales', () => {
    const card = mount(MetricCard, {
      props: {
        label: 'Grasa',
        metric: { value: 18, unit: '%', kind: 'estimated' },
        difference: { absolute: -2, relative_percent: -10, unit: 'pp' },
      },
    })
    expect(card.text()).toContain('Estimado')
    expect(card.text()).toContain('-2 pp')
    expect(mount(MetricCard, { props: { label: 'Peso' } }).text()).toContain(
      '—',
    )
  })
  it('formulario emite datos explícitos sin inventar métricas', async () => {
    const wrapper = mount(MeasurementForm, {
      props: { timezone: 'Europe/Madrid', busy: false },
      global,
    })
    await wrapper
      .get('input[type="date"]')
      .setValue('2026-01-02')
    await wrapper.findAll('input[type="number"]')[0]!.setValue('80')
    await wrapper.get('form').trigger('submit')
    const event = wrapper.emitted('save')?.[0]?.[0] as Record<string, unknown>
    expect(event.weight_kg).toBe(80)
    expect(event.body_fat_percent).toBeNull()
    expect(event.measured_on).toBe('2026-01-02')
    expect(event).not.toHaveProperty('measured_at')
  })
  it('confirma cada cambio de fecha una vez y bloquea fechas imposibles', async () => {
    const wrapper = mount(DateInput, {
      props: { modelValue: '2026-01-15', label: 'Fecha',
        'onUpdate:modelValue': (value: string): void => { void wrapper.setProps({ modelValue: value }) },
      },
    })
    const input = wrapper.get('input[type="text"]')
    expect((input.element as HTMLInputElement).value).toBe('15/01/2026')
    await input.setValue('16/01/2026')
    await input.trigger('change')
    expect(wrapper.emitted('change')).toEqual([['2026-01-16']])
    await input.setValue('31/02/2026')
    expect(input.attributes('aria-invalid')).toBe('true')
    expect((input.element as HTMLInputElement).validity.valid).toBe(false)
    expect(wrapper.emitted('update:modelValue')).toEqual([['2026-01-16']])
    await wrapper.setProps({ format: 'MM/DD/YYYY' })
    expect((input.element as HTMLInputElement).value).toBe('01/16/2026')
    expect((input.element as HTMLInputElement).validity.valid).toBe(true)
  })
  it('expone errores de validación para lectores de pantalla', () => {
    const wrapper = mount(ErrorNotice, {
      props: {
        error: new ApiError(
          'Revisa los campos',
          { weight_kg: ['Debe ser mayor que cero.'] },
          422,
        ),
      },
      global,
    })
    expect(wrapper.get('[role="alert"]').text()).toContain(
      'Debe ser mayor que cero.',
    )
  })
})
