<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import {
  Eye,
  Download,
  MoreVertical,
  Search
} from 'lucide-vue-next'
import { Card, CardContent, CardHeader } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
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
import { watchDebounced } from '@vueuse/core'

// Stores
const transactionStore = useTransactionStore()
const profileStore = useProfileStore()

// Get currency from user profile
const currency = computed(() => profileStore.profile?.wallet?.currency || 'AED')

// Search and pagination state
const searchQuery = ref('')
const currentPage = ref(1)
const itemsPerPage = ref(5)

// Get transactions from store
const transactions = computed(() => transactionStore.data)

// Use store's loading state
const loading = computed(() => transactionStore.loading)

// Fetch transactions with debounced search
watchDebounced(
  searchQuery,
  async (value) => {
    currentPage.value = 1
    await transactionStore.fetchTransactions({
      search_text: value,
      page: currentPage.value,
      per_page: itemsPerPage.value
    })
  },
  { debounce: 500 }
)

// Watch for page changes
watch([currentPage, itemsPerPage], async () => {
  await transactionStore.fetchTransactions({
    search_text: searchQuery.value,
    page: currentPage.value,
    per_page: itemsPerPage.value
  })
})

// Use transactions directly from store (already paginated from backend)
const paginatedTransactions = computed(() => transactions.value)

// Total pages from meta
const totalPages = computed(() => {
  return transactionStore.meta?.last_page || 1
})

// Load initial data
onMounted(async () => {
  await transactionStore.fetchTransactions({
    page: currentPage.value,
    per_page: itemsPerPage.value
  })
})

// View transaction details
const viewTransaction = (id: string) => {
  console.log('View transaction:', id)
}

// Download receipt
const downloadReceipt = (id: string) => {
  console.log('Download receipt for transaction:', id)
}
</script>

<template>
  <Card class="w-full">
    <CardHeader class="pb-4">
      <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold">Recent Transactions</h2>
      </div>
      <div class="relative mt-4 w-1/3">
        <Search class="absolute left-3 top-3 h-4 w-4 text-muted-foreground" />
        <Input
          v-model="searchQuery"
          placeholder="Search transactions..."
          class="pl-10"
        />
      </div>
    </CardHeader>
    <CardContent class="p-0">
      <div class="w-full overflow-auto">
        <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Date</TableHead>
            <TableHead>Sent by</TableHead>
            <TableHead>Amount</TableHead>
            <TableHead>Status</TableHead>
            <TableHead class="text-right"></TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-if="loading && transactions.length === 0">
            <TableCell colspan="5" class="text-center py-8 text-muted-foreground">
              Loading transactions...
            </TableCell>
          </TableRow>
          <TableRow v-else-if="!loading && transactions.length === 0">
            <TableCell colspan="5" class="text-center py-8 text-muted-foreground">
              No transactions found
            </TableCell>
          </TableRow>
          <TableRow v-else v-for="transaction in paginatedTransactions" :key="transaction.id">
            <TableCell>{{ Utils.formatDateTime(transaction.date) }}</TableCell>
            <TableCell>{{ transaction.sender_name }}</TableCell>
            <TableCell>
              <span :class="{
                'text-green-600 font-medium': transaction.transaction_type === 'credit',
                'text-red-600 font-medium': transaction.transaction_type === 'debit'
              }">
                {{ transaction.transaction_type === 'credit' ? '+' : '-' }}
                {{ Utils.formatMoney(transaction.amount, { currency: currency, showCurrency: true }) }}
              </span>
            </TableCell>
            <TableCell>
              <Badge
                :class="{
                  'bg-green-500 text-white hover:bg-green-600': transaction.status === 'successful',
                  'bg-orange-500 text-white hover:bg-orange-600': transaction.status === 'pending',
                  'bg-red-500 text-white hover:bg-red-600': transaction.status === 'failed'
                }"
                variant="outline"
              >
                {{ transaction.status }}
              </Badge>
            </TableCell>
            <TableCell class="text-right">
              <DropdownMenu>
                <DropdownMenuTrigger as-child>
                  <Button variant="ghost" size="icon">
                    <MoreVertical class="h-4 w-4" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                  <DropdownMenuItem @click="viewTransaction(transaction.id)">
                    <Eye class="mr-2 h-4 w-4" />
                    View
                  </DropdownMenuItem>
                  <DropdownMenuItem
                    v-if="transaction.status === 'successful'"
                    @click="downloadReceipt(transaction.id)"
                  >
                    <Download class="mr-2 h-4 w-4" />
                    Download Receipt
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
          Showing {{ transactionStore.meta?.from || 0 }} to {{ transactionStore.meta?.to || 0 }} of {{ transactionStore.meta?.total || 0 }} results
        </div>
        <Pagination
          class="pt-4"
          v-slot="{ page }"
          :items-per-page="itemsPerPage"
          :total="transactionStore.meta?.total || 0"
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
