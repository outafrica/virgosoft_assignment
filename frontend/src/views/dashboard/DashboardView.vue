<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import {
  ArrowUpRight
} from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import WalletCard from '@/components/transactions/cards/WalletCard.vue'
import Transactions from '@/components/transactions/Transactions.vue'
import AddTransaction from '@/components/transactions/AddTransaction.vue'
import { Utils } from '@/utils/utils'
import { WalletUtils } from '@/utils/wallet'
import { useProfileStore } from '@/stores/useProfileStore'
import { useAuthStore } from '@/stores/useAuthStore'
import { useTransferEvents } from '@/composables/useTransferEvents'

// Stores
const profileStore = useProfileStore()
const authStore = useAuthStore()

// Reactive state
const greeting = ref(Utils.getGreeting())
const showTransferDialog = ref(false)

// Initialize Pusher events for authenticated user
const currentUserId = computed(() => authStore.userId || profileStore.profile?.id || '')
if (currentUserId.value) {
  useTransferEvents(currentUserId.value)
}

// Get wallet data from store or fallback to utils
const wallet = computed(() => {
  if (profileStore.profile?.wallet) {
    return {
      id: profileStore.profile.wallet.account_number,
      currency: profileStore.profile.wallet.currency,
      balance: profileStore.profile.wallet.balance
    }
  }
  // Fallback to WalletUtils
  const walletBalance = WalletUtils.getBalance()
  return {
    id: 'ACC-1234567890',
    currency: walletBalance.currency,
    balance: walletBalance.available
  }
})

// Quick action handler
const handleSend = () => {
  showTransferDialog.value = true
}

// Handle transfer completion
const handleTransfer = (data: { recipientId: string, amount: number }) => {
  console.log('Transfer initiated:', data)

  // The real-time updates will be handled by Pusher events automatically
  // when the transfer.completed event is broadcast from the backend
}

// Update greeting on mount
onMounted(async () => {
  // Load initial profile data
  await profileStore.fetchProfile()

  const timer = setInterval(() => {
    greeting.value = Utils.getGreeting()
  }, 60000) // Update every minute

  return () => clearInterval(timer)
})
</script>

<template>
  <div class="p-6 space-y-6">
    <!-- Welcome Message -->
    <div>
      <h1 class="text-3xl font-bold">{{ greeting }}!</h1>
      <p class="text-muted-foreground mt-1">Here's your financial overview</p>
    </div>

    <!-- Wallet Card -->
    <WalletCard :wallet="wallet" />

    <!-- Quick Actions -->
    <div class="flex flex-row">
      <Button
        @click="handleSend"
        variant="outline"
        class="w-1/5 h-20 flex flex-col items-center justify-center space-y-2"
      >
        <ArrowUpRight class="h-8 w-8" />
        <span>Send Money</span>
      </Button>
    </div>

    <!-- Transactions Section -->
    <Transactions />

    <!-- Add Transaction Dialog -->
    <AddTransaction
      :open="showTransferDialog"
      @update:open="showTransferDialog = $event"
      @transfer="handleTransfer"
    />
  </div>
</template>
