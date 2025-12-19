import { defineStore } from 'pinia'
import { useApi } from '@/utils/api'
import type { PaginationMeta } from '@/types/paginator'
import type { Transaction, WalletAccount, PaymentPayload, Order, OrderFilters } from '@/types/transaction'

export const useTransactionStore = defineStore('transactions', {
  state: () => ({
    data: [] as Transaction[],
    orders: [] as Order[],
    meta: {} as PaginationMeta,
    ordersMeta: {} as PaginationMeta,
    loading: false,
  }),

  actions: {
    async fetchTransactions(
      params: {
        search_text?: string
        per_page?: number
        page?: number
      } = {},
    ) {
      this.loading = true

      try {
        const response = await useApi({
          method: 'GET',
          url: '/transactions',
          params,
          showError: true,
        })

        if (response?.data?.data?.data) {
          this.data = response.data.data.data
          this.meta = response.data.data.meta
        }
      } finally {
        this.loading = false
      }
    },

    async makePayment(payload: PaymentPayload) {
      this.loading = true

      try {
        const response = await useApi({
          method: 'POST',
          url: '/transactions',
          data: payload,
          showSuccess: true,
        })

        if (response?.data?.data) {
          // Refresh transactions after successful payment
          await this.fetchTransactions()
          return response.data.data
        }
      } finally {
        this.loading = false
      }
    },

    async verifyWalletAccount(accountNumber: string): Promise<WalletAccount | null> {
      this.loading = true

      try {
        const response = await useApi({
          method: 'POST',
          url: '/transactions/verify-account',
          data: { account_number: accountNumber },
          showError: false,
        })

        if (response?.data?.data) {
          return response.data.data as WalletAccount
        }

        return null
      } finally {
        this.loading = false
      }
    },

    async createOrder(payload: { symbol: string; side: string; price: number; amount: number }) {
      this.loading = true

      try {
        const response = await useApi({
          method: 'POST',
          url: '/orders',
          data: payload,
          showSuccess: true,
        })

        if (response?.data?.data) {
          return response.data.data
        }
      } finally {
        this.loading = false
      }
    },

    async fetchOrders(filters: OrderFilters = {}) {
      console.log('fetchOrders called with filters:', filters)
      this.loading = true

      try {
        const response = await useApi({
          method: 'GET',
          url: '/orders',
          params: filters,
          showError: true,
        })

        console.log('fetchOrders response:', response)

        if (response?.data?.data) {
          this.orders = response.data.data
          this.ordersMeta = response.data.meta
          console.log('Orders updated:', this.orders.length, 'orders')
        } else {
          console.log('No orders data in response')
        }
      } catch (error) {
        console.error('fetchOrders error:', error)
      } finally {
        this.loading = false
      }
    },

    async cancelOrder(orderId: string) {
      this.loading = true

      try {
        const response = await useApi({
          method: 'POST',
          url: `/orders/${orderId}/cancel`,
          showSuccess: true,
        })

        if (response?.data?.data) {
          // Update the order in the local state
          const orderIndex = this.orders.findIndex((order: Order) => order.id === orderId)
          if (orderIndex !== -1) {
            this.orders[orderIndex] = response.data.data
          }
          return response.data.data
        }
      } finally {
        this.loading = false
      }
    },
  },
})
