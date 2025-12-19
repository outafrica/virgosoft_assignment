<script setup lang="ts">
import { ref } from 'vue'
import { Eye, EyeOff } from 'lucide-vue-next'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import type { Asset } from '@/types/profile'

const props = defineProps<{
  assets: Asset[]
}>()

// Reactive state
const showBalances = ref(false)

// Toggle balance visibility
const toggleBalances = () => {
  showBalances.value = !showBalances.value
}

// Get total available amount for an asset
const getAvailableAmount = (asset: Asset): number => {
  return Number(asset.amount) - Number(asset.locked_amount)
}

// Get card background color
const getCardBgColor = (symbol: string) => {
  return symbol === 'BTC' ? 'bg-orange-600' : 'bg-blue-600'
}
</script>

<template>
  <div class="w-full space-y-4">
    <div class="flex items-center justify-between">
      <h3 class="text-lg font-semibold">My Assets</h3>
      <Button
        @click="toggleBalances"
        variant="ghost"
        size="icon"
        class="hover:bg-gray-100"
      >
        <Eye v-if="!showBalances" class="h-5 w-5" />
        <EyeOff v-else class="h-5 w-5" />
      </Button>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <Card
        v-for="asset in assets"
        :key="asset.id"
        class="text-white"
        :class="getCardBgColor(asset.symbol)"
      >
        <CardContent class="p-3">
          <div class="space-y-1">
            <p class="text-sm font-bold">{{ asset.symbol }}</p>
            <p class="text-xs opacity-75">Crypto</p>
          </div>

          <div class="mt-3 space-y-2">
            <div class="space-y-1">
              <p class="text-xs opacity-75">Available</p>
              <p class="text-base font-bold" :class="{ 'blur-sm': !showBalances }">
                {{ getAvailableAmount(asset).toFixed(4) }}
              </p>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/20">
              <div class="space-y-0.5">
                <p class="text-[10px] opacity-60">Total</p>
                <p class="text-xs font-semibold" :class="{ 'blur-sm': !showBalances }">
                  {{ Number(asset.amount).toFixed(4) }}
                </p>
              </div>
              <div class="space-y-0.5">
                <p class="text-[10px] opacity-60">Locked</p>
                <p class="text-xs font-semibold" :class="{ 'blur-sm': !showBalances }">
                  {{ Number(asset.locked_amount).toFixed(4) }}
                </p>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>

    <div v-if="assets.length === 0" class="text-center py-8 text-gray-500">
      <p>No assets found</p>
    </div>
  </div>
</template>
