<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import echo from './utils/echo'

// Get API URL from environment variables
const apiUrl = import.meta.env.VITE_API_URL || 'http://localhost:8000/api'

// Reactive state
const messages = ref<any[]>([])
const isConnected = ref(false)
const testStatus = ref('')

// Channel references
let channel1: any = null
let channel2: any = null

onMounted(() => {
  // Subscribe to channels
  channel1 = echo.channel('private-user.1')
  channel2 = echo.channel('private-user.2')

  // Check connection status
  echo.connector.pusher.connection.bind('connected', () => {
    isConnected.value = true
    console.log('Connected to Pusher via Laravel Echo!')
  })

  echo.connector.pusher.connection.bind('disconnected', () => {
    isConnected.value = false
    console.log('Disconnected from Pusher')
  })

  // Listen for transfer.completed event on channel 1
  // Try both with and without the dot prefix
  channel1.listen('transfer.completed', (data: any) => {
    console.log('User 1 received (without dot):', data)
    messages.value.push({
      channel: 'user.1',
      event: 'transfer.completed',
      data: data,
      timestamp: new Date().toLocaleTimeString()
    })
  })

  channel1.listen('.transfer.completed', (data: any) => {
    console.log('User 1 received (with dot):', data)
    messages.value.push({
      channel: 'user.1',
      event: '.transfer.completed',
      data: data,
      timestamp: new Date().toLocaleTimeString()
    })
  })

  // Listen for transfer.completed event on channel 2
  channel2.listen('transfer.completed', (data: any) => {
    console.log('User 2 received (without dot):', data)
    messages.value.push({
      channel: 'user.2',
      event: 'transfer.completed',
      data: data,
      timestamp: new Date().toLocaleTimeString()
    })
  })

  channel2.listen('.transfer.completed', (data: any) => {
    console.log('User 2 received (with dot):', data)
    messages.value.push({
      channel: 'user.2',
      event: '.transfer.completed',
      data: data,
      timestamp: new Date().toLocaleTimeString()
    })
  })
})

onUnmounted(() => {
  // Cleanup: leave channels
  if (channel1) echo.leaveChannel('private-user.1')
  if (channel2) echo.leaveChannel('private-user.2')
})

// Function to trigger test broadcast from backend
const triggerTestBroadcast = async () => {
  testStatus.value = 'Sending test broadcast...'
  try {
    const response = await fetch(`${apiUrl}/test-broadcast`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      }
    })

    console.log(response)

    const data = await response.json()

    if (data.success) {
      testStatus.value = 'Test broadcast sent successfully!'
      console.log('Broadcast response:', data)
    } else {
      testStatus.value = `Failed: ${data.message}`
    }
  } catch (error) {
    testStatus.value = `Error: ${error}`
    console.error('Error triggering broadcast:', error)
  }
}

// Function to test direct Pusher
const triggerDirectPusher = async () => {
  testStatus.value = 'Sending direct Pusher test...'
  try {
    const response = await fetch(`${apiUrl}/test-pusher-direct`)
    const data = await response.json()

    if (data.success) {
      testStatus.value = 'Direct Pusher test sent successfully!'
      console.log('Direct Pusher response:', data)
    } else {
      testStatus.value = `Failed: ${data.error}`
    }
  } catch (error) {
    testStatus.value = `Error: ${error}`
    console.error('Error triggering direct Pusher:', error)
  }
}

// Clear messages
const clearMessages = () => {
  messages.value = []
}
</script>

<template>
  <div class="container">
    <h1>Pusher Broadcasting Test (Laravel Echo)</h1>

    <div class="status">
      <p>
        Connection Status:
        <span :class="isConnected ? 'connected' : 'disconnected'">
          {{ isConnected ? 'Connected' : 'Disconnected' }}
        </span>
      </p>
      <p>Listening on channels: <code>user.1</code> and <code>user.2</code></p>
    </div>

    <div class="controls">
      <button @click="triggerTestBroadcast" class="btn-primary">
        Send Test Broadcast
      </button>
      <button @click="triggerDirectPusher" class="btn-primary">
        Direct Pusher Test
      </button>
      <button @click="clearMessages" class="btn-secondary">
        Clear Messages
      </button>
    </div>

    <div v-if="testStatus" class="test-status">
      {{ testStatus }}
    </div>

    <div class="messages">
      <h2>Received Messages</h2>
      <div v-if="messages.length === 0" class="no-messages">
        No messages received yet. Click "Send Test Broadcast" to test.
      </div>
      <ul v-else>
        <li v-for="(message, index) in messages" :key="index" class="message-item">
          <div class="message-header">
            <span class="channel">{{ message.channel }}</span>
            <span class="timestamp">{{ message.timestamp }}</span>
          </div>
          <div class="message-body">
            <pre>{{ JSON.stringify(message.data, null, 2) }}</pre>
          </div>
        </li>
      </ul>
    </div>
  </div>
</template>

<style scoped>
.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 2rem;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

h1 {
  color: #333;
  margin-bottom: 1.5rem;
}

h2 {
  color: #555;
  margin-top: 2rem;
  margin-bottom: 1rem;
}

.status {
  background: #f5f5f5;
  padding: 1rem;
  border-radius: 8px;
  margin-bottom: 1.5rem;
}

.connected {
  color: #22c55e;
  font-weight: bold;
}

.disconnected {
  color: #ef4444;
  font-weight: bold;
}

.controls {
  display: flex;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

button {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 6px;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-primary {
  background: #3b82f6;
  color: white;
}

.btn-primary:hover {
  background: #2563eb;
}

.btn-secondary {
  background: #6b7280;
  color: white;
}

.btn-secondary:hover {
  background: #4b5563;
}

.test-status {
  padding: 0.75rem;
  background: #fef3c7;
  border: 1px solid #fbbf24;
  border-radius: 6px;
  margin-bottom: 1.5rem;
  color: #92400e;
}

.messages {
  background: #fafafa;
  padding: 1.5rem;
  border-radius: 8px;
  min-height: 300px;
}

.no-messages {
  color: #9ca3af;
  text-align: center;
  padding: 2rem;
}

.message-item {
  list-style: none;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  margin-bottom: 1rem;
  padding: 1rem;
}

.message-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 0.5rem;
}

.channel {
  background: #dbeafe;
  color: #1e40af;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  font-size: 0.875rem;
  font-weight: 500;
}

.timestamp {
  color: #6b7280;
  font-size: 0.875rem;
}

.message-body pre {
  background: #f3f4f6;
  padding: 1rem;
  border-radius: 4px;
  overflow-x: auto;
  margin: 0;
  font-size: 0.875rem;
}

code {
  background: #e5e7eb;
  padding: 0.125rem 0.25rem;
  border-radius: 3px;
}

ul {
  padding: 0;
  margin: 0;
}
</style>
