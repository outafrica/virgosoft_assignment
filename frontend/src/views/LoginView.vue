<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { useAuthStore } from '@/stores/useAuthStore'
import type { LoginCredentials } from '@/stores/useAuthStore'

const router = useRouter()
const authStore = useAuthStore()

// Form state
const credentials = reactive<LoginCredentials>({
  email: '',
  password: ''
})

const errors = reactive({
  email: '',
  password: ''
})

const isLoading = ref(false)

// Form validation
const validateForm = () => {
  let isValid = true

  // Reset errors
  errors.email = ''
  errors.password = ''

  // Email validation
  if (!credentials.email) {
    errors.email = 'Email is required'
    isValid = false
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(credentials.email)) {
    errors.email = 'Please enter a valid email address'
    isValid = false
  }

  // Password validation
  if (!credentials.password) {
    errors.password = 'Password is required'
    isValid = false
  } else if (credentials.password.length < 6) {
    errors.password = 'Password must be at least 6 characters'
    isValid = false
  }

  return isValid
}

// Handle form submission
const handleSubmit = async () => {
  if (!validateForm()) return

  isLoading.value = true

  try {
    const success = await authStore.login(credentials)

    if (success) {
      // Redirect to dashboard
      router.push('/dashboard')
    }
  } finally {
    isLoading.value = false
  }
}

// Handle input changes to clear errors
const clearFieldError = (field: keyof typeof errors) => {
  errors[field] = ''
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
      <!-- Header -->
      <div class="text-center">
        <h1 class="text-3xl font-bold text-gray-900">Welcome to Pimono</h1>
        <p class="mt-2 text-gray-600">Sign in to your account</p>
      </div>

      <!-- Login Card -->
      <Card class="mt-8">
        <CardHeader>
          <CardTitle class="text-center">Sign In</CardTitle>
          <CardDescription class="text-center">
            Enter your email and password to access your account
          </CardDescription>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="handleSubmit" class="space-y-6">
            <!-- Email Field -->
            <div class="space-y-2">
              <Label for="email">Email Address</Label>
              <Input
                id="email"
                v-model="credentials.email"
                type="email"
                placeholder="john@example.com"
                :class="{ 'border-red-500': errors.email }"
                @input="clearFieldError('email')"
                :disabled="isLoading"
                required
              />
              <p v-if="errors.email" class="text-sm text-red-500">{{ errors.email }}</p>
            </div>

            <!-- Password Field -->
            <div class="space-y-2">
              <Label for="password">Password</Label>
              <Input
                id="password"
                v-model="credentials.password"
                type="password"
                placeholder="Enter your password"
                :class="{ 'border-red-500': errors.password }"
                @input="clearFieldError('password')"
                :disabled="isLoading"
                required
              />
              <p v-if="errors.password" class="text-sm text-red-500">{{ errors.password }}</p>
            </div>

            <!-- Submit Button -->
            <Button
              type="submit"
              class="w-full"
              :disabled="isLoading"
            >
              <span v-if="isLoading">Signing in...</span>
              <span v-else>Sign In</span>
            </Button>
          </form>
        </CardContent>
      </Card>

      <!-- Demo Credentials Info -->
      <Card class="bg-blue-50 border-blue-200">
        <CardContent class="pt-4">
          <div class="text-sm text-blue-800">
            <p class="font-medium mb-2">Sender Credentials:</p>
            <p>Email: sender@user.com</p>
            <p>Password: password</p>
            <p>Account: 12345678</p>
          </div>
          <div class="pt-4 text-sm text-blue-800">
            <p class="font-medium mb-2">Recipient Credentials:</p>
            <p>Email: receiver@user.com</p>
            <p>Password: password</p>
            <p>Account: 87654321</p>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
