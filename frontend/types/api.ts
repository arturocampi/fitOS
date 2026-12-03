export interface DailyStepLog {
  id: number
  logged_on: string
  steps: number
  source_type: 'manual'
  notes: string | null
}
export interface CardioSession {
  id: number
  client_request_id: string
  activity_type: 'walking' | 'running' | 'cycling' | 'swimming' | 'rowing' | 'elliptical' | 'hiking' | 'other'
  started_at: string
  duration_seconds: number
  distance_km: number | null
  average_heart_rate: number | null
  maximum_heart_rate: number | null
  source_type: 'manual'
  notes: string | null
}
export interface SleepLog {
  id: number
  client_request_id: string
  started_at: string
  ended_at: string
  duration_seconds: number
  quality: number | null
  source_type: 'manual'
  notes: string | null
}
export type ActivityRecord = DailyStepLog | CardioSession | SleepLog
export interface ActivityDay {
  date: string
  steps: number | null
  cardio_duration_seconds: number | null
  cardio_distance_km: number | null
  sleep_duration_seconds: number | null
}
export interface ActivitySummary {
  from: string
  to: string
  timezone: string
  steps: { recorded_days: number; total_steps: number | null; average_steps: number | null }
  cardio: { sessions: number; total_duration_seconds: number | null; total_distance_km: number | null; known_distance_sessions: number }
  sleep: { logs: number; recorded_days: number; total_duration_seconds: number | null; average_hours_per_recorded_day: number | null }
  series: ActivityDay[]
}

export interface Profile {
  height_cm: number | null
  birth_date: string | null
  sex_at_birth: 'female' | 'male' | 'intersex' | 'prefer_not_to_say' | null
  timezone: string
  unit_system: 'metric' | 'imperial'
  date_format: 'DD/MM/YYYY' | 'MM/DD/YYYY'
  theme: 'dark' | 'light'
  uses_site_theme: boolean
  imported_meal_names: Record<string, string | null>
}
export interface User {
  id: number
  name: string
  email: string
  role: 'user' | 'admin'
  is_active: boolean
  profile: Profile
}

export interface AdminUser {
  id: number
  name: string
  email: string
  role: 'user' | 'admin'
  is_active: boolean
  admin_version: number
  created_at: string
}

export interface PersonalReport {
  schema_version: number
  owner_name: string
  generated_at: string
  digest: string
  period: { kind: 'week' | 'month' | 'custom'; from: string; to: string; calendar_end: string; days: number; in_progress: boolean; timezone: string }
  preferences: Pick<Profile, 'unit_system' | 'date_format'>
  coverage: { recorded_days: number; total_days: number }
  body: {
    records: number; recorded_days: number; sources: Record<string, number>
    metrics: { key: string; unit: string; samples: number; recorded_days: number; first: ReportSample | null; last: ReportSample | null; difference: number | null; difference_unit: string }[]
  }
  training: { completed_sessions: number; completed_working_sets: number; known_volume_sets: number; unknown_volume_sets: number; total_volume_kg: number | null; volume_complete: boolean }
  nutrition: { recorded_days: number; missing_days: number; intakes: number; imported_meals: number; nutrients: Record<keyof NutritionValues, { known_days: number; total: number | null; average: number | null }> }
  activity: Pick<ActivitySummary, 'steps' | 'cardio' | 'sleep'>
  days: { date: string; has_data: boolean; weight_kg: number | null; measurement_count: number; nutrition_records: number; nutrition: NutritionValues; completed_sessions: number; steps: number | null; cardio_minutes: number | null; sleep_hours: number | null }[]
  methodology: string[]
}
export interface ReportSample {
  date: string
  value: number
  kind: 'observed' | 'derived' | 'estimated'
  source_type: string
}
export interface AdminSummary {
  users: number
  active_users: number
  active_admins: number
  documents: number
  storage_bytes: number
}
export interface SiteSettings {
  default_theme: 'dark' | 'light'
  version: number
}
export interface AdminAuditEntry {
  id: number
  actor_id: number | null
  actor_name: string
  target_user_id: number | null
  target_name: string
  action: 'user.updated' | 'user.promoted' | 'site.theme_updated'
  changes: Record<string, { from: string | boolean; to: string | boolean }>
  created_at: string
}
export interface Metric {
  value: number | null
  unit: string
  kind: 'observed' | 'estimated' | 'derived'
}
export interface Difference {
  absolute: number | null
  relative_percent: number | null
  unit: string
}
export interface Measurement {
  id: number
  measured_at: string
  measurement_date: string
  time_precision?: 'date' | 'datetime'
  source_type: string
  notes: string | null
  metrics: Record<string, Metric>
  linked_documents?: { id: number; status: string }[]
  [key: string]: unknown
}
export interface Goal {
  id: number
  title: string
  metric_key: string
  unit: string
  start_value: number
  target_value: number
  start_date: string
  target_date: string | null
  status: string
  progress: {
    current_value: number | null
    measured_at: string | null
    percent: number | null
    bar_percent: number | null
  }
}
export interface Document {
  id: number
  original_name: string
  body_measurement_id: number | null
  status: string
  mime_type: string
  size_bytes: number
  created_at: string
}

export interface DocumentExtractionPreview {
  document_id: number
  template: string
  method: 'local_ocr'
  measured_local: string | null
  timezone: string
  values: Record<string, number | null>
  evidence: Record<string, { text: string; unit: string | null; status: 'review_required' | 'unit_mismatch' | 'inconsistent' }>
  warnings: string[]
  same_day_measurements: number
  linked_measurement_id: number | null
  linked_measurement_values?: Record<string, number | null> | null
  expires_at: string
  preview_token: string
}

export interface DocumentImportResult {
  measurement: Measurement
  document: Document
  created: boolean
  updated: boolean
}
export interface Page<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
  links: Record<string, string | null>
}
export interface Envelope<T> {
  data: T
}
export interface SeriesPoint {
  id: number
  measured_at: string
  measurement_date?: string | null
  time_precision?: 'date' | 'datetime'
  source_type: string
  metrics: Record<string, Metric>
}
export interface Dashboard {
  latest: Measurement | null
  differences: Record<string, Difference> | null
  series: SeriesPoint[]
  active_goals: Goal[]
  count: number
}
export interface Comparison {
  first: Measurement
  second: Measurement
  differences: Record<string, Difference>
}

export interface Exercise {
  id: number
  name: string
  primary_muscle_group: string
  equipment: string
  instructions: string | null
  is_active: boolean
  created_at: string
  updated_at: string
}

export interface PlannedExercise {
  id: number
  position: number
  exercise: Exercise
  target_sets: number
  target_reps_min: number
  target_reps_max: number
  target_load_kg: number | null
  effort_type: 'rir' | 'rpe' | null
  target_effort: number | null
  rest_seconds: number | null
  notes: string | null
  created_at: string
  updated_at: string
}

export interface TrainingDay {
  id: number
  name: string
  position: number
  notes: string | null
  planned_exercises: PlannedExercise[]
  created_at: string
  updated_at: string
}

export interface TrainingPlan {
  id: number
  name: string
  description: string | null
  status: 'draft' | 'active' | 'archived'
  days: TrainingDay[]
  created_at: string
  updated_at: string
}

export interface WorkoutSet {
  id: number
  position: number
  set_type: 'warmup' | 'working' | 'drop' | 'failure'
  load_kg: number | null
  repetitions: number | null
  effort_type: 'rir' | 'rpe' | null
  effort_value: number | null
  rest_seconds: number | null
  is_completed: boolean
  notes: string | null
  created_at: string
  updated_at: string
}

export interface WorkoutExercise {
  id: number
  exercise_id: number | null
  position: number
  name: string
  primary_muscle_group: string
  equipment: string
  instructions: string | null
  planned_sets: number | null
  planned_reps_min: number | null
  planned_reps_max: number | null
  planned_load_kg: number | null
  planned_effort_type: 'rir' | 'rpe' | null
  planned_effort: number | null
  planned_rest_seconds: number | null
  notes: string | null
  sets: WorkoutSet[]
  created_at: string
  updated_at: string
}

export interface WorkoutSession {
  id: number
  training_plan_id: number | null
  training_day_id: number | null
  plan_name: string | null
  day_name: string | null
  started_at: string
  ended_at: string | null
  status: 'in_progress' | 'completed' | 'cancelled'
  notes: string | null
  workout_exercises: WorkoutExercise[]
  created_at: string
  updated_at: string
}

export interface TrainingAnalyticsFilters {
  from: string | null
  to: string | null
  exercise_id: number | null
  timezone: string
}

export interface TrainingVolumePoint {
  session_id: number
  started_at: string
  day_name: string | null
  volume_kg: number | null
  completed_working_sets: number
  known_volume_sets: number
}

export interface TrainingAnalytics {
  filters: TrainingAnalyticsFilters
  summary: {
    completed_sessions: number
    completed_working_sets: number
    known_volume_sets: number
    unknown_volume_sets: number
    total_volume_kg: number | null
  }
  series: TrainingVolumePoint[]
}

export interface TrainingRecordSet {
  load_kg: number
  repetitions: number
  session_id: number
  performed_at: string
}

export interface TrainingRecord {
  key: string
  exercise_id: number | null
  exercise_name: string
  primary_muscle_group: string
  equipment: string
  max_load: TrainingRecordSet | null
  best_set: (TrainingRecordSet & { volume_kg: number }) | null
  estimated_1rm: (TrainingRecordSet & { value_kg: number; kind: 'estimated' }) | null
}

export interface TrainingRecords {
  filters: TrainingAnalyticsFilters
  formula: {
    key: 'epley'
    label: string
    expression: string
    minimum_repetitions: number
    maximum_repetitions: number
  }
  records: TrainingRecord[]
}

export interface NutritionValues {
  energy_kcal: number | null
  protein_g: number | null
  carbohydrates_g: number | null
  fat_g: number | null
  fiber_g: number | null
}

export interface FoodServing {
  id: number
  food_id: number
  name: string
  grams: number
  nutrition: NutritionValues
  created_at: string
  updated_at: string
}

export interface Food {
  id: number
  name: string
  brand: string | null
  nutrition_per_100g: NutritionValues
  data_complete: boolean
  energy_comparison: {
    declared_kcal: number | null
    estimated_from_macros_kcal: number | null
    difference_kcal: number | null
    formula: string
    kind: 'estimated'
  }
  servings: FoodServing[]
  created_at: string
  updated_at: string
}

export interface NutritionCompleteness {
  energy_kcal: boolean
  protein_g: boolean
  carbohydrates_g: boolean
  fat_g: boolean
  fiber_g: boolean
}

export interface MealTemplateItem {
  id: number
  position: number
  grams: number
  food: Food
  serving: { id: number; name: string; grams: number } | null
  nutrition: NutritionValues
  created_at: string
  updated_at: string
}

export interface MealTemplate {
  id: number
  name: string
  notes: string | null
  nutrition_totals: NutritionValues
  nutrition_completeness: NutritionCompleteness
  data_complete: boolean
  items: MealTemplateItem[]
  created_at: string
  updated_at: string
}

export interface NutritionTarget {
  id: number
  starts_on: string
  ends_on: string | null
  targets: NutritionValues
  created_at: string
  updated_at: string
}

export interface FoodIntakeItem {
  id: number
  food_id: number | null
  position: number
  name: string
  brand: string | null
  grams: number
  nutrition_per_100g_snapshot: NutritionValues
  nutrition: NutritionValues
  data_complete: boolean
  created_at: string
  updated_at: string
}

export interface FoodIntake {
  id: number
  meal_template_id: number | null
  consumed_at: string
  consumed_date: string
  meal_type: 'breakfast' | 'lunch' | 'dinner' | 'snack' | 'other'
  name: string | null
  notes: string | null
  items: FoodIntakeItem[]
  created_at: string
  updated_at: string
}

export interface NutritionComparisonValue {
  consumed: number | null
  target: number | null
  difference: number | null
  percent: number | null
}

export interface NutritionDaily {
  date: string
  timezone: string
  intakes: FoodIntake[]
  imported_meals: NutritionMealSummary[]
  nutrition_totals: NutritionValues
  nutrition_completeness: NutritionCompleteness
  data_complete: boolean
  target: NutritionTarget | null
  comparison: Record<keyof NutritionValues, NutritionComparisonValue>
}

export interface NutritionMealSummary {
  id: number
  consumed_on: string
  meal_name: string
  original_meal_name?: string
  meal_type: FoodIntake['meal_type']
  source_type: 'myfitnesspal_csv'
  nutrition: NutritionValues
  notes: string | null
}

export interface MyFitnessPalImportRow {
  type: 'weight' | 'nutrition'
  date: string
  status: 'new' | 'duplicate' | 'conflict'
  reason: string | null
  weight_kg?: number
  meal_name?: string
  nutrition?: NutritionValues
}

export interface MyFitnessPalImportReport {
  files: { type: 'weight' | 'nutrition' | 'exercise'; rows: number; ignored: boolean }[]
  counts: { new: number; duplicate: number; conflict: number; repeated_rows: number; weights: number; meals: number }
  rows: MyFitnessPalImportRow[]
  total_rows: number
  preview_token?: string
  expires_at?: string
  timezone?: string
  weight_unit?: 'kg' | 'lb'
  imported?: number
}
