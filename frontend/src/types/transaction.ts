import type { PaginatedResponse } from './paginator'

export interface Transaction {
  id: string
  date: string
  sender_name: string
  receiver_name: string
  amount: number
  status: 'successful' | 'pending' | 'failed'
  transaction_type: 'credit' | 'debit' | 'unknown'
}

export interface TransactionResponse {
  message: string
  data: PaginatedResponse<Transaction>
}

export interface WalletAccount {
  account_number: string
  name: string
  email: string
}

export interface PaymentPayload {
  wallet_account_number: string
  amount: number
}