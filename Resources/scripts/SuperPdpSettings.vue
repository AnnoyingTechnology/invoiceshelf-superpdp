<template>
  <div class="spdp-page">
    <section class="spdp-heading">
      <div>
        <p class="spdp-kicker">French electronic invoicing</p>
        <h2>SUPER PDP</h2>
        <p>
          Connection, automation and invoice exchange state for
          <strong>{{ dashboard?.company?.name || 'the selected company' }}</strong>.
        </p>
      </div>
      <div class="spdp-actions">
        <button class="spdp-button spdp-button-secondary" :disabled="loading" @click="load(false)">
          Refresh
        </button>
        <button class="spdp-button" :disabled="loading" @click="load(true)">
          {{ checkingRemote ? 'Checking…' : 'Check connection' }}
        </button>
      </div>
    </section>

    <div v-if="error" class="spdp-alert spdp-alert-error" role="alert">
      <strong>Dashboard unavailable.</strong> {{ error }}
    </div>

    <div v-if="!loading && dashboard && !health.local?.migrated" class="spdp-alert spdp-alert-warning">
      The SUPER PDP database migration is pending. Run the module migration before enabling it.
    </div>

    <div v-if="!loading && dashboard && !configuration.invoiceshelf_company_configured" class="spdp-alert spdp-alert-warning">
      The InvoiceShelf company scope is not configured. Set <code>SUPERPDP_INVOICESHELF_COMPANY_ID</code> before enabling polling or automation.
    </div>

    <div v-else-if="!loading && dashboard && !configuration.selected_company_matches_configuration" class="spdp-alert spdp-alert-warning">
      This is not the InvoiceShelf company configured for SUPER PDP. Switch company to view its synchronization state.
    </div>

    <div v-if="!loading && dashboard && !configuration.enabled" class="spdp-alert spdp-alert-info">
      <strong>Invoice processing is paused.</strong> Connection checks remain available, but invoice discovery,
      preparation, import and submission will not run until processing is explicitly enabled on the server.
    </div>

    <div v-if="dashboard" class="spdp-stack">
      <section class="spdp-grid spdp-grid-overview">
        <article class="spdp-card">
          <div class="spdp-card-heading">
            <h3>Connection</h3>
            <span :class="['spdp-badge', connectionBadge.className]">{{ connectionBadge.label }}</span>
          </div>
          <dl class="spdp-definition-list">
            <div><dt>Credentials</dt><dd>{{ yesNo(configuration.credentials_configured) }}</dd></div>
            <div><dt>Endpoint</dt><dd class="spdp-truncate" :title="configuration.base_url">{{ configuration.base_url }}</dd></div>
            <div v-if="health.remote"><dt>Environment</dt><dd>{{ health.remote.company?.env || 'Unknown' }}</dd></div>
            <div v-if="health.remote"><dt>Remote company</dt><dd>{{ health.remote.company?.formal_name || 'Unavailable' }}</dd></div>
            <div v-if="health.remote"><dt>Verification</dt><dd>{{ health.remote.company_verification_status || 'Unknown' }}</dd></div>
          </dl>
          <p v-if="health.remote?.error" class="spdp-error-text">{{ health.remote.error }}</p>
          <p class="spdp-footnote">Credentials are read from the server environment and are never returned here.</p>
        </article>

        <article class="spdp-card">
          <div class="spdp-card-heading">
            <h3>Processing controls</h3>
            <span :class="['spdp-badge', configuration.enabled ? 'spdp-badge-ok' : 'spdp-badge-muted']">
              {{ configuration.enabled ? 'Processing enabled' : 'Processing paused' }}
            </span>
          </div>
          <ul class="spdp-gates">
            <li><span>Scheduled processing</span><strong>{{ enabledDisabled(configuration.automation_enabled) }}</strong></li>
            <li><span>Automatic submission</span><strong>{{ enabledDisabled(configuration.auto_submit) }}</strong></li>
            <li><span>Automatic Expense import</span><strong>{{ enabledDisabled(configuration.incoming_auto_import) }}</strong></li>
            <li><span>Production processing permission</span><strong>{{ enabledDisabled(configuration.production_automation_allowed) }}</strong></li>
            <li><span>Selected company scope</span><strong>{{ companyScopeLabel }}</strong></li>
            <li><span>Queue</span><strong>{{ configuration.queue || 'default' }}</strong></li>
            <li><span>Outgoing format</span><strong>{{ configuration.outgoing_format || '—' }}</strong></li>
          </ul>
        </article>
      </section>

      <section class="spdp-metrics" aria-label="SUPER PDP totals">
        <article><span>Outgoing</span><strong>{{ countFor('out') }}</strong></article>
        <article><span>Incoming</span><strong>{{ countFor('in') }}</strong></article>
        <article><span>Failures</span><strong :class="{ 'spdp-danger': Number(health.local?.failures || 0) > 0 }">{{ health.local?.failures || 0 }}</strong></article>
        <article><span>Queued</span><strong>{{ health.local?.queue_depth ?? '—' }}</strong></article>
        <article><span>Failed jobs</span><strong :class="{ 'spdp-danger': Number(health.local?.failed_queue_jobs || 0) > 0 }">{{ health.local?.failed_queue_jobs ?? '—' }}</strong></article>
      </section>

      <section class="spdp-card spdp-activity-card">
        <div class="spdp-card-heading spdp-activity-heading">
          <div>
            <h3>Recent exchange activity</h3>
            <p>{{ activity.total }} matching synchronization record{{ activity.total === 1 ? '' : 's' }}</p>
          </div>
          <div class="spdp-filters">
            <label>
              <span>Direction</span>
              <select v-model="filters.direction" @change="load(false)">
                <option value="">All</option>
                <option value="out">Outgoing</option>
                <option value="in">Incoming</option>
              </select>
            </label>
            <label>
              <span>Status</span>
              <select v-model="filters.status" @change="load(false)">
                <option value="">All</option>
                <option value="failed">Failures</option>
                <option v-for="status in knownStatuses" :key="status" :value="status">{{ humanize(status) }}</option>
              </select>
            </label>
          </div>
        </div>

        <div class="spdp-table-wrap">
          <table class="spdp-table">
            <thead>
              <tr>
                <th>Direction</th>
                <th>InvoiceShelf</th>
                <th>Local state</th>
                <th>SUPER PDP state</th>
                <th>Last update</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in activity.rows" :key="row.id">
                <td><span :class="['spdp-direction', `spdp-direction-${row.direction}`]">{{ row.direction === 'in' ? 'Incoming' : 'Outgoing' }}</span></td>
                <td>
                  <router-link v-if="row.invoice_id" :to="`/admin/invoices/${row.invoice_id}/view`">Invoice #{{ row.invoice_id }}</router-link>
                  <router-link v-else-if="row.expense_id" :to="`/admin/expenses/${row.expense_id}/edit`">Expense #{{ row.expense_id }}</router-link>
                  <span v-else>Sync #{{ row.id }}</span>
                  <small v-if="row.superpdp_invoice_id">Remote #{{ row.superpdp_invoice_id }}</small>
                </td>
                <td>
                  <span :class="['spdp-status', statusClass(row)]">{{ humanize(row.status) }}</span>
                  <small v-if="row.last_error" class="spdp-row-error" :title="row.last_error">{{ row.last_error }}</small>
                </td>
                <td>{{ row.remote_status || '—' }}</td>
                <td>{{ formatDate(row.last_synced_at || row.updated_at) }}</td>
              </tr>
              <tr v-if="activity.rows.length === 0">
                <td colspan="5" class="spdp-empty">{{ emptyActivityMessage }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <p class="spdp-generated">Updated {{ formatDate(dashboard.generated_at) }}. Configuration changes remain server-managed.</p>
    </div>

    <div v-else-if="loading" class="spdp-loading" aria-live="polite">Loading SUPER PDP status…</div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'

const dashboard = ref(null)
const loading = ref(true)
const checkingRemote = ref(false)
const error = ref('')
const filters = reactive({ direction: '', status: '' })

const health = computed(() => dashboard.value?.health || { configuration: {}, local: {} })
const configuration = computed(() => health.value.configuration || {})
const activity = computed(() => dashboard.value?.activity || { total: 0, rows: [] })
const knownStatuses = computed(() => Object.keys(health.value.local?.by_status || {}).sort())
const emptyActivityMessage = computed(() => {
  if (!configuration.value.enabled) {
    return 'No exchange activity. Processing is paused, so invoice discovery and preparation have not run.'
  }

  if (filters.direction || filters.status) return 'No synchronization records match these filters.'

  return 'No exchange activity has been recorded yet.'
})
const connectionBadge = computed(() => {
  if (!configuration.value.credentials_configured) return { label: 'Not configured', className: 'spdp-badge-warning' }
  if (!health.value.remote) return { label: 'Not checked', className: 'spdp-badge-muted' }
  if (!health.value.remote.reachable) return { label: 'Unreachable', className: 'spdp-badge-danger' }
  return { label: health.value.remote.company?.env === 'production' ? 'Production connected' : 'Sandbox connected', className: 'spdp-badge-ok' }
})
const companyScopeLabel = computed(() => {
  if (!configuration.value.invoiceshelf_company_configured) return 'Missing'
  return configuration.value.selected_company_matches_configuration ? 'Matched' : 'Different company'
})

async function load(includeRemote) {
  loading.value = true
  checkingRemote.value = includeRemote
  error.value = ''

  try {
    const response = await window.axios.get('/api/v1/superpdp/dashboard', {
      params: {
        remote: includeRemote ? 1 : 0,
        direction: filters.direction || undefined,
        status: filters.status || undefined,
      },
    })
    dashboard.value = response.data
  } catch (requestError) {
    error.value = requestError.response?.data?.message || requestError.message || 'Unexpected request failure.'
  } finally {
    loading.value = false
    checkingRemote.value = false
  }
}

function countFor(direction) {
  return health.value.local?.by_direction?.[direction] || 0
}

function enabledDisabled(value) {
  return value ? 'Enabled' : 'Disabled'
}

function yesNo(value) {
  return value ? 'Configured' : 'Missing'
}

function humanize(value) {
  if (!value) return '—'
  return String(value).replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
}

function statusClass(row) {
  if (row.last_error || String(row.status).includes('failed') || row.status === 'import_blocked') return 'spdp-status-danger'
  if (['submitted', 'imported', 'incoming_staged'].includes(row.status)) return 'spdp-status-ok'
  return 'spdp-status-neutral'
}

function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
}

onMounted(() => load(false))
</script>

<style>
.spdp-page { color: #111827; padding: 0 0 2rem 1.5rem; }
.spdp-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 1.5rem; margin-bottom: 1.5rem; }
.spdp-heading h2 { font-size: 1.5rem; line-height: 2rem; font-weight: 700; margin: .1rem 0 .25rem; }
.spdp-heading p { color: #6b7280; margin: 0; }
.spdp-kicker { color: #6366f1 !important; font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
.spdp-actions { display: flex; flex-wrap: wrap; gap: .625rem; }
.spdp-button { border: 1px solid transparent; border-radius: .375rem; background: #5851d8; color: #fff; cursor: pointer; font-size: .875rem; font-weight: 600; padding: .625rem .9rem; }
.spdp-button:hover { background: #4942c3; }
.spdp-button:disabled { cursor: wait; opacity: .6; }
.spdp-button-secondary { background: #fff; border-color: #d1d5db; color: #374151; }
.spdp-button-secondary:hover { background: #f9fafb; }
.spdp-stack { display: grid; gap: 1.25rem; }
.spdp-grid { display: grid; gap: 1.25rem; }
.spdp-grid-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.spdp-card { background: #fff; border: 1px solid #e5e7eb; border-radius: .625rem; box-shadow: 0 1px 2px rgb(0 0 0 / .04); padding: 1.25rem; }
.spdp-card-heading { align-items: center; display: flex; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
.spdp-card-heading h3 { font-size: 1rem; font-weight: 700; margin: 0; }
.spdp-card-heading p { color: #6b7280; font-size: .8125rem; margin: .2rem 0 0; }
.spdp-badge, .spdp-status, .spdp-direction { border-radius: 999px; display: inline-flex; font-size: .75rem; font-weight: 600; line-height: 1.25rem; padding: .1rem .55rem; white-space: nowrap; }
.spdp-badge-ok, .spdp-status-ok { background: #ecfdf5; color: #047857; }
.spdp-badge-muted, .spdp-status-neutral { background: #f3f4f6; color: #4b5563; }
.spdp-badge-warning { background: #fffbeb; color: #b45309; }
.spdp-badge-danger, .spdp-status-danger { background: #fef2f2; color: #b91c1c; }
.spdp-definition-list { display: grid; gap: .75rem; margin: 0; }
.spdp-definition-list div { display: grid; grid-template-columns: 8.5rem minmax(0, 1fr); gap: 1rem; }
.spdp-definition-list dt { color: #6b7280; font-size: .8125rem; }
.spdp-definition-list dd { color: #111827; font-size: .8125rem; font-weight: 600; margin: 0; }
.spdp-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.spdp-footnote, .spdp-generated { color: #6b7280; font-size: .75rem; margin: 1rem 0 0; }
.spdp-error-text, .spdp-row-error, .spdp-danger { color: #b91c1c !important; }
.spdp-gates { display: grid; gap: .65rem; list-style: none; margin: 0; padding: 0; }
.spdp-gates li { align-items: center; display: flex; justify-content: space-between; gap: 1rem; font-size: .8125rem; }
.spdp-gates span { color: #6b7280; }
.spdp-metrics { display: grid; gap: .75rem; grid-template-columns: repeat(5, minmax(0, 1fr)); }
.spdp-metrics article { background: #fff; border: 1px solid #e5e7eb; border-radius: .625rem; padding: 1rem; }
.spdp-metrics span { color: #6b7280; display: block; font-size: .75rem; margin-bottom: .35rem; }
.spdp-metrics strong { font-size: 1.35rem; }
.spdp-activity-card { padding: 0; overflow: hidden; }
.spdp-activity-heading { padding: 1.25rem 1.25rem 0; }
.spdp-filters { display: flex; gap: .75rem; }
.spdp-filters label { color: #6b7280; display: grid; font-size: .7rem; gap: .2rem; }
.spdp-filters select { background: #fff; border: 1px solid #d1d5db; border-radius: .375rem; color: #111827; font-size: .8125rem; min-width: 8rem; padding: .45rem 1.8rem .45rem .55rem; }
.spdp-table-wrap { overflow-x: auto; }
.spdp-table { border-collapse: collapse; min-width: 760px; width: 100%; }
.spdp-table th { background: #f9fafb; color: #6b7280; font-size: .7rem; letter-spacing: .04em; padding: .7rem 1.25rem; text-align: left; text-transform: uppercase; }
.spdp-table td { border-top: 1px solid #e5e7eb; color: #374151; font-size: .8125rem; padding: .85rem 1.25rem; vertical-align: top; }
.spdp-table a { color: #5851d8; font-weight: 600; text-decoration: none; }
.spdp-table small { color: #6b7280; display: block; font-size: .7rem; margin-top: .2rem; max-width: 25rem; }
.spdp-row-error { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.spdp-direction-in { background: #eff6ff; color: #1d4ed8; }
.spdp-direction-out { background: #f5f3ff; color: #6d28d9; }
.spdp-empty { color: #6b7280 !important; padding: 2rem !important; text-align: center !important; }
.spdp-alert { border: 1px solid; border-radius: .5rem; font-size: .875rem; margin-bottom: 1.25rem; padding: .8rem 1rem; }
.spdp-alert-error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
.spdp-alert-warning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.spdp-alert-info { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
.spdp-loading { background: #fff; border: 1px solid #e5e7eb; border-radius: .625rem; color: #6b7280; padding: 2rem; text-align: center; }
@media (max-width: 1100px) { .spdp-grid-overview { grid-template-columns: 1fr; } .spdp-metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 760px) { .spdp-page { padding-left: 0; } .spdp-heading, .spdp-activity-heading { align-items: stretch; flex-direction: column; } .spdp-actions { width: 100%; } .spdp-button { flex: 1; } .spdp-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); } .spdp-filters { width: 100%; } .spdp-filters label { flex: 1; } .spdp-filters select { width: 100%; } }
</style>
