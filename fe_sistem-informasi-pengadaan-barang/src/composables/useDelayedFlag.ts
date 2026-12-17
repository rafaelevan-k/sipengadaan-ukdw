import { onScopeDispose, ref, watch, type Ref } from 'vue'

/**
 * Follows a boolean flag, but only turns on once the flag has stayed on for
 * `delayMs`. Use it for loading indicators so quick requests finish without
 * flashing a "loading" message over data that is already on screen.
 */
export function useDelayedFlag(source: Ref<boolean>, delayMs = 500): Ref<boolean> {
  const visible = ref(false)
  let timer: ReturnType<typeof setTimeout> | null = null

  const clearTimer = () => {
    if (timer !== null) {
      clearTimeout(timer)
      timer = null
    }
  }

  watch(
    source,
    (active) => {
      clearTimer()

      if (!active) {
        visible.value = false
        return
      }

      timer = setTimeout(() => {
        timer = null
        visible.value = source.value
      }, delayMs)
    },
    { immediate: true },
  )

  onScopeDispose(clearTimer)

  return visible
}
