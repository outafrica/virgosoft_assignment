import { onMounted, onUnmounted } from 'vue'
import echo from '@/utils/echo'
import { useProfileStore } from '@/stores/useProfileStore'
import { useTransactionStore } from '@/stores/useTransactionStore'
import { toast } from 'vue-sonner'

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

  const handleOrderMatched = (data: any) => {
    console.log('Order matched event received:', data)

    // Show success toast notification
    const trade = data.trade
    if (trade) {
      toast.success(
        `Trade executed! ${trade.amount} ${trade.symbol} at $${trade.price}`,
        {
          description: `Fee: $${trade.fee} | Total: $${trade.total_cost}`,
        }
      )
    }

    // Update wallet balance and assets
    if (profileStore.profile?.wallet) {
      profileStore.fetchProfile()
    }

    // Refresh orders list
    transactionStore.fetchOrders()
  }

  const handleOrderCancelled = (data: any) => {
    console.log('Order cancelled event received:', data)

    // Update wallet balance and assets
    if (profileStore.profile?.wallet) {
      profileStore.fetchProfile()
    }

    // Refresh orders list
    transactionStore.fetchOrders()
  }

  onMounted(() => {
    // Subscribe to user-specific channel
    channel = echo.channel(`private-user.${userId}`)

    // Listen for transfer completed events
    channel.listen('transfer.completed', handleTransferCompleted)
    channel.listen('.transfer.completed', handleTransferCompleted)

    // Listen for order matched events
    channel.listen('order.matched', handleOrderMatched)
    channel.listen('.order.matched', handleOrderMatched)

    // Listen for order cancelled events
    channel.listen('order.cancelled', handleOrderCancelled)
    channel.listen('.order.cancelled', handleOrderCancelled)

    console.log(`Subscribed to private-user.${userId} channel for transfer and order events`)
  })

  onUnmounted(() => {
    // Cleanup: leave channel
    if (channel) {
      echo.leaveChannel(`private-user.${userId}`)
      console.log(`Left private-user.${userId} channel`)
    }
  })

  return {
    // Expose any reactive state or methods if needed
  }
}
