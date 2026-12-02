import { defineConfig, type Plugin } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import fs from 'node:fs'
import path from 'node:path'

function spaRoutes(): Plugin {
  const routes = ['work', 'about', 'contact']

  return {
    name: 'spa-routes',
    apply: 'build',
    closeBundle() {
      const dist = path.resolve(__dirname, 'dist')
      const indexPath = path.join(dist, 'index.html')

      if (!fs.existsSync(indexPath)) return

      const index = fs.readFileSync(indexPath)
      fs.writeFileSync(path.join(dist, '404.html'), index)

      for (const route of routes) {
        const dir = path.join(dist, route)
        fs.mkdirSync(dir, { recursive: true })
        fs.writeFileSync(path.join(dir, 'index.html'), index)
      }
    },
  }
}

export default defineConfig({
  plugins: [react(), tailwindcss(), spaRoutes()],
})
