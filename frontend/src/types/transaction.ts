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

// Order types based on OrderResource
export interface OrderUser {
  id: string
  name: string
  email: string
}

export interface OrderAsset {
  id: string
  symbol: 'BTC' | 'ETH'
}

export interface Trade {
  id: string
  buy_order_id: string
  sell_order_id: string
  amount: number
  price: number
  fee: number
  total_cost: number
  created_at: string
}

export interface Order {
  id: string
  user: OrderUser
  asset: OrderAsset
  side: 'buy' | 'sell'
  price: number
  amount: number
  status: 'open' | 'filled' | 'cancelled'
  trades: Trade[]
  created_at: string
  updated_at: string
}

export interface OrderResponse {
  message: string
  data: PaginatedResponse<Order>
}

export interface OrderFilters {
  per_page?: number
  page?: number
  order_by?: 'id' | 'amount' | 'price' | 'status' | 'created_at' | 'updated_at'
  order_direction?: 'asc' | 'desc'
  symbol?: 'BTC' | 'ETH'
  side?: 'buy' | 'sell'
  status?: 'open' | 'filled' | 'cancelled'
}