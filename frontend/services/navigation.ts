export const navigationGroups = [
  { label: 'General', links: [{ to: '/dashboard', label: 'Resumen', mark: '◫' }, { to: '/body', label: 'Mi cuerpo', mark: '◎' }, { to: '/goals', label: 'Objetivos', mark: '↗' }, { to: '/reports', label: 'Informes', mark: '▥' }] },
  { label: 'Entrenamiento', links: [{ to: '/training/plans', label: 'Rutinas', mark: '◇' }, { to: '/training/sessions', label: 'Entrenar', mark: '▶' }, { to: '/training/progress', label: 'Progreso', mark: '▲' }, { to: '/training/exercises', label: 'Ejercicios', mark: '＋' }] },
  { label: 'Nutrición', links: [{ to: '/nutrition', label: 'Diario', mark: '◷' }, { to: '/nutrition/foods', label: 'Alimentos', mark: '◉' }, { to: '/nutrition/meals', label: 'Comidas', mark: '▦' }] },
  { label: 'Actividad', links: [{ to: '/activity', label: 'Actividad', mark: '◴' }] },
  { label: 'Sistema', links: [{ to: '/imports', label: 'Importar', mark: '▤' }, { to: '/settings', label: 'Ajustes', mark: '⚙' }] },
]
export const administrationGroup = { label: 'Administración', links: [{ to: '/admin', label: 'Administración', mark: '⚿' }] }
export const canonicalPage = (path: string) => path === '/body/documents' ? '/imports' : path === '/style-lab' ? '/settings' : path
export function breadcrumbs(path: string): { label: string; to?: string }[] {
  if (path === '/style-lab') return [{ label: 'FitOS', to: '/dashboard' }, { label: 'Ajustes', to: '/settings' }, { label: 'Laboratorio de estilos' }]
  const canonical = canonicalPage(path)
  const group = [...navigationGroups, administrationGroup].find(item => item.links.some(link => link.to === canonical))
  const page = group?.links.find(link => link.to === canonical)
  return [{ label: 'FitOS', to: '/dashboard' }, ...(group && group.label !== 'General' && group.label !== page?.label ? [{ label: group.label }] : []), { label: page?.label ?? 'Mi espacio' }]
}
