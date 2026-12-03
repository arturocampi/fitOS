export const stylePresets = [
  { id: 'current', name: 'FitOS actual', description: 'Azul noche, acento cian y tarjetas suaves.', swatches: ['#0b1120', '#111827', '#42c5f5'] },
  { id: 'paper', name: 'Claro esencial', description: 'Fondos claros, líneas limpias y acento azul.', swatches: ['#f3f6fa', '#ffffff', '#036b91'] },
  { id: 'graphite', name: 'Grafito', description: 'Grises neutros, violeta y contornos definidos.', swatches: ['#141416', '#202024', '#c4b5fd'] },
  { id: 'sand', name: 'Editorial arena', description: 'Tonos cálidos, títulos con serif y acento terracota.', swatches: ['#f4efe6', '#fffcf5', '#9c422a'] },
] as const

export type StylePreset = typeof stylePresets[number]['id']
export type PreviewDensity = 'compact' | 'comfortable'
