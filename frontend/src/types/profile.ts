export interface Wallet {
  id: string
  account_number: string
  balance: number
  currency: string
}

export interface UserProfile {
  id: string
  name: string
  email: string
  wallet: Wallet
}