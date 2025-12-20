<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import {
  Plus
} from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import WalletCard from '@/components/transactions/cards/WalletCard.vue'
import AssetCard from '@/components/assets/AssetCard.vue'
import Transactions from '@/components/transactions/Transactions.vue'
import AddTransaction from '@/components/transactions/AddTransaction.vue'
import { Utils } from '@/utils/utils'
import { WalletUtils } from '@/utils/wallet'
import { useProfileStore } from '@/stores/useProfileStore'
import { useAuthStore } from '@/stores/useAuthStore'
import { useTransactionStore } from '@/stores/useTransactionStore'
import { useTransferEvents } from '@/composables/useTransferEvents'

// Stores
const profileStore = useProfileStore()
const authStore = useAuthStore()
const transactionStore = useTransactionStore()

// Reactive state
const greeting = ref(Utils.getGreeting())
const showTransferDialog = ref(false)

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

// Get assets data from store
const assets = computed(() => {
  return profileStore.profile?.assets || []
})

// Quick action handler
const handleAddOrder = () => {
  showTransferDialog.value = true
}

// Handle order placement
const handleOrder = async (data: { symbol: string, side: string, price: number, amount: number }) => {
  console.log('Order placed:', data)

  // Refresh profile to update wallet and asset balances
  await profileStore.fetchProfile()

  // Refresh orders list to show the new order
  await transactionStore.fetchOrders()

  // The real-time updates will be handled by Pusher events automatically
  // when the order is matched and executed
}

// Track if events have been initialized
let eventsInitialized = false

// Update greeting on mount
onMounted(async () => {
  // Load initial profile data
  await profileStore.fetchProfile()

  // Initialize Pusher events after profile is loaded
  const userId = authStore.userId || profileStore.profile?.id
  if (userId && !eventsInitialized) {
    console.log('DashboardView: Initializing transfer events for userId:', userId)
    useTransferEvents(userId)
    eventsInitialized = true
  }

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

    <!-- Assets Card -->
    <AssetCard :assets="assets" />

    <!-- Quick Actions -->
    <div class="flex flex-row">
      <Button
        @click="handleAddOrder"
        variant="outline"
        class="w-1/5 h-20 flex flex-col items-center justify-center space-y-2"
      >
        <Plus class="h-8 w-8" />
        <span>Add Order Limit</span>
      </Button>
    </div>

    <!-- Transactions Section -->
    <Transactions />

    <!-- Add Order Dialog -->
    <AddTransaction
      :open="showTransferDialog"
      @update:open="showTransferDialog = $event"
      @order="handleOrder"
    />
  </div>
</template>
