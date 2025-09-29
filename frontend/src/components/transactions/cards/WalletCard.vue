<script setup lang="ts">
import { ref, computed } from 'vue'
import { Eye, EyeOff } from 'lucide-vue-next'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Utils } from '@/utils/utils'

interface WalletProps {
  id: string
  currency: string
  balance: number
}

const props = defineProps<{
  wallet: WalletProps
}>()

// Reactive state
const showBalance = ref(false)

// Format balance display
const formattedBalance = computed(() => {
  return Utils.formatMoney(props.wallet.balance, {
    currency: props.wallet.currency,
    showCurrency: true
  })
})

// Toggle balance visibility
const toggleBalance = () => {
  showBalance.value = !showBalance.value
}
</script>

<template>
  <Card class="w-full sm:w-1/2 bg-green-600 text-white">
    <CardContent class="p-6">
      <div class="flex items-start justify-between">
        <div class="space-y-2">
          <p class="text-sm opacity-90">Account Number</p>
          <p class="text-lg font-semibold" :class="{ 'blur-md': !showBalance }">
            {{ wallet.id }}
          </p>
        </div>
        <Button
          @click="toggleBalance"
          variant="ghost"
          size="icon"
          class="text-white hover:bg-green-700"
        >
          <Eye v-if="!showBalance" class="h-5 w-5" />
          <EyeOff v-else class="h-5 w-5" />
        </Button>
      </div>
      <div class="mt-6 space-y-2">
        <p class="text-sm opacity-90">Available Balance</p>
        <p class="text-3xl font-bold" :class="{ 'blur-md': !showBalance }">
          {{ formattedBalance }}
        </p>
      </div>
    </CardContent>
  </Card>
</template>
