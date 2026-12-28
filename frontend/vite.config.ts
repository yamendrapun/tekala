import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

const api = process.env.API_URL ?? 'http://localhost:8111'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    // The browser sees one address, the same as when the shop is online
    proxy: { '/api': api, '/storage': api },
  },
  test: {
    environment: 'jsdom',
    setupFiles: './src/test-setup.ts',
  },
})
