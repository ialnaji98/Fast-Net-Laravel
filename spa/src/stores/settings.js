import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useSettingsStore = defineStore('settings', () => {
  const loaded = ref(false)
  const networkName = ref('فاست نت')
  const shiftHours = ref(8)
  const overtimeRate = ref(0)
  const sheetCards = ref(60)
  const sheetCardPrice = ref(2)
  const sheetPrice = ref(110)
  const cardCategories = ref([])
  const today = ref('')

  function setFromState(state) {
    if (!state) return
    networkName.value = state.network_name || 'فاست نت'
    shiftHours.value = state.shift_hours || 8
    overtimeRate.value = state.overtime_rate || 0
    sheetCards.value = state.sheet_cards || 60
    sheetCardPrice.value = state.sheet_card_price || 2
    sheetPrice.value = state.sheet_price || 110
    cardCategories.value = state.card_categories || []
    loaded.value = true
  }

  return { loaded, networkName, shiftHours, overtimeRate, sheetCards, sheetCardPrice, sheetPrice, cardCategories, today, setFromState }
})
