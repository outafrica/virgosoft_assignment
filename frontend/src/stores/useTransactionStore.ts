import { defineStore } from 'pinia'
import { useApi } from '@/utils/api'
import type { PaginationMeta } from '@/types/paginator'
import type { Transaction, WalletAccount, PaymentPayload } from '@/types/transaction'

export const useTransactionStore = defineStore('transactions', {
  state: () => ({
    data: [] as Transaction[],
    meta: {} as PaginationMeta,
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
  },
})
