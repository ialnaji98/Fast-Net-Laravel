import { defineStore } from 'pinia'

export const useNavStore = defineStore('nav', {
  state: () => ({
    empId:   null,
    distId:  null,
    subId:   null,
    bbSubId: null,
  }),
})
