import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

// Make Pusher available globally for Laravel Echo
window.Pusher = Pusher

// Initialize Laravel Echo
const echo = new Echo({
  broadcaster: 'pusher',
  key: import.meta.env.VITE_PUSHER_APP_KEY || 'a3a7e0423e0861bcfb35',
  cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'sa1',
  forceTLS: true,
  // Optional: Enable debug mode in development
  enabledTransports: ['ws', 'wss'],
  disableStats: true,
})

export default echo