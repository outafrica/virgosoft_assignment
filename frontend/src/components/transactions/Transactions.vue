<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import {
  Eye,
  X,
  MoreVertical
} from 'lucide-vue-next'
import { Card, CardContent, CardHeader } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select'
import { Badge } from '@/components/ui/badge'
import {
  Pagination,
  PaginationContent,
  PaginationEllipsis,
  PaginationItem,
  PaginationNext,
  PaginationPrevious
} from '@/components/ui/pagination'
import { Utils } from '@/utils/utils'
import { useTransactionStore } from '@/stores/useTransactionStore'
import { useProfileStore } from '@/stores/useProfileStore'

// Stores
const transactionStore = useTransactionStore()
const profileStore = useProfileStore()

// Get currency from user profile
const currency = computed(() => profileStore.profile?.wallet?.currency || 'USD')

// Pagination state
const currentPage = ref(1)
const itemsPerPage = ref(10)

// Filter state
const filterSymbol = ref<string>('')
const filterSide = ref<string>('')
const filterStatus = ref<string>('')

// Get orders from store
const orders = computed(() => transactionStore.orders)

// Use store's loading state
const loading = computed(() => transactionStore.loading)

// Fetch orders with current filters
const fetchOrdersWithFilters = async () => {
  const filters: any = {
    page: currentPage.value,
    per_page: itemsPerPage.value
  }

  if (filterSymbol.value) filters.symbol = filterSymbol.value
  if (filterSide.value) filters.side = filterSide.value
  if (filterStatus.value) filters.status = filterStatus.value

  await transactionStore.fetchOrders(filters)
}

// Load initial data
onMounted(async () => {
  console.log('Transactions component mounted, fetching orders...')
  await fetchOrdersWithFilters()
  console.log('Orders fetched:', transactionStore.orders)
})

// Watch for filter and page changes
watch([currentPage, itemsPerPage, filterSymbol, filterSide, filterStatus], async () => {
  // Reset to page 1 when filters change (but not when only page changes)
  const isFilterChange = filterSymbol.value || filterSide.value || filterStatus.value
  if (isFilterChange) {
    currentPage.value = 1
  }
  await fetchOrdersWithFilters()
}, { immediate: false })

// Use orders directly from store (already paginated from backend)
const paginatedOrders = computed(() => orders.value)

// Total pages from meta
const totalPages = computed(() => {
  return transactionStore.ordersMeta?.last_page || 1
})

// Clear all filters
const clearFilters = () => {
  filterSymbol.value = ''
  filterSide.value = ''
  filterStatus.value = ''
}

// View order details
const viewOrder = (id: string) => {
  console.log('View order:', id)
}

// Cancel order
const cancelOrder = async (id: string) => {
  try {
    await transactionStore.cancelOrder(id)
  } catch (error) {
    console.error('Failed to cancel order:', error)
  }
}
</script>

<template>
  <Card class="w-full">
    <CardHeader class="pb-4">
      <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold">Recent Orders</h2>
      </div>

      <!-- Filters -->
      <div class="flex items-center gap-4 mt-4">
        <div class="flex-1 grid grid-cols-3 gap-4">
          <!-- Symbol Filter -->
          <div class="grid gap-2">
            <Select v-model:model-value="filterSymbol">
              <SelectTrigger>
                <SelectValue placeholder="All Symbols" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="BTC">BTC</SelectItem>
                <SelectItem value="ETH">ETH</SelectItem>
              </SelectContent>
            </Select>
          </div>

          <!-- Side Filter -->
          <div class="grid gap-2">
            <Select v-model:model-value="filterSide">
              <SelectTrigger>
                <SelectValue placeholder="All Sides" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="buy">Buy</SelectItem>
                <SelectItem value="sell">Sell</SelectItem>
              </SelectContent>
            </Select>
          </div>

          <!-- Status Filter -->
          <div class="grid gap-2">
            <Select v-model:model-value="filterStatus">
              <SelectTrigger>
                <SelectValue placeholder="All Statuses" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="open">Open</SelectItem>
                <SelectItem value="filled">Filled</SelectItem>
                <SelectItem value="cancelled">Cancelled</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>

        <!-- Clear Filters Button -->
        <Button
          v-if="filterSymbol || filterSide || filterStatus"
          @click="clearFilters"
          variant="outline"
          size="sm"
        >
          Clear Filters
        </Button>
      </div>
    </CardHeader>
    <CardContent class="p-0">
      <div class="w-full overflow-auto">
        <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Date</TableHead>
            <TableHead>Symbol</TableHead>
            <TableHead>Side</TableHead>
            <TableHead>Amount</TableHead>
            <TableHead>Price</TableHead>
            <TableHead>Total</TableHead>
            <TableHead>Status</TableHead>
            <TableHead class="text-right"></TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-if="loading && orders.length === 0">
            <TableCell colspan="8" class="text-center py-8 text-muted-foreground">
              Loading orders...
            </TableCell>
          </TableRow>
          <TableRow v-else-if="!loading && orders.length === 0">
            <TableCell colspan="8" class="text-center py-8 text-muted-foreground">
              No orders found
            </TableCell>
          </TableRow>
          <TableRow v-else v-for="order in paginatedOrders" :key="order.id">
            <TableCell class="text-xs">{{ Utils.formatDateTime(order.created_at) }}</TableCell>
            <TableCell>
              <div class="flex items-center gap-2">
                <span class="font-medium">{{ order.asset.symbol }}</span>
              </div>
            </TableCell>
            <TableCell>
              <Badge
                :class="{
                  'bg-green-500 text-white hover:bg-green-600': order.side === 'buy',
                  'bg-red-500 text-white hover:bg-red-600': order.side === 'sell'
                }"
                variant="outline"
              >
                {{ order.side.toUpperCase() }}
              </Badge>
            </TableCell>
            <TableCell class="font-medium">
              {{ Number(order.amount).toFixed(8) }}
            </TableCell>
            <TableCell>
              {{ Utils.formatMoney(order.price, { currency: currency, showCurrency: true }) }}
            </TableCell>
            <TableCell class="font-medium">
              {{ Utils.formatMoney(order.price * order.amount, { currency: currency, showCurrency: true }) }}
            </TableCell>
            <TableCell>
              <Badge
                :class="{
                  'bg-blue-500 text-white hover:bg-blue-600': order.status === 'open',
                  'bg-green-500 text-white hover:bg-green-600': order.status === 'filled',
                  'bg-gray-500 text-white hover:bg-gray-600': order.status === 'cancelled'
                }"
                variant="outline"
              >
                {{ order.status.toUpperCase() }}
              </Badge>
            </TableCell>
            <TableCell class="text-right">
              <DropdownMenu v-if="order.status === 'open'">
                <DropdownMenuTrigger as-child>
                  <Button variant="ghost" size="icon">
                    <MoreVertical class="h-4 w-4" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                  <DropdownMenuItem
                    @click="cancelOrder(order.id)"
                    class="text-red-600"
                  >
                    <X class="mr-2 h-4 w-4" />
                    Cancel Order
                  </DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            </TableCell>
          </TableRow>
        </TableBody>
        </Table>
      </div>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="flex items-center justify-between px-6 py-4 border-t">
        <div class="text-sm text-muted-foreground">
          Showing {{ transactionStore.ordersMeta?.from || 0 }} to {{ transactionStore.ordersMeta?.to || 0 }} of {{ transactionStore.ordersMeta?.total || 0 }} results
        </div>
        <Pagination
          class="pt-4"
          v-slot="{ page }"
          :items-per-page="itemsPerPage"
          :total="transactionStore.ordersMeta?.total || 0"
          :default-page="currentPage"
          @update:page="currentPage = $event"
        >
          <PaginationContent v-slot="{ items }">
            <PaginationPrevious />

            <template v-for="(item, index) in items" :key="index">
              <PaginationItem
                v-if="item.type === 'page'"
                :value="item.value"
                :is-active="item.value === page"
              >
                {{ item.value }}
              </PaginationItem>
              <PaginationEllipsis v-else-if="item.type === 'ellipsis'" :key="`ellipsis-${index}`" />
            </template>

            <PaginationNext />
          </PaginationContent>
        </Pagination>
      </div>
    </CardContent>
  </Card>
</template>
