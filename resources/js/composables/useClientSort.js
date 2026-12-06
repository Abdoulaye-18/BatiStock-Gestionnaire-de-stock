import { computed, ref, unref } from 'vue'

export function useClientSort(source) {
  const sortKey = ref('')
  const sortDir = ref('asc')

  const sorted = computed(() => {
    const rows = unref(source) ?? []
    if (!sortKey.value) return rows
    const direction = sortDir.value === 'asc' ? 1 : -1
    return [...rows].sort((a, b) => String(a[sortKey.value] ?? '').localeCompare(String(b[sortKey.value] ?? ''), 'fr', { numeric: true, sensitivity: 'base' }) * direction)
  })

  function toggleSort(key) {
    if (sortKey.value === key) sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
    else {
      sortKey.value = key
      sortDir.value = 'asc'
    }
  }

  return { sorted, sortKey, sortDir, toggleSort }
}
