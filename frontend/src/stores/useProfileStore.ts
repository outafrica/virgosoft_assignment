import { defineStore } from 'pinia'
import { useApi } from '@/utils/api'
import type { UserProfile } from '@/types/profile'

export const useProfileStore = defineStore('profile', {
  state: () => ({
    profile: null as UserProfile | null,
    loading: false,
  }),

  actions: {
    async fetchProfile() {
      this.loading = true

      try {
        const response = await useApi({
          method: 'GET',
          url: `/user/profile`,
          showError: true,
        })

        if (response?.data?.data) {
          this.profile = response.data.data
        }
      } finally {
        this.loading = false
      }
    },
  },
})
