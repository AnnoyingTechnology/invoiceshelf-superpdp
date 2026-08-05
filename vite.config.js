import path from 'node:path'
import { fileURLToPath } from 'node:url'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'
import { viteExternalsPlugin } from 'vite-plugin-externals'

const moduleDirectory = path.dirname(fileURLToPath(import.meta.url))

export default defineConfig({
  build: {
    lib: {
      entry: path.resolve(moduleDirectory, 'Resources/scripts/module.js'),
      formats: ['es'],
      fileName: () => 'superpdp.js',
      cssFileName: 'superpdp',
    },
    outDir: path.resolve(moduleDirectory, 'Resources/dist'),
    emptyOutDir: true,
  },
  plugins: [
    vue(),
    viteExternalsPlugin({
      vue: 'Vue',
    }),
  ],
})
