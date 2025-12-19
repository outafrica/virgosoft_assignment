export interface Wallet {
  id: string
  account_number: string
  balance: number
  currency: string
}

export interface Asset {
  id: string
  symbol: 'BTC' | 'ETH'
  amount: number
  locked_amount: number
}

export interface UserProfile {
  id: string
  name: string
  email: string
  wallet: Wallet
  assets: Asset[]
}
