import type { Page } from '../types/api'
export class ApiError extends Error {
  constructor(
    message: string,
    public errors: Record<string, string[]> = {},
    public status = 0,
  ) {
    super(message)
  }
}
function token() {
  return decodeURIComponent(
    document.cookie
      .split('; ')
      .find((c) => c.startsWith('XSRF-TOKEN='))
      ?.slice(11) || '',
  )
}
export function createApi(base: string) {
  const apiBase = base.replace(/[/]+$/, '')

  async function csrf() {
    const r = await fetch(`${apiBase}/sanctum/csrf-cookie`, {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    }).catch(() => { throw new ApiError('No se ha podido conectar. Comprueba la conexión e inténtalo de nuevo.') })
    if (!r.ok)
      throw new ApiError('No se pudo iniciar una sesión segura.', {}, r.status)
  }
  async function request<T>(
    path: string,
    method = 'GET',
    body?: unknown,
  ): Promise<T> {
    if (method !== 'GET') await csrf()
    let response: Response
    try {
      response = await fetch(`${apiBase}/api/v1${path}`, {
        method,
        credentials: 'include',
        headers: {
          Accept: 'application/json',
          ...(body && !(body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}),
          ...(method !== 'GET' ? { 'X-XSRF-TOKEN': token() } : {}),
        },
        body: body instanceof FormData ? body : body ? JSON.stringify(body) : undefined,
      })
    } catch {
      throw new ApiError(
        'No se ha podido conectar. Comprueba la conexión e inténtalo de nuevo.',
      )
    }
    if (response.status === 204) return undefined as T
    const result = await response.json().catch(() => ({}))
    if (!response.ok)
      throw new ApiError(
        response.status === 401
          ? 'Tu sesión ha caducado. Vuelve a iniciar sesión.'
          : response.status === 429
            ? 'Demasiados intentos. Espera un minuto.'
            : result.message || 'No se pudo completar la operación.',
        result.errors || {},
        response.status,
      )
    return result as T
  }
  async function all<T>(path: string): Promise<T[]> {
    const rows: T[] = []
    let page = 1
    let last: number
    do {
      const r = await request<Page<T>>(
        `${path}${path.includes('?') ? '&' : '?'}per_page=100&page=${page}`,
      )
      rows.push(...r.data)
      last = r.meta.last_page
      page++
    } while (page <= last)
    return rows
  }
  async function upload(
    file: File,
    progress: (value: number) => void,
  ): Promise<void> {
    await csrf()
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest()
      xhr.open('POST', `${apiBase}/api/v1/documents`)
      xhr.withCredentials = true
      xhr.setRequestHeader('Accept', 'application/json')
      xhr.setRequestHeader('X-XSRF-TOKEN', token())
      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable) progress(Math.round((e.loaded / e.total) * 100))
      }
      xhr.onerror = () =>
        reject(new ApiError('La subida falló. Comprueba la conexión.'))
      xhr.onload = () => {
        if (xhr.status >= 200 && xhr.status < 300) resolve()
        else {
          let r
          try {
            r = JSON.parse(xhr.responseText)
          } catch {
            r = {}
          }
          reject(
            new ApiError(
              r.message || 'No se pudo subir el archivo.',
              r.errors || {},
              xhr.status,
            ),
          )
        }
      }
      const data = new FormData()
      data.append('file', file)
      xhr.send(data)
    })
  }
  async function download(id: number | string, name: string) {
    const path = typeof id === 'number' ? `/documents/${id}/download` : id
    let response: Response
    try {
      response = await fetch(`${apiBase}/api/v1${path}`, { credentials: 'include', headers: { Accept: 'application/pdf, application/json' } })
    } catch {
      throw new ApiError('No se ha podido conectar. Comprueba la conexión e inténtalo de nuevo.')
    }
    if (!response.ok) {
      const result = await response.json().catch(() => ({}))
      throw new ApiError(response.status === 429 ? 'Demasiados intentos. Espera un minuto.' : result.message || 'No se pudo descargar el documento.', result.errors || {}, response.status)
    }
    if (typeof id === 'string' && !response.headers.get('Content-Type')?.includes('application/pdf')) throw new ApiError('El servidor no ha devuelto un PDF válido.')
    const url = URL.createObjectURL(await response.blob())
    const a = document.createElement('a')
    a.href = url
    a.download = name
    document.body.appendChild(a)
    a.click()
    a.remove()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
  }
  return { request, all, upload, download }
}
