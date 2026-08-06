import puppeteer from 'puppeteer-core'

const baseUrl = process.env.INVOICESHELF_URL || 'http://127.0.0.1:8765'
const email = process.env.INVOICESHELF_TEST_EMAIL
const password = process.env.INVOICESHELF_TEST_PASSWORD
const executablePath = process.env.CHROMIUM_PATH || '/usr/bin/chromium'
const screenshotPath = process.env.SUPERPDP_UI_SCREENSHOT
const host = new URL(baseUrl).hostname

if (!email || !password) {
  throw new Error('Set INVOICESHELF_TEST_EMAIL and INVOICESHELF_TEST_PASSWORD for the UI smoke test.')
}

const browser = await puppeteer.launch({
  executablePath,
  headless: true,
  args: [
    '--no-sandbox',
    '--disable-dev-shm-usage',
    ...(host === '127.0.0.1' || host === 'localhost'
      ? []
      : [`--host-resolver-rules=MAP ${host} 127.0.0.1`]),
  ],
})

try {
  const page = await browser.newPage()
  await page.setViewport({ width: 1440, height: 1000 })
  const pageErrors = []
  const dashboardResponses = []
  const manualResponses = []
  page.on('pageerror', (error) => pageErrors.push(error.message))
  page.on('response', (response) => {
    if (response.url().includes('/api/v1/superpdp/dashboard')) {
      dashboardResponses.push(response)
    }
    if (response.url().includes('/api/v1/superpdp/manual')) {
      manualResponses.push(response)
    }
  })

  await page.goto(`${baseUrl}/login`, { waitUntil: 'networkidle0' })
  await page.type('input[name="email"]', email)
  await page.type('input[name="password"]', password)
  await page.click('#loginForm button[type="submit"]')
  await page.waitForFunction(() => window.location.pathname === '/admin/dashboard')
  await page.waitForSelector('main', { timeout: 15000 })

  const routeRegistered = await page.evaluate(() =>
    window.router.getRoutes().some((route) => route.name === 'superpdp.settings'),
  )

  if (!routeRegistered) {
    throw new Error(`SUPER PDP native route was not registered. Page errors: ${pageErrors.join('; ') || 'none'}`)
  }

  await page.evaluate(() => window.router.push('/admin/settings/superpdp'))

  try {
    await page.waitForSelector('.spdp-page', { timeout: 10000 })
  } catch (selectorError) {
    const route = await page.evaluate(() => window.location.pathname)
    throw new Error(`SUPER PDP page did not render at ${route}. Page errors: ${pageErrors.join('; ') || 'none'}`, { cause: selectorError })
  }

  await page.waitForFunction(() => document.querySelector('.spdp-loading') === null)
  const apiResponse = dashboardResponses.at(-1)
  const manualResponse = manualResponses.at(-1)

  if (!apiResponse) {
    throw new Error(`SUPER PDP dashboard API was not requested. Page errors: ${pageErrors.join('; ') || 'none'}`)
  }

  if (!manualResponse) {
    throw new Error(`SUPER PDP manual workspace API was not requested. Page errors: ${pageErrors.join('; ') || 'none'}`)
  }

  const content = await page.$eval('.spdp-page', (element) => element.textContent)
  const requiredText = [
    'SUPER PDP',
    'Connection',
    'Processing controls',
    'Send an InvoiceShelf invoice',
    'Billing framework',
    'Receive supplier invoices',
    'Check for incoming',
    'Received invoice inbox',
    'Recent exchange activity',
  ]

  for (const text of requiredText) {
    if (!content.includes(text)) {
      throw new Error(`Native SUPER PDP page is missing expected text: ${text}`)
    }
  }

  if (apiResponse.status() !== 200) {
    throw new Error(`SUPER PDP dashboard API returned HTTP ${apiResponse.status()}.`)
  }

  if (manualResponse.status() !== 200) {
    throw new Error(`SUPER PDP manual workspace API returned HTTP ${manualResponse.status()}.`)
  }

  if (pageErrors.length > 0) {
    throw new Error(`Browser page errors: ${pageErrors.join('; ')}`)
  }

  if (screenshotPath) {
    await page.screenshot({ path: screenshotPath, fullPage: true })
  }

  process.stdout.write(`${JSON.stringify({
    route: new URL(page.url()).pathname,
    dashboard_status: apiResponse.status(),
    manual_status: manualResponse.status(),
    rendered: true,
    screenshot: screenshotPath || null,
  })}\n`)
} finally {
  await browser.close()
}
