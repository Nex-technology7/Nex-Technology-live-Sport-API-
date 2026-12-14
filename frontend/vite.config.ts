import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// Local dev proxies /api to the PHP backend. In production the Vercel
// serverless proxy in api/[...path].js forwards to the Render backend
// using the server-side API_BACKEND_URL env var (never exposed to clients).
export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      '/api': { target: 'http://localhost:8080', changeOrigin: true },
    },
  },
  preview: {
    proxy: {
      '/api': { target: 'http://localhost:8080', changeOrigin: true },
    },
  },
})
