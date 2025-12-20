import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

// Make Pusher available globally for Laravel Echo
window.Pusher = Pusher

// Get auth token dynamically
const getAuthToken = () => {
  // Try to get token directly from localStorage
  const token = localStorage.getItem('token')
  if (token) {
    return token
  }
  return null
}

// Enable Pusher logging for debugging
Pusher.logToConsole = true

// Initialize Laravel Echo
const echo = new Echo({
  broadcaster: 'pusher',
  key: import.meta.env.VITE_PUSHER_APP_KEY || 'a3a7e0423e0861bcfb35',
  cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'sa1',
  forceTLS: true,
  // Auth endpoint for private channels
  authEndpoint: `${import.meta.env.VITE_API_URL}/broadcasting/auth`,
  auth: {
    headers: {
      get Authorization() {
        return `Bearer ${getAuthToken()}`
      },
    },
  },
  // Optional: Enable debug mode in development
  enabledTransports: ['ws', 'wss'],
  disableStats: true,
})

// Log Echo instance for debugging
console.log('Echo instance created:', echo)
console.log('Auth endpoint:', `${import.meta.env.VITE_API_URL}/broadcasting/auth`)
console.log('Pusher key:', import.meta.env.VITE_PUSHER_APP_KEY || 'a3a7e0423e0861bcfb35')
console.log('Current auth token:', getAuthToken() ? 'Token exists' : 'No token found')

export default echo
