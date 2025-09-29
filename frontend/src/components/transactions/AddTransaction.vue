<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useDebounceFn } from '@vueuse/core'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Card, CardContent } from '@/components/ui/card'
import { Utils } from '@/utils/utils'
import { WalletUtils } from '@/utils/wallet'
import { useTransactionStore } from '@/stores/useTransactionStore'
import { useProfileStore } from '@/stores/useProfileStore'
import type { WalletAccount } from '@/types/transaction'

// Props
const props = defineProps<{
  open: boolean
}>()

// Emits
const emit = defineEmits<{
  'update:open': [value: boolean]
  'transfer': [data: { recipientId: string, amount: number }]
}>()

// Stores
const transactionStore = useTransactionStore()
const profileStore = useProfileStore()

// Get currency from user profile
const currency = computed(() => profileStore.profile?.wallet?.currency || 'AED')

// Form state
const recipientAccountNumber = ref('')
const selectedRecipient = ref<WalletAccount | null>(null)
const amount = ref('')
const isLoading = ref(false)
const isValidating = ref(false)
const accountError = ref('')
const amountError = ref('')

// Get wallet balance
const walletBalance = computed(() => WalletUtils.getBalance())

// Fee calculation using WalletUtils
const commission = computed(() => {
  const amt = parseFloat(amount.value) || 0
  return WalletUtils.calculateCommission(amt)
})

const totalAmount = computed(() => {
  const amt = parseFloat(amount.value) || 0
  return WalletUtils.calculateTotalDeduction(amt)
})

// Get balance validation details
const balanceValidation = computed(() => {
  const amt = parseFloat(amount.value) || 0
  if (amt <= 0) return { isValid: true }
  return WalletUtils.validateSufficientBalance(amt)
})

// Form validation
const isFormValid = computed(() => {
  return selectedRecipient.value &&
    amount.value &&
    parseFloat(amount.value) > 0 &&
    !accountError.value &&
    !amountError.value
})

// Validate amount when it changes
const validateAmount = () => {
  amountError.value = ''

  if (!amount.value) return

  const amt = parseFloat(amount.value)
  if (isNaN(amt) || amt <= 0) return

  const validation = WalletUtils.validateTransfer(amt)
  if (!validation.isValid) {
    amountError.value = validation.error || 'Invalid amount'
  }
}

// Validate and fetch recipient when account number is entered
const validateAccountNumber = async () => {
  const accountNum = recipientAccountNumber.value.replace(/\s/g, '')

  // Clear previous state
  selectedRecipient.value = null
  accountError.value = ''

  if (!accountNum) return

  // Check length first
  if (accountNum.length !== 8) {
    if (accountNum.length > 0 && accountNum.length < 8) {
      accountError.value = 'Account number must be exactly 8 digits'
    }
    return
  }

  // Check if it's all digits
  if (!/^\d{8}$/.test(accountNum)) {
    accountError.value = 'Account number must contain only digits'
    return
  }

  // Call store function to verify account
  isValidating.value = true
  try {
    const recipient = await transactionStore.verifyWalletAccount(accountNum)
    if (recipient) {
      selectedRecipient.value = recipient
      accountError.value = ''
    } else {
      accountError.value = 'Account not found. Please check the account number.'
    }
  } catch (error) {
    accountError.value = 'Error verifying account. Please try again.'
  } finally {
    isValidating.value = false
  }
}

// Debounced validation - only triggers after user stops typing for 800ms and has 8 digits
const debouncedValidateAccount = useDebounceFn(() => {
  const accountNum = recipientAccountNumber.value.replace(/\s/g, '')
  if (accountNum.length === 8) {
    validateAccountNumber()
  }
}, 800)

// Handle dialog close
const handleClose = () => {
  emit('update:open', false)
  // Reset form
  recipientAccountNumber.value = ''
  selectedRecipient.value = null
  amount.value = ''
  accountError.value = ''
  amountError.value = ''
}

// Handle transfer submission
const handleSubmit = async () => {
  if (!isFormValid.value) return

  isLoading.value = true

  try {
    await transactionStore.makePayment({
      wallet_account_number: recipientAccountNumber.value,
      amount: parseFloat(amount.value)
    })
    
    // Emit success event for parent component to handle
    emit('transfer', {
      recipientId: recipientAccountNumber.value,
      amount: parseFloat(amount.value)
    })
    
    handleClose()
  } catch (error) {
    console.error('Payment failed:', error)
  } finally {
    isLoading.value = false
  }
}

// Watch for account number changes with debouncing
watch(recipientAccountNumber, () => {
  debouncedValidateAccount()
})

// Watch for amount changes
watch(amount, () => {
  validateAmount()
})
</script>

<template>
  <Dialog :open="props.open" @update:open="handleClose">
    <DialogContent class="sm:max-w-[500px]">
      <DialogHeader>
        <DialogTitle>Send Money</DialogTitle>
        <DialogDescription>
          Transfer funds to another account holder
        </DialogDescription>
      </DialogHeader>

      <div class="grid gap-4 py-4">
        <!-- Recipient Account Number Input -->
        <div class="grid gap-2">
          <Label for="recipient">Recipient Account Number</Label>
          <Input
            v-model="recipientAccountNumber"
            id="recipient"
            type="text"
            placeholder="Enter 8-digit account number"
            maxlength="8"
            :class="{ 'border-red-500': accountError }"
          />
          <p v-if="accountError" class="text-sm text-red-500">{{ accountError }}</p>
          <p v-if="isValidating" class="text-sm text-muted-foreground">Validating account...</p>
        </div>

        <!-- Recipient Confirmation -->
        <Card v-if="selectedRecipient" class="bg-green-50 border-green-200">
          <CardContent class="pt-2 pb-2">
            <div class="text-sm">
              <p class="text-green-900 font-medium">✓ Account Verified</p>
              <p class="text-green-800">{{ selectedRecipient.name }}</p>
              <p class="text-green-600 text-xs">Account: {{ selectedRecipient.account_number }}</p>
            </div>
          </CardContent>
        </Card>

        <!-- Amount Input -->
        <div class="grid gap-2">
          <Label for="amount">Amount</Label>
          <Input
            v-model="amount"
            id="amount"
            type="number"
            placeholder="0.00"
            min="0"
            step="0.01"
            :disabled="!selectedRecipient"
            :class="{ 'border-red-500': amountError }"
          />
          <p v-if="amountError" class="text-sm text-red-500">{{ amountError }}</p>
        </div>

        <!-- Fee Breakdown -->
        <Card v-if="amount && parseFloat(amount) > 0" class="bg-gray-50">
          <CardContent class="pt-2 pb-2">
            <div class="space-y-2 text-sm">
              <div class="flex justify-between text-blue-600">
                <span>Wallet balance:</span>
                <span class="font-medium">
                  {{ Utils.formatMoney(walletBalance.available, { currency: walletBalance.currency, showCurrency: true }) }}
                </span>
              </div>
              <div class="border-t pt-2">
                <div class="flex justify-between">
                  <span>Amount to send:</span>
                  <span class="font-medium">
                    {{ Utils.formatMoney(parseFloat(amount), { currency: currency, showCurrency: true }) }}
                  </span>
                </div>
                <div class="flex justify-between text-muted-foreground">
                  <span>Service fee (1.5%):</span>
                  <span>
                    {{ Utils.formatMoney(commission, { currency: currency, showCurrency: true }) }}
                  </span>
                </div>
              </div>
              <div class="border-t pt-2">
                <div class="flex justify-between font-medium" :class="{ 'text-red-600': !balanceValidation.isValid }">
                  <span>Total to pay:</span>
                  <span class="text-lg">
                    {{ Utils.formatMoney(totalAmount, { currency: currency, showCurrency: true }) }}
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
          <span v-if="isLoading">Processing...</span>
          <span v-else>Send Money</span>
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
