import type { Exercise } from '../types/api'

export const muscleGroups: Record<string, string> = {
  chest: 'Pecho',
  back: 'Espalda',
  shoulders: 'Hombros',
  biceps: 'Bíceps',
  triceps: 'Tríceps',
  forearms: 'Antebrazos',
  quadriceps: 'Cuádriceps',
  hamstrings: 'Isquiotibiales',
  glutes: 'Glúteos',
  calves: 'Gemelos',
  core: 'Core',
  full_body: 'Cuerpo completo',
  other: 'Otro',
}

export const muscleIcons: Record<string, string> = {
  chest: '◒',
  back: '◓',
  shoulders: '⌒',
  biceps: '💪',
  triceps: '◖',
  forearms: '🤜',
  quadriceps: '🦵',
  hamstrings: '◗',
  glutes: '◉',
  calves: '♢',
  core: '◎',
  full_body: '🧍',
  other: '＋',
}

export const equipmentOptions: Record<string, string> = {
  bodyweight: 'Peso corporal',
  dumbbells: 'Mancuernas',
  barbell: 'Barra',
  kettlebell: 'Kettlebell',
  machine: 'Máquina',
  cable: 'Polea',
  bands: 'Bandas',
  other: 'Otro',
}

export const equipmentIcons: Record<string, string> = {
  bodyweight: '◎',
  dumbbells: '●━●',
  barbell: '━●━━●━',
  kettlebell: '◉⌒',
  machine: '▦',
  cable: '⌁',
  bands: '∞',
  other: '＋',
}

export interface ExerciseDraft {
  name: string
  primary_muscle_group: string
  equipment: string
  instructions: string
  is_active: boolean
}

export function exerciseDraft(exercise?: Exercise): ExerciseDraft {
  return {
    name: exercise?.name ?? '',
    primary_muscle_group: exercise?.primary_muscle_group ?? 'chest',
    equipment: exercise?.equipment ?? 'bodyweight',
    instructions: exercise?.instructions ?? '',
    is_active: exercise?.is_active ?? true,
  }
}

export function exercisePayload(draft: ExerciseDraft) {
  return {
    ...draft,
    instructions: draft.instructions || null,
  }
}
