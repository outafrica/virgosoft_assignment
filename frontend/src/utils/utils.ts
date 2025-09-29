export const Utils = {
  formatMoney(
    amount: number | string,
    options: {
      currency?: string
      showCurrency?: boolean
      decimals?: number
    } = {},
  ): string {
    const { currency = 'AED', showCurrency = false, decimals = 2 } = options

    // Convert to number if string
    const numAmount = typeof amount === 'string' ? parseFloat(amount) : amount

    // Handle invalid numbers
    if (isNaN(numAmount)) return '0.00'

    // Format with commas and decimals
    const formatted = numAmount.toLocaleString('en-US', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    })

    // Add currency if requested
    return showCurrency ? `${currency} ${formatted}` : formatted
  },

  getGreeting(): string {
    const hour = new Date().getHours()
    if (hour < 12) return 'Good morning'
    if (hour < 18) return 'Good afternoon'
    return 'Good evening'
  },

  formatDateTime(dateString: string): string {
    const date = new Date(dateString)
    
    const dateOptions: Intl.DateTimeFormatOptions = {
      month: 'short',
      day: 'numeric',
      year: 'numeric'
    }
    
    const timeOptions: Intl.DateTimeFormatOptions = {
      hour: '2-digit',
      minute: '2-digit',
      hour12: true
    }
    
    const formattedDate = date.toLocaleDateString('en-US', dateOptions)
    const formattedTime = date.toLocaleTimeString('en-US', timeOptions)
    
    return `${formattedDate} - ${formattedTime}`
  },
}
