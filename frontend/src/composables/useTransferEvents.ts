import { onMounted, onUnmounted } from 'vue'
import echo from '@/utils/echo'
import { useProfileStore } from '@/stores/useProfileStore'
import { useTransactionStore } from '@/stores/useTransactionStore'

export interface TransferEventData {
  transfer: {
    id: string
    sender_id: number
    receiver_id: number
    amount: number
    description: string
    status: string
    created_at: string
    updated_at: string
  }
  type: string
  message: string
  timestamp: string
}

export function useTransferEvents(userId: string) {
  const profileStore = useProfileStore()
  const transactionStore = useTransactionStore()

  let channel: any = null

  const handleTransferCompleted = (data: TransferEventData) => {
    console.log('Transfer completed event received:', data)

    // Update wallet balance
    if (profileStore.profile?.wallet) {
      // Refresh profile to get updated balance
      profileStore.fetchProfile()
    }

    // Refresh transactions list
    transactionStore.fetchTransactions()
  }

  onMounted(() => {
    // Subscribe to user-specific channel
    channel = echo.channel(`user.${userId}`)

    // Listen for transfer completed events
    channel.listen('transfer.completed', handleTransferCompleted)
    channel.listen('.transfer.completed', handleTransferCompleted)

    console.log(`Subscribed to user.${userId} channel for transfer events`)
  })

  onUnmounted(() => {
    // Cleanup: leave channel
    if (channel) {
      echo.leaveChannel(`user.${userId}`)
      console.log(`Left user.${userId} channel`)
    }
  })

  return {
    // Expose any reactive state or methods if needed
  }
}
