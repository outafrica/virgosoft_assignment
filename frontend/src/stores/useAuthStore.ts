import { defineStore } from 'pinia'
import { useApi } from '@/utils/api'
import { useProfileStore } from './useProfileStore'

export interface LoginCredentials {
  email: string
  password: string
}

interface User {
  id: string
  name: string
  email: string
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    isAuthenticated: false,
    loading: false,
    token: localStorage.getItem('token') || (null as string | null),
    user: JSON.parse(localStorage.getItem('user') || 'null') as User | null,
  }),

  actions: {
    async login(credentials: LoginCredentials) {
      this.loading = true

      try {
        const response = await useApi({
          method: 'POST',
          url: '/auth/login',
          data: credentials,
          showError: true,
          successMessage: 'Login successful!',
        })

        if (response?.status == 200) {
          this.isAuthenticated = true
          this.token = response.data.data.token
          this.user = response.data.data.user

          // Store token and user in localStorage for persistence
          if (this.token) {
            localStorage.setItem('token', this.token)
          }
          if (this.user) {
            localStorage.setItem('user', JSON.stringify(this.user))
          }

          console.log('User logged in:', this.user)

          // Fetch user profile data (with wallet)
          const profileStore = useProfileStore()
          await profileStore.fetchProfile()

          return true
        }
        return false
      } catch (error) {
        console.error('Login failed:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async logout() {
      try {
        // Call logout endpoint if needed
        await useApi({
          method: 'POST',
          url: '/auth/logout',
          showError: false,
        })
      } catch (error) {
        console.error('Logout error:', error)
      } finally {
        // Clear state regardless of API call result
        this.clearSession()
      }
    },

    async checkAuth() {
      try {
        // Check if we have a token and user
        if (!this.token || !this.user) {
          this.isAuthenticated = false
          return false
        }

        // Verify authentication by fetching user profile
        const profileStore = useProfileStore()
        await profileStore.fetchProfile()

        if (profileStore.profile) {
          this.isAuthenticated = true
          return true
        } else {
          this.clearSession()
          return false
        }
      } catch (error) {
        this.clearSession()
        return false
      }
    },

    // Clear user session (used when unauthorized or session expired)
    clearSession() {
      this.isAuthenticated = false
      this.token = null
      this.user = null
      
      // Clear from localStorage
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      localStorage.removeItem('userId') // Remove old userId if exists
      
      // Clear profile store
      const profileStore = useProfileStore()
      profileStore.profile = null
    },
  },
})
