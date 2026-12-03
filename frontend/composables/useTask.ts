export function useTask() {
  const busy = ref(false)
  const error = shallowRef<unknown>(null)
  async function run(action: () => Promise<void>) {
    busy.value = true
    error.value = null
    try {
      await action()
    } catch (e) {
      error.value = e
    } finally {
      busy.value = false
    }
  }
  return { busy, error, run }
}
