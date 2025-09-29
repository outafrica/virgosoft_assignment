<script setup lang="ts">
import { RouterView } from 'vue-router'
import { Toaster } from 'vue-sonner'
import 'vue-sonner/style.css'

// Define toastClasses for styling toasts based on type
const toastClasses = {
  toast: ({ type }: { type: string }) => {
    return [
      'rounded-lg px-4 py-3 shadow-md border transition-all duration-300',
      type === 'success' && 'bg-green-50 border-green-400 text-green-800',
      type === 'error' && 'bg-red-50 border-red-400 text-red-800',
      type === 'info' && 'bg-blue-50 border-blue-400 text-blue-800',
      type === 'warning' && 'bg-yellow-50 border-yellow-400 text-yellow-800',
    ]
      .filter(Boolean)
      .join(' ')
  },
  description: 'text-sm text-gray-600',
  title: 'font-semibold',
  actionButton: 'bg-black text-white rounded px-2 py-1 text-xs',
}
</script>

<template>
  <Toaster
    position="top-right"
    richColors
    :toastClasses="toastClasses"
    closeButton
  />
  <RouterView />
</template>

<style scoped></style>
