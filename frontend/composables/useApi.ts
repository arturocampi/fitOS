import { ApiError, createApi } from '~/services/api'
import type { User } from '~/types/api'

export function useApi() {
  const raw = createApi(useRuntimeConfig().public.apiBase)
  const user = useState<User | null>('user', () => null)
  const router = useRouter()
  async function checked<T>(action: () => Promise<T>): Promise<T> {
    try {
      return await action()
    } catch (error) {
      if (error instanceof ApiError && error.status === 401 && user.value) {
        user.value = null
        if (router.currentRoute.value.path !== '/login') await router.replace('/login')
      }
      throw error
    }
  }
  return {
    ...raw,
    request: <T>(path: string, method = 'GET', body?: unknown) => checked(() => raw.request<T>(path, method, body)),
    all: <T>(path: string) => checked(() => raw.all<T>(path)),
    upload: (...args: Parameters<typeof raw.upload>) => checked(() => raw.upload(...args)),
    download: (...args: Parameters<typeof raw.download>) => checked(() => raw.download(...args)),
  }
}
