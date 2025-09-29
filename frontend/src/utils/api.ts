// composables/useApi.ts
import axios from 'axios'
import type { AxiosResponse } from 'axios'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores/useAuthStore'
import router from '@/router'

// use baseURL from .env
const baseURL = import.meta.env.VITE_API_URL

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

interface ApiOptions {
  method?: Method
  url: string
  baseUrl?: string // Allow custom baseUrl
  data?: any
  params?: any
  headers?: Record<string, string>
  responseType?: 'json' | 'blob' | 'text' | 'arraybuffer' | 'document' | 'stream'
  showError?: boolean
  showSuccess?: boolean
  successMessage?: string
  errorMessage?: string
  throwOnError?: boolean // Throw errors instead of returning null (default: true)
}

export async function useApi<T = any>(options: ApiOptions): Promise<AxiosResponse<T> | null> {
  // Get token from auth store
  const authStore = useAuthStore()
  const token = authStore.token

  // Default headers
  const isFormData = (data: any) => typeof FormData !== 'undefined' && data instanceof FormData

  const defaultHeaders: Record<string, string> = {
    Accept: 'application/json',
    // Only add JSON header if NOT uploading FormData
    ...(isFormData(options.data) ? {} : { 'Content-Type': 'application/json' }),
    // Add Bearer token if available
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
  }

  // Merge default headers with user-supplied ones
  const mergedHeaders = {
    ...defaultHeaders,
    ...options.headers,
  }

  // Use custom baseUrl if provided, otherwise use default
  const apiBaseUrl = options.baseUrl || baseURL

  // Build the full URL for logging
  const fullUrl = `${apiBaseUrl}${options.url}`

  try {
    const response = await axios.request<T>({
      method: options.method ?? 'GET',
      url: fullUrl,
      data: options.data,
      params: options.params,
      headers: mergedHeaders,
      responseType: options.responseType || 'json',
    })

    // Check if response status indicates success (2xx)
    if (response.status >= 200 && response.status < 300) {
      if (options.showSuccess && options.successMessage) {
        toast.success(options.successMessage)
      }
      return response
    } else {
      // Handle non-2xx responses as errors (though axios usually throws for these)
      const errorMessage =
        (response.data as any)?.message ||
        options.errorMessage ||
        `Request failed with status ${response.status}`

      if (options.showError !== false) {
        toast.error(errorMessage)
      }

      if (options.throwOnError !== false) {
        throw new Error(errorMessage)
      }

      return null
    }
  } catch (error: any) {
    // Handle axios errors (network errors, 4xx, 5xx responses, etc.)
    let errorMessage = options.errorMessage || 'An error occurred'
    
    if (error.response) {
      // Handle 401 Unauthorized - clear session and redirect to login
      if (error.response.status === 401) {
        authStore.clearSession()
        
        // Only redirect if not already on login page
        if (router.currentRoute.value.name !== 'login') {
          router.push({ name: 'login' })
          toast.error('Session expired. Please login again.')
        }
        return null
      }

      // The request was made and the server responded with a status code
      // that falls out of the range of 2xx
      errorMessage = error.response.data?.message || 
                    error.response.data?.error ||
                    options.errorMessage ||
                    `Request failed with status ${error.response.status}`
      
      // Check for validation errors (Laravel format)
      if (error.response.data?.errors) {
        const firstError = Object.values(error.response.data.errors)[0]
        if (Array.isArray(firstError) && firstError.length > 0) {
          errorMessage = firstError[0]
        }
      }
    } else if (error.request) {
      // The request was made but no response was received
      errorMessage = 'No response from server. Please check your connection.'
    } else {
      // Something happened in setting up the request that triggered an Error
      errorMessage = error.message || options.errorMessage || 'An error occurred'
    }

    // Show error toast if enabled
    if (options.showError !== false) {
      toast.error(errorMessage)
    }

    // Throw error if enabled (default behavior)
    if (options.throwOnError !== false) {
      throw error
    }

    return null
  }
}
