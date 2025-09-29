import { Utils } from './utils'

export interface WalletBalance {
  available: number
  currency: string
}

export interface TransferValidation {
  isValid: boolean
  error?: string
  shortfall?: number
}

export const WalletUtils = {
  /**
   * Get the current wallet balance (mock data for now)
   * In production, this would fetch from API
   */
  getBalance(): WalletBalance {
    return {
      available: 25450.0,
      currency: 'AED',
    }
  },

  /**
   * Calculate transfer commission (1.5%)
   */
  calculateCommission(amount: number): number {
    return amount * 0.015
  },

  /**
   * Calculate total amount to be deducted (amount + commission)
   */
  calculateTotalDeduction(amount: number): number {
    return amount + this.calculateCommission(amount)
  },

  /**
   * Validate if user has sufficient balance for transfer
   */
  validateSufficientBalance(amount: number): TransferValidation {
    const balance = this.getBalance()
    const totalDeduction = this.calculateTotalDeduction(amount)

    if (amount <= 0) {
      return {
        isValid: false,
        error: 'Amount must be greater than zero',
      }
    }

    if (totalDeduction > balance.available) {
      return {
        isValid: false,
        error: `Insufficient balance.`,
        shortfall: totalDeduction - balance.available
      }
    }

    return {
      isValid: true,
    }
  },

  /**
   * Validate transfer limits
   */
  validateTransferLimits(amount: number): TransferValidation {
    const MIN_TRANSFER = 1.0
    const MAX_TRANSFER = 50000.0

    if (amount < MIN_TRANSFER) {
      return {
        isValid: false,
        error: `Minimum transfer amount is ${Utils.formatMoney(MIN_TRANSFER, { currency: 'AED', showCurrency: true })}`,
      }
    }

    if (amount > MAX_TRANSFER) {
      return {
        isValid: false,
        error: `Maximum transfer amount is ${Utils.formatMoney(MAX_TRANSFER, { currency: 'AED', showCurrency: true })}`,
      }
    }

    return {
      isValid: true,
    }
  },

  /**
   * Comprehensive transfer validation
   */
  validateTransfer(amount: number): TransferValidation {
    // Check transfer limits first
    const limitsCheck = this.validateTransferLimits(amount)
    if (!limitsCheck.isValid) {
      return limitsCheck
    }

    // Then check balance
    const balanceCheck = this.validateSufficientBalance(amount)
    if (!balanceCheck.isValid) {
      return balanceCheck
    }

    return {
      isValid: true,
    }
  },
}
