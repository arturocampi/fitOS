<script setup lang="ts">
import type { Document, DocumentImportResult, Measurement, Page, Envelope } from '~/types/api'
import { formatNumber, measurementDate } from '~/services/measurements'
import { displayUnit, toDisplay } from '~/services/units'
definePageMeta({ alias: ['/imports'] })
const api = useApi()
const route = useRoute()
const { timezone, unitSystem } = useAuth()
const { dateTime: date, dateFormat } = useDates()
const { busy, error, run } = useTask()
const list = ref<Page<Document>>()
const page = ref(1)
const measurements = ref<Measurement[]>([])
const selectedFile = ref<File | null>(null)
const progress = ref(0)
const reviewing = ref<Document | null>(null)
const link = ref('')
const confirmed = ref(false)
const manual = ref(false)
const notice = ref('')
async function fetchList() {
  list.value = await api.request<Page<Document>>(
    `/documents?page=${page.value}`,
  )
}
const load = () => run(fetchList)
function select(event: Event) {
  selectedFile.value = (event.target as HTMLInputElement).files?.[0] || null
}
function drop(event: DragEvent) {
  selectedFile.value = event.dataTransfer?.files[0] || null
}
async function upload() {
  if (!selectedFile.value) return
  await run(async () => {
    progress.value = 0
    await api.upload(selectedFile.value!, (value) => {
      progress.value = value
    })
    selectedFile.value = null
    notice.value =
      'Documento guardado. Revisa sus datos; los PDF compatibles pueden leerse para preparar una medición.'
    await fetchList()
  })
}
async function review(doc: Document) {
  await run(() => openReview(doc))
}
async function openReview(doc: Document) {
    measurements.value = await api.all<Measurement>('/measurements')
    reviewing.value = doc
    link.value = String(doc.body_measurement_id || '')
    confirmed.value = false
    manual.value = false
}
async function saveManual(payload: unknown) {
  await run(async () => {
    const created = (
      await api.request<Envelope<Measurement>>('/measurements', 'POST', payload)
    ).data
    measurements.value.unshift(created)
    link.value = String(created.id)
    manual.value = false
    notice.value =
      'Medición guardada. Confirma ahora la revisión para vincularla al documento.'
  })
}
async function finish() {
  if (!reviewing.value) return
  await run(async () => {
    await api.request(`/documents/${reviewing.value!.id}`, 'PATCH', {
      body_measurement_id: Number(link.value),
      status: 'completed',
      review_confirmed: confirmed.value,
    })
    reviewing.value = null
    notice.value = 'Revisión manual completada.'
    await fetchList()
  })
}
async function imported(result: DocumentImportResult) {
  reviewing.value = null
  manual.value = false
  notice.value = result.updated
    ? 'Medición existente completada con los datos revisados del informe.'
    : result.created
    ? 'Medición importada tras tu confirmación e informe vinculado.'
    : 'Se ha vinculado la medición existente sin duplicarla ni modificarla.'
  await run(fetchList)
}
async function remove(doc: Document) {
  if (confirm(`¿Eliminar definitivamente «${doc.original_name}»?`))
    await run(async () => {
      await api.request(`/documents/${doc.id}`, 'DELETE')
      if (reviewing.value?.id === doc.id) reviewing.value = null
      await fetchList()
    })
}
onMounted(() => run(async () => {
  await fetchList()
  const reviewId = Number(route.query.review)
  if (Number.isSafeInteger(reviewId) && reviewId > 0) {
    const document = (await api.request<Envelope<Document>>(`/documents/${reviewId}`)).data
    await openReview(document)
  }
}))
function changePage(value: number) { page.value = value; load() }
</script>
<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">ARCHIVO PERSONAL</p>
        <h1>Importar</h1>
        <p class="muted">Importa tus datos de MyFitnessPal y tus informes de composición corporal.</p>
      </div>
      <span class="badge">Solo tú tienes acceso</span>
    </div>
    <ErrorNotice :error="error" />
    <p v-if="notice" class="success-notice" role="status">{{ notice }}</p>
    <MyFitnessPalImport />
    <section class="panel import-panel arboleaf-import-panel" aria-labelledby="arboleaf-import-heading" @dragover.prevent @drop.prevent="drop">
      <div>
        <p class="eyebrow">IMPORTAR TUS DATOS</p>
        <h2 id="arboleaf-import-heading">Arboleaf · informes de composición corporal</h2>
        <p class="muted">Importa las mediciones de tu informe Arboleaf en PDF. Revisa los datos detectados antes de guardarlos.</p>
      </div>
      <form class="import-form" @submit.prevent="upload">
        <label
          >Seleccionar documento<input
            type="file"
            accept=".pdf,.jpg,.jpeg,.png"
            :disabled="busy"
            @change="select"
        /><small>Un archivo de hasta 10 MB por defecto. Puedes seleccionarlo o arrastrarlo a esta tarjeta.</small></label>
        <ul v-if="selectedFile" class="small"><li>{{ selectedFile.name }}</li></ul>
        <p class="small muted">PDF Arboleaf compatible para lectura de datos. Otros PDF, JPG y PNG se pueden revisar manualmente.</p>
        <UButton type="submit" color="gray" :disabled="!selectedFile || busy" :loading="busy"
          >Subir documento</UButton
        ><progress
          v-if="busy && selectedFile"
          :value="progress"
          max="100"
          aria-label="Progreso de subida"
        />
      </form>
      <p class="small muted">Después de subirlo, pulsa Revisar en Mis informes para preparar y confirmar la importación.</p>
    </section>
    <section v-if="reviewing" class="panel form-panel">
      <h2>Revisar: {{ reviewing.original_name }}</h2>
      <p class="muted">
        Descarga el informe, comprueba los valores y vincula una medición. La
        fecha debe ser la de la lectura del informe.
      </p>
      <div class="row">
        <UButton
          color="gray"
          @click="
            run(() => api.download(reviewing!.id, reviewing!.original_name))
          "
          >Descargar para revisar</UButton
        ><UButton @click="manual = !manual">Transcribir nueva medición</UButton>
      </div>
      <DocumentPdfImport v-if="reviewing.mime_type === 'application/pdf'" :key="reviewing.id" :document="reviewing" @imported="imported" />
      <MeasurementForm
        v-if="manual"
        :timezone="timezone"
        :unit-system="unitSystem"
        :busy="busy"
        source="inbody"
        @save="saveManual"
        @cancel="manual = false"
      />
      <form @submit.prevent="finish">
        <label
          >Medición vinculada<select v-model="link" required>
            <option value="">Selecciona una medición</option>
            <option v-for="m in measurements" :key="m.id" :value="String(m.id)">
              #{{ m.id }} · {{ measurementDate(m, timezone, dateFormat) }} ·
              {{ formatNumber(toDisplay(m.metrics.weight_kg?.value, 'kg', unitSystem)) }} {{ displayUnit('kg', unitSystem) }}
            </option>
          </select></label
        ><label class="checkbox-label"
          ><input v-model="confirmed" type="checkbox" required /> He revisado
          los datos y confirmo esta vinculación.</label
        >
        <div class="row">
          <UButton type="submit" :disabled="!link || !confirmed" :loading="busy"
            >Confirmar revisión manual</UButton
          ><UButton color="gray" variant="ghost" @click="reviewing = null"
            >Cancelar</UButton
          >
        </div>
      </form>
    </section>
    <LoadingState v-if="busy" />
    <section v-else-if="list?.data.length" class="panel">
      <h2>Mis informes</h2>
      <div class="document-list">
        <article v-for="doc in list.data" :key="doc.id">
          <div>
            <strong class="file-name">{{ doc.original_name }}</strong>
            <p class="muted small">
              {{ date(doc.created_at) }} ·
              {{ formatNumber(doc.size_bytes / 1024) }} KB<span
                v-if="doc.body_measurement_id"
              >
                · Medición #{{ doc.body_measurement_id }}</span
              >
            </p>
            <span class="badge">{{
              doc.status === 'completed'
                ? 'Revisado manualmente'
                : 'Pendiente de revisión'
            }}</span>
          </div>
          <div class="row">
            <button class="text-button" @click="review(doc)">Revisar</button
            ><button
              class="text-button"
              @click="run(() => api.download(doc.id, doc.original_name))"
            >
              Descargar</button
            ><button class="text-button danger" @click="remove(doc)">
              Eliminar
            </button>
          </div>
        </article>
      </div>
      <PaginationControls
        :page="list.meta.current_page"
        :last="list.meta.last_page"
        :total="list.meta.total"
        @change="changePage"
      />
    </section>
    <EmptyState
      v-else-if="!error"
      title="Tu archivo está vacío"
      description="Guarda un informe para consultarlo y transcribir sus mediciones."
    />
  </div>
</template>
