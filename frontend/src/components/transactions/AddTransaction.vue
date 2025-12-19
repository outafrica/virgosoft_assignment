<script setup lang="ts">
import { ref, computed } from 'vue'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter
} from '@/components/ui/dialog'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Card, CardContent } from '@/components/ui/card'
import { Utils } from '@/utils/utils'
import { useProfileStore } from '@/stores/useProfileStore'
import { useTransactionStore } from '@/stores/useTransactionStore'

// Props
const props = defineProps<{
  open: boolean
}>()

// Emits
const emit = defineEmits<{
  'update:open': [value: boolean]
  'order': [data: { symbol: string, side: string, price: number, amount: number }]
}>()

// Stores
const profileStore = useProfileStore()
const transactionStore = useTransactionStore()

// Get currency from user profile
const currency = computed(() => profileStore.profile?.wallet?.currency || 'USD')

// Get wallet balance
const walletBalance = computed(() => profileStore.profile?.wallet?.balance || 0)

// Get user's assets
const userAssets = computed(() => profileStore.profile?.assets || [])

// Form state
const symbol = ref<string>('')
const side = ref<string>('')
const price = ref('')
const amount = ref('')
const isLoading = ref(false)
const validationError = ref('')

// Calculate total cost for buy orders
const totalCost = computed(() => {
  const priceValue = parseFloat(price.value) || 0
  const amountValue = parseFloat(amount.value) || 0
  return priceValue * amountValue
})

// Get available asset amount for selected symbol
const getAvailableAsset = computed(() => {
  if (!symbol.value) return null
  const asset = userAssets.value.find((a: any) => a.symbol === symbol.value)
  return asset ? Number(asset.amount) - Number(asset.locked_amount) : 0
})

// Validate order based on side
const validateOrder = () => {
  validationError.value = ''

  if (!symbol.value || !side.value || !price.value || !amount.value) return

  const amountValue = parseFloat(amount.value)
  if (isNaN(amountValue) || amountValue <= 0) return

  if (side.value === 'buy') {
    // For buy orders, check if user has sufficient wallet balance
    if (totalCost.value > walletBalance.value) {
      validationError.value = `Insufficient wallet balance. Available: ${currency.value} ${walletBalance.value.toFixed(2)}, Required: ${currency.value} ${totalCost.value.toFixed(2)}`
      return false
    }
  } else if (side.value === 'sell') {
    // For sell orders, check if user has sufficient asset
    const availableAsset = getAvailableAsset.value
    if (availableAsset === null || availableAsset === 0) {
      validationError.value = `You don't have any ${symbol.value} to sell`
      return false
    }
    if (amountValue > availableAsset) {
      validationError.value = `Insufficient ${symbol.value} balance. Available: ${availableAsset.toFixed(8)}, Required: ${amountValue.toFixed(8)}`
      return false
    }
  }

  return true
}

// Form validation
const isFormValid = computed(() => {
  const hasBasicFields = symbol.value &&
    side.value &&
    price.value &&
    amount.value &&
    parseFloat(price.value) > 0 &&
    parseFloat(amount.value) > 0

  if (!hasBasicFields) return false

  // Run validation and check if there's no error
  validateOrder()
  return !validationError.value
})

// Handle dialog close
const handleClose = () => {
  emit('update:open', false)
  // Reset form
  symbol.value = ''
  side.value = ''
  price.value = ''
  amount.value = ''
  validationError.value = ''
}

// Handle order submission
const handleSubmit = async () => {
  if (!isFormValid.value) return

  console.log('Order form values before submit:', {
    symbol: symbol.value,
    side: side.value,
    price: price.value,
    amount: amount.value
  })

  isLoading.value = true

  try {
    // Call API to create order
    await transactionStore.createOrder({
      symbol: symbol.value,
      side: side.value,
      price: parseFloat(price.value),
      amount: parseFloat(amount.value)
    })

    // Emit order event for parent component to handle updates
    emit('order', {
      symbol: symbol.value,
      side: side.value,
      price: parseFloat(price.value),
      amount: parseFloat(amount.value)
    })

    handleClose()
  } catch (error) {
    console.error('Order placement failed:', error)
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <Dialog :open="props.open" @update:open="handleClose">
    <DialogContent class="sm:max-w-[500px]">
      <DialogHeader>
        <DialogTitle>Place Limit Order</DialogTitle>
        <DialogDescription>
          Create a new limit order for cryptocurrency trading
        </DialogDescription>
      </DialogHeader>

      <div class="grid gap-4 py-4">
        <!-- First Row: Symbol and Side -->
        <div class="grid grid-cols-2 gap-4">
          <!-- Symbol Dropdown -->
          <div class="grid gap-2">
            <Label for="symbol">Symbol</Label>
            <Select v-model:model-value="symbol">
              <SelectTrigger id="symbol">
                <SelectValue placeholder="Select cryptocurrency" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="BTC">BTC - Bitcoin</SelectItem>
                <SelectItem value="ETH">ETH - Ethereum</SelectItem>
              </SelectContent>
            </Select>
          </div>

          <!-- Side Dropdown -->
          <div class="grid gap-2">
            <Label for="side">Side</Label>
            <Select v-model:model-value="side">
              <SelectTrigger id="side">
                <SelectValue placeholder="Select order type" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="buy">Buy</SelectItem>
                <SelectItem value="sell">Sell</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>

        <!-- Second Row: Price and Amount -->
        <div class="grid grid-cols-2 gap-4">
          <!-- Price Input -->
          <div class="grid gap-2">
            <Label for="price">Price ({{ currency }})</Label>
            <Input
              v-model="price"
              id="price"
              type="number"
              placeholder="0.00"
              min="0"
              step="0.01"
            />
          </div>

          <!-- Amount Input -->
          <div class="grid gap-2">
            <Label for="amount">Amount</Label>
            <Input
              v-model="amount"
              id="amount"
              type="number"
              placeholder="0.00000000"
              min="0"
              step="0.00000001"
            />
          </div>
        </div>

        <!-- Validation Error -->
        <div v-if="validationError" class="p-3 bg-red-50 border border-red-200 rounded-md">
          <p class="text-sm text-red-600">{{ validationError }}</p>
        </div>

        <!-- Order Summary -->
        <Card v-if="price && amount && parseFloat(price) > 0 && parseFloat(amount) > 0" class="bg-gray-50">
          <CardContent class="pt-3 pb-3">
            <div class="space-y-2 text-sm">
              <div class="flex justify-between">
                <span class="text-muted-foreground">Order Type:</span>
                <span class="font-medium capitalize">{{ side || 'N/A' }} {{ symbol || 'N/A' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-muted-foreground">Amount:</span>
                <span class="font-medium">{{ parseFloat(amount).toFixed(8) }} {{ symbol || '' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-muted-foreground">Price per unit:</span>
                <span class="font-medium">{{ Utils.formatMoney(parseFloat(price), { currency: currency, showCurrency: true }) }}</span>
              </div>
              <div class="border-t pt-2">
                <div class="flex justify-between font-semibold">
                  <span>Total {{ side === 'buy' ? 'Cost' : 'Value' }}:</span>
                  <span class="text-lg">
                    {{ Utils.formatMoney(totalCost, { currency: currency, showCurrency: true }) }}
                  </span>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <DialogFooter>
        <Button variant="outline" @click="handleClose" :disabled="isLoading">
          Cancel
        </Button>
        <Button
          @click="handleSubmit"
          :disabled="!isFormValid || isLoading"
        >
          <span v-if="isLoading">Placing Order...</span>
          <span v-else>Place Order</span>
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
