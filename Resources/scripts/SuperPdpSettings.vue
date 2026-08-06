<template>
  <div class="spdp-page">
    <section class="spdp-heading">
      <div>
        <p class="spdp-kicker">French electronic invoicing</p>
        <h2>SUPER PDP</h2>
        <p>
          Manual invoice exchange for
          <strong>{{ dashboard?.company?.name || 'the selected company' }}</strong>.
        </p>
      </div>
      <div class="spdp-actions">
        <button class="spdp-button spdp-button-secondary" :disabled="loading" @click="refreshAll(false)">
          Refresh
        </button>
        <button class="spdp-button" :disabled="loading" @click="refreshAll(true)">
          {{ checkingRemote ? 'Checking…' : 'Check connection' }}
        </button>
      </div>
    </section>

    <div v-if="error" class="spdp-alert spdp-alert-error" role="alert">
      <strong>SUPER PDP unavailable.</strong> {{ error }}
    </div>

    <div v-if="dashboard && !health.local?.migrated" class="spdp-alert spdp-alert-warning">
      The SUPER PDP database migration is pending. Run the module migration before using invoice operations.
    </div>

    <div v-if="dashboard && !configuration.invoiceshelf_company_configured" class="spdp-alert spdp-alert-warning">
      The InvoiceShelf company scope is not configured. Set <code>SUPERPDP_INVOICESHELF_COMPANY_ID</code> first.
    </div>

    <div v-else-if="dashboard && !configuration.selected_company_matches_configuration" class="spdp-alert spdp-alert-warning">
      Switch to the InvoiceShelf company configured for SUPER PDP.
    </div>

    <div v-if="dashboard && !configuration.french_legal_notes_configured" class="spdp-alert spdp-alert-warning">
      French recovery-cost, late-payment, and early-payment-discount notes are not configured. Invoice checks will
      remain blocked until the three server-side notes are set.
    </div>

    <div v-if="dashboard && !configuration.enabled" class="spdp-alert spdp-alert-info">
      <strong>Manual processing is paused.</strong> Connection checks remain available, but send and receive actions
      require <code>SUPERPDP_ENABLED=true</code>. Scheduling can remain disabled.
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
          <p class="spdp-footnote">Credentials stay on the server and are never returned to this screen.</p>
        </article>

        <article class="spdp-card">
          <div class="spdp-card-heading">
            <h3>Processing controls</h3>
            <span :class="['spdp-badge', configuration.enabled ? 'spdp-badge-ok' : 'spdp-badge-muted']">
              {{ configuration.enabled ? 'Manual operations ready' : 'Manual operations paused' }}
            </span>
          </div>
          <ul class="spdp-gates">
            <li><span>Manual send / receive</span><strong>{{ enabledDisabled(configuration.enabled) }}</strong></li>
            <li><span>Scheduled processing</span><strong>{{ enabledDisabled(configuration.automation_enabled) }}</strong></li>
            <li><span>Automatic submission</span><strong>{{ enabledDisabled(configuration.auto_submit) }}</strong></li>
            <li><span>Automatic Expense import</span><strong>{{ enabledDisabled(configuration.incoming_auto_import) }}</strong></li>
            <li><span>Selected company scope</span><strong>{{ companyScopeLabel }}</strong></li>
            <li><span>Outgoing format</span><strong>{{ configuration.outgoing_format || 'cii' }}</strong></li>
            <li><span>Default billing framework</span><strong>{{ configuration.business_process_type || 'Not configured' }}</strong></li>
          </ul>
          <p class="spdp-footnote">Manual actions do not require the Laravel scheduler. Every submission remains explicit.</p>
        </article>
      </section>

      <section class="spdp-card spdp-workflow-card">
        <div class="spdp-card-heading spdp-section-heading">
          <div>
            <h3>Send an InvoiceShelf invoice</h3>
            <p>Check invoice data and the live recipient directory, prepare and validate, review, then submit explicitly. Factur-X keeps the InvoiceShelf PDF design.</p>
          </div>
          <div class="spdp-workflow-options">
            <label class="spdp-inline-field">
              <span>Billing framework</span>
              <select v-model="businessProcessType" @change="clearChecks">
                <option value="">Choose…</option>
                <option value="S1">Services (S1)</option>
                <option value="B1">Goods (B1)</option>
                <option value="M1">Mixed (M1)</option>
              </select>
            </label>
            <label class="spdp-inline-field">
              <span>Artifact format</span>
              <select v-model="outgoingFormat">
                <option value="cii">CII XML</option>
                <option value="ubl">UBL XML</option>
                <option value="factur-x">Factur-X PDF — preserve InvoiceShelf design</option>
              </select>
            </label>
          </div>
        </div>

        <div v-if="manualError" class="spdp-inline-error">{{ manualError }}</div>
        <div class="spdp-table-wrap">
          <table class="spdp-table spdp-operation-table">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Customer</th>
                <th>Total</th>
                <th>SUPER PDP</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="invoice in manual.outgoing" :key="invoice.id">
                <td>
                  <router-link :to="`/admin/invoices/${invoice.id}/view`">{{ invoice.invoice_number }}</router-link>
                  <small>{{ formatDay(invoice.invoice_date) }} · {{ humanize(invoice.status) }}</small>
                </td>
                <td>{{ invoice.customer || '—' }}</td>
                <td>{{ formatMoney(invoice.total, invoice.currency) }}</td>
                <td>
                  <span :class="['spdp-status', syncStatusClass(invoice.sync)]">
                    {{ invoice.sync ? humanize(invoice.sync.status) : 'Not prepared' }}
                  </span>
                  <small v-if="invoice.sync?.remote_status">{{ invoice.sync.remote_status }}</small>
                  <small v-if="invoice.sync?.last_error" class="spdp-row-error">{{ invoice.sync.last_error }}</small>
                </td>
                <td>
                  <div class="spdp-row-actions">
                    <button class="spdp-link-button" :disabled="busy(`check-${invoice.id}`)" @click="checkInvoice(invoice)">
                      {{ busy(`check-${invoice.id}`) ? 'Checking…' : 'Check invoice' }}
                    </button>
                    <button
                      class="spdp-link-button"
                      :disabled="!remoteActionsReady || !businessProcessType || busy(`prepare-${invoice.id}`) || alreadySubmitted(invoice.sync)"
                      @click="prepareInvoice(invoice)"
                    >
                      {{ busy(`prepare-${invoice.id}`) ? 'Preparing…' : 'Prepare & validate' }}
                    </button>
                    <button v-if="invoice.sync" class="spdp-link-button" @click="showEvidence(invoice.sync.id)">Evidence</button>
                    <button
                      v-if="canSubmit(invoice.sync)"
                      class="spdp-link-button spdp-link-danger"
                      @click="beginSubmit(invoice)"
                    >Send</button>
                  </div>
                  <div v-if="checks[invoice.id]" :class="['spdp-check-result', checks[invoice.id].valid ? 'spdp-check-ok' : 'spdp-check-bad']">
                    <strong>{{ checks[invoice.id].valid ? 'Ready for EN16931' : `${checks[invoice.id].issues.length} issue(s)` }}</strong>
                    <small v-if="checks[invoice.id].recipient_directory?.selected">
                      Recipient: {{ checks[invoice.id].recipient_directory.selected }}
                    </small>
                    <label v-if="checks[invoice.id].recipient_directory?.entries?.length > 1" class="spdp-recipient-field">
                      <span>Recipient address</span>
                      <select v-model="recipientSelections[invoice.id]">
                        <option value="">Choose…</option>
                        <option
                          v-for="identifier in checks[invoice.id].recipient_directory.entries"
                          :key="identifier"
                          :value="identifier"
                        >{{ identifier }}</option>
                      </select>
                      <small>After choosing, check the invoice again.</small>
                    </label>
                    <ul v-if="!checks[invoice.id].valid">
                      <li v-for="issue in checks[invoice.id].issues" :key="`${issue.path}-${issue.message}`">
                        {{ issue.message }}
                      </li>
                    </ul>
                  </div>
                </td>
              </tr>
              <tr v-if="!manualLoading && manual.outgoing.length === 0">
                <td colspan="5" class="spdp-empty">No sent, viewed, or completed InvoiceShelf invoices are available.</td>
              </tr>
              <tr v-if="manualLoading">
                <td colspan="5" class="spdp-empty">Loading InvoiceShelf invoices…</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="spdp-card spdp-workflow-card">
        <div class="spdp-card-heading spdp-section-heading">
          <div>
            <h3>Receive supplier invoices</h3>
            <p>Check the newest incoming invoices, receive selected documents, then import deliberately as Expenses.</p>
          </div>
          <button class="spdp-button" :disabled="!remoteActionsReady || busy('incoming-preview')" @click="checkIncoming">
            {{ busy('incoming-preview') ? 'Checking…' : 'Check for incoming' }}
          </button>
        </div>

        <div v-if="incomingCheckedAt" class="spdp-check-stamp">
          Last checked {{ formatDate(incomingCheckedAt) }}. Discovery does not create Expenses or advance the scheduler cursor.
        </div>
        <div v-if="incomingError" class="spdp-inline-error">{{ incomingError }}</div>

        <div v-if="incomingPreview.length" class="spdp-incoming-preview">
          <h4>Available at SUPER PDP</h4>
          <div class="spdp-table-wrap">
            <table class="spdp-table">
              <thead><tr><th>Remote invoice</th><th>Supplier</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <tr v-for="invoice in incomingPreview" :key="invoice.id">
                  <td>
                    <strong>{{ invoice.invoice_number || `Remote #${invoice.id}` }}</strong>
                    <small>{{ formatDay(invoice.issue_date) }} · {{ formatRemoteMoney(invoice) }}</small>
                  </td>
                  <td>{{ invoice.seller || 'Available after receipt' }}</td>
                  <td>{{ invoice.sync ? humanize(invoice.sync.status) : (invoice.remote_status || 'Discovered') }}</td>
                  <td>
                    <button
                      class="spdp-link-button"
                      :disabled="busy(`receive-${invoice.id}`) || stagedOrImported(invoice.sync)"
                      @click="receiveInvoice(invoice)"
                    >
                      {{ busy(`receive-${invoice.id}`) ? 'Receiving…' : (stagedOrImported(invoice.sync) ? 'Received' : 'Receive documents') }}
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="spdp-inbox-heading">
          <h4>Received invoice inbox</h4>
          <div class="spdp-import-defaults">
            <label>
              <span>Expense category</span>
              <select v-model.number="importSelection.categoryId">
                <option :value="null">Select category</option>
                <option v-for="category in manual.import_options.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
              </select>
            </label>
            <label>
              <span>Expense owner</span>
              <select v-model.number="importSelection.creatorId">
                <option :value="null">Select owner</option>
                <option v-for="creator in manual.import_options.creators" :key="creator.id" :value="creator.id">{{ creator.name }}</option>
              </select>
            </label>
          </div>
        </div>

        <div class="spdp-table-wrap">
          <table class="spdp-table spdp-operation-table">
            <thead><tr><th>Invoice</th><th>Supplier</th><th>Local state</th><th>Documents and import</th></tr></thead>
            <tbody>
              <tr v-for="row in manual.incoming" :key="row.id">
                <td>
                  <strong>{{ row.invoice_number || `Remote #${row.superpdp_invoice_id}` }}</strong>
                  <small>{{ formatDay(row.summary?.issue_date) }} · {{ formatSummaryMoney(row.summary) }}</small>
                </td>
                <td>{{ row.counterparty || '—' }}</td>
                <td>
                  <span :class="['spdp-status', syncStatusClass(row)]">{{ humanize(row.status) }}</span>
                  <small v-if="row.remote_status">{{ row.remote_status }}</small>
                  <small v-if="row.last_error" class="spdp-row-error">{{ row.last_error }}</small>
                </td>
                <td>
                  <div class="spdp-row-actions">
                    <button v-if="row.artifacts?.en16931?.available" class="spdp-link-button" @click="downloadArtifact(row.id, 'en16931')">EN16931 JSON</button>
                    <button v-if="row.artifacts?.factur_x?.available" class="spdp-link-button" @click="downloadArtifact(row.id, 'factur_x')">Factur-X PDF</button>
                    <button class="spdp-link-button" @click="showEvidence(row.id)">Evidence</button>
                    <router-link v-if="row.expense_id" :to="`/admin/expenses/${row.expense_id}/edit`">Open Expense #{{ row.expense_id }}</router-link>
                    <button
                      v-else-if="row.status === 'incoming_staged'"
                      class="spdp-link-button spdp-link-danger"
                      :disabled="!canImport || busy(`import-${row.id}`)"
                      @click="importExpense(row)"
                    >
                      {{ busy(`import-${row.id}`) ? 'Importing…' : 'Import as Expense' }}
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="!manualLoading && manual.incoming.length === 0">
                <td colspan="4" class="spdp-empty">No incoming documents have been received yet. Use “Check for incoming”.</td>
              </tr>
            </tbody>
          </table>
        </div>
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
              <select v-model="filters.direction" @change="loadDashboard(false)">
                <option value="">All</option>
                <option value="out">Outgoing</option>
                <option value="in">Incoming</option>
              </select>
            </label>
            <label>
              <span>Status</span>
              <select v-model="filters.status" @change="loadDashboard(false)">
                <option value="">All</option>
                <option value="failed">Failures</option>
                <option v-for="status in knownStatuses" :key="status" :value="status">{{ humanize(status) }}</option>
              </select>
            </label>
          </div>
        </div>
        <div class="spdp-table-wrap">
          <table class="spdp-table">
            <thead><tr><th>Direction</th><th>InvoiceShelf</th><th>Local state</th><th>SUPER PDP state</th><th>Last update</th><th></th></tr></thead>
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
                  <span :class="['spdp-status', syncStatusClass(row)]">{{ humanize(row.status) }}</span>
                  <small v-if="row.last_error" class="spdp-row-error">{{ row.last_error }}</small>
                </td>
                <td>{{ row.remote_status || '—' }}</td>
                <td>{{ formatDate(row.last_synced_at || row.updated_at) }}</td>
                <td><button class="spdp-link-button" @click="showEvidence(row.id)">Evidence</button></td>
              </tr>
              <tr v-if="activity.rows.length === 0"><td colspan="6" class="spdp-empty">No exchange activity has been recorded yet.</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <p class="spdp-generated">Updated {{ formatDate(dashboard.generated_at) }}. Scheduler and automatic actions remain server-controlled.</p>
    </div>

    <div v-else-if="loading" class="spdp-loading" aria-live="polite">Loading SUPER PDP status…</div>

    <div v-if="sendTarget" class="spdp-modal-backdrop" role="presentation" @click.self="cancelSubmit">
      <section class="spdp-modal" role="dialog" aria-modal="true" aria-labelledby="spdp-submit-title">
        <h3 id="spdp-submit-title">Submit {{ sendTarget.invoice_number }} to SUPER PDP?</h3>
        <p>This is the actual electronic-invoice submission. It cannot be treated as a preview.</p>
        <label>
          <span>Type <strong>{{ sendTarget.invoice_number }}</strong> to confirm</span>
          <input v-model="submitConfirmation" autocomplete="off" :placeholder="sendTarget.invoice_number">
        </label>
        <div v-if="submitError" class="spdp-inline-error">{{ submitError }}</div>
        <div class="spdp-modal-actions">
          <button class="spdp-button spdp-button-secondary" :disabled="busy(`submit-${sendTarget.sync.id}`)" @click="cancelSubmit">Cancel</button>
          <button
            class="spdp-button spdp-button-danger"
            :disabled="submitConfirmation !== sendTarget.invoice_number || busy(`submit-${sendTarget.sync.id}`)"
            @click="submitInvoice"
          >
            {{ busy(`submit-${sendTarget.sync.id}`) ? 'Submitting…' : 'Submit invoice' }}
          </button>
        </div>
      </section>
    </div>

    <div v-if="evidence" class="spdp-modal-backdrop" role="presentation" @click.self="closeEvidence">
      <section class="spdp-modal spdp-evidence-modal" role="dialog" aria-modal="true" aria-labelledby="spdp-evidence-title">
        <div class="spdp-card-heading">
          <div>
            <h3 id="spdp-evidence-title">Exchange evidence</h3>
            <p>{{ evidence.invoice_number || `Sync #${evidence.id}` }}</p>
          </div>
          <button class="spdp-close" aria-label="Close" @click="closeEvidence">×</button>
        </div>
        <dl class="spdp-definition-list">
          <div><dt>Local state</dt><dd>{{ humanize(evidence.status) }}</dd></div>
          <div><dt>SUPER PDP state</dt><dd>{{ evidence.remote_status || 'Not submitted / no event yet' }}</dd></div>
          <div><dt>Remote invoice</dt><dd>{{ evidence.superpdp_invoice_id ? `#${evidence.superpdp_invoice_id}` : 'Not submitted' }}</dd></div>
          <div v-if="evidence.recipient_address"><dt>Recipient address</dt><dd>{{ evidence.recipient_address }}</dd></div>
          <div><dt>Submitted</dt><dd>{{ formatDate(evidence.submitted_at) }}</dd></div>
          <div v-if="evidence.submission?.provider_pre_check_bypassed"><dt>Provider pre-check</dt><dd>Bypassed after exact live-directory verification</dd></div>
          <div><dt>Validation</dt><dd>{{ validationLabel(evidence.validation) }}</dd></div>
        </dl>
        <div v-if="evidenceError" class="spdp-inline-error">{{ evidenceError }}</div>
        <div v-if="evidence.last_error" class="spdp-inline-error">{{ evidence.last_error }}</div>
        <div v-if="evidence.validation?.reports?.length" class="spdp-validation-reports">
          <article v-for="(report, index) in evidence.validation.reports" :key="`${report.name}-${index}`">
            <strong>{{ report.name }}: {{ report.passed ? 'Passed' : 'Failed' }}</strong>
            <ul v-if="report.messages.length">
              <li v-for="message in report.messages" :key="message">{{ message }}</li>
            </ul>
          </article>
        </div>
        <div class="spdp-row-actions spdp-evidence-actions">
          <button v-for="(artifact, kind) in evidence.artifacts" v-show="artifact.available" :key="kind" class="spdp-link-button" @click="downloadArtifact(evidence.id, kind)">
            Download {{ artifact.format || kind }}
          </button>
          <button v-if="evidence.superpdp_invoice_id" class="spdp-link-button" :disabled="busy(`refresh-${evidence.id}`)" @click="refreshEvidence">
            {{ busy(`refresh-${evidence.id}`) ? 'Refreshing…' : 'Refresh lifecycle' }}
          </button>
        </div>
        <h4>Lifecycle events</h4>
        <ol v-if="evidence.events?.length" class="spdp-events">
          <li v-for="event in evidence.events" :key="event.id">
            <strong>{{ event.status_code || 'Event' }}</strong><span>{{ formatDate(event.occurred_at) }}</span>
          </li>
        </ol>
        <p v-else class="spdp-empty-panel">No lifecycle event has been recorded yet.</p>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'

const dashboard = ref(null)
const loading = ref(true)
const checkingRemote = ref(false)
const error = ref('')
const manualLoading = ref(true)
const manualError = ref('')
const incomingError = ref('')
const incomingPreview = ref([])
const incomingCheckedAt = ref(null)
const outgoingFormat = ref('')
const businessProcessType = ref('')
const activeOperations = reactive({})
const checks = reactive({})
const recipientSelections = reactive({})
const filters = reactive({ direction: '', status: '' })
const manual = reactive({ outgoing: [], incoming: [], import_options: { categories: [], creators: [] } })
const importSelection = reactive({ categoryId: null, creatorId: null })
const sendTarget = ref(null)
const submitConfirmation = ref('')
const submitError = ref('')
const evidence = ref(null)
const evidenceError = ref('')

const health = computed(() => dashboard.value?.health || { configuration: {}, local: {} })
const configuration = computed(() => health.value.configuration || {})
const activity = computed(() => dashboard.value?.activity || { total: 0, rows: [] })
const knownStatuses = computed(() => Object.keys(health.value.local?.by_status || {}).sort())
const remoteActionsReady = computed(() => Boolean(
  configuration.value.enabled &&
  configuration.value.credentials_configured &&
  configuration.value.selected_company_matches_configuration,
))
const canImport = computed(() => Boolean(importSelection.categoryId && importSelection.creatorId && configuration.value.enabled))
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

async function refreshAll(includeRemote) {
  await Promise.all([loadDashboard(includeRemote), loadManual()])
}

async function loadDashboard(includeRemote) {
  loading.value = true
  checkingRemote.value = includeRemote
  error.value = ''
  try {
    const response = await window.axios.get('/api/v1/superpdp/dashboard', {
      params: { remote: includeRemote ? 1 : 0, direction: filters.direction || undefined, status: filters.status || undefined },
    })
    dashboard.value = response.data
    if (!outgoingFormat.value) outgoingFormat.value = response.data?.health?.configuration?.outgoing_format || 'cii'
    if (!businessProcessType.value) businessProcessType.value = response.data?.health?.configuration?.business_process_type || ''
  } catch (requestError) {
    error.value = messageFor(requestError)
  } finally {
    loading.value = false
    checkingRemote.value = false
  }
}

async function loadManual() {
  manualLoading.value = true
  manualError.value = ''
  try {
    const response = await window.axios.get('/api/v1/superpdp/manual')
    Object.assign(manual, response.data)
    if (!importSelection.categoryId && manual.import_options.categories.length === 1) importSelection.categoryId = manual.import_options.categories[0].id
    if (!importSelection.creatorId && manual.import_options.creators.length === 1) importSelection.creatorId = manual.import_options.creators[0].id
  } catch (requestError) {
    manualError.value = messageFor(requestError)
  } finally {
    manualLoading.value = false
  }
}

async function checkInvoice(invoice) {
  await runOperation(`check-${invoice.id}`, async () => {
    const response = await window.axios.post(`/api/v1/superpdp/outgoing/${invoice.id}/check`, {
      business_process_type: businessProcessType.value || null,
      buyer_electronic_address: recipientSelections[invoice.id] || null,
    })
    checks[invoice.id] = response.data
    if (response.data?.recipient_directory?.selected) {
      recipientSelections[invoice.id] = response.data.recipient_directory.selected
    }
  }, (message) => { manualError.value = message })
}

async function prepareInvoice(invoice) {
  if (!window.confirm(`Transmit ${invoice.invoice_number} to SUPER PDP for conversion and validation? This does not submit it.`)) return
  await runOperation(`prepare-${invoice.id}`, async () => {
    const response = await window.axios.post(`/api/v1/superpdp/outgoing/${invoice.id}/prepare`, {
      format: outgoingFormat.value,
      business_process_type: businessProcessType.value || null,
      buyer_electronic_address: recipientSelections[invoice.id] || null,
    })
    evidenceError.value = ''
    evidence.value = response.data
    await Promise.all([loadManual(), loadDashboard(false)])
  }, (message) => { manualError.value = message })
}

function beginSubmit(invoice) {
  sendTarget.value = invoice
  submitConfirmation.value = ''
  submitError.value = ''
}

function cancelSubmit() {
  sendTarget.value = null
  submitConfirmation.value = ''
  submitError.value = ''
}

async function submitInvoice() {
  const target = sendTarget.value
  if (!target || submitConfirmation.value !== target.invoice_number) return
  await runOperation(`submit-${target.sync.id}`, async () => {
    const response = await window.axios.post(`/api/v1/superpdp/syncs/${target.sync.id}/submit`, { confirmation: submitConfirmation.value })
    evidenceError.value = ''
    evidence.value = response.data
    cancelSubmit()
    await Promise.all([loadManual(), loadDashboard(false)])
  }, (message) => { submitError.value = message })
}

async function checkIncoming() {
  incomingError.value = ''
  await runOperation('incoming-preview', async () => {
    const response = await window.axios.get('/api/v1/superpdp/incoming/preview')
    incomingPreview.value = response.data.rows
    incomingCheckedAt.value = response.data.checked_at
  }, (message) => { incomingError.value = message })
}

async function receiveInvoice(invoice) {
  if (!window.confirm(`Receive and store the documents for SUPER PDP invoice #${invoice.id}? This does not create an Expense.`)) return
  await runOperation(`receive-${invoice.id}`, async () => {
    const response = await window.axios.post(`/api/v1/superpdp/incoming/${invoice.id}/receive`)
    evidenceError.value = ''
    evidence.value = response.data
    await Promise.all([loadManual(), checkIncoming(), loadDashboard(false)])
  }, (message) => { incomingError.value = message })
}

async function importExpense(row) {
  if (!canImport.value) return
  if (!window.confirm(`Create one InvoiceShelf Expense from ${row.invoice_number || `remote invoice #${row.superpdp_invoice_id}`}?`)) return
  await runOperation(`import-${row.id}`, async () => {
    const response = await window.axios.post(`/api/v1/superpdp/syncs/${row.id}/import`, {
      expense_category_id: importSelection.categoryId,
      creator_id: importSelection.creatorId,
    })
    evidenceError.value = ''
    evidence.value = response.data
    await Promise.all([loadManual(), loadDashboard(false)])
  }, (message) => { incomingError.value = message })
}

async function showEvidence(syncId) {
  manualError.value = ''
  try {
    const response = await window.axios.get(`/api/v1/superpdp/syncs/${syncId}`)
    evidenceError.value = ''
    evidence.value = response.data
  } catch (requestError) {
    manualError.value = messageFor(requestError)
  }
}

async function refreshEvidence() {
  if (!evidence.value) return
  const syncId = evidence.value.id
  await runOperation(`refresh-${syncId}`, async () => {
    const response = await window.axios.post(`/api/v1/superpdp/syncs/${syncId}/refresh`)
    evidenceError.value = ''
    evidence.value = response.data
    await Promise.all([loadManual(), loadDashboard(false)])
  }, (message) => { evidenceError.value = message })
}

async function downloadArtifact(syncId, kind) {
  try {
    const response = await window.axios.get(`/api/v1/superpdp/syncs/${syncId}/artifacts/${kind}`, { responseType: 'blob' })
    const disposition = response.headers['content-disposition'] || ''
    const encodedName = disposition.match(/filename\*=UTF-8''([^;]+)/i)?.[1]
    const plainName = disposition.match(/filename="?([^";]+)"?/i)?.[1]
    const fileName = encodedName ? decodeURIComponent(encodedName) : (plainName || `superpdp-${syncId}-${kind}`)
    const url = URL.createObjectURL(response.data)
    const link = document.createElement('a')
    link.href = url
    link.download = fileName
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  } catch (requestError) {
    if (evidence.value) evidenceError.value = messageFor(requestError)
    else manualError.value = messageFor(requestError)
  }
}

async function runOperation(key, operation, onError) {
  activeOperations[key] = true
  try {
    await operation()
  } catch (requestError) {
    onError(messageFor(requestError))
  } finally {
    delete activeOperations[key]
  }
}

function closeEvidence() { evidence.value = null; evidenceError.value = '' }
function clearChecks() { Object.keys(checks).forEach((key) => { delete checks[key] }) }
function busy(key) { return Boolean(activeOperations[key]) }
function canSubmit(sync) { return sync && ['ready_to_submit', 'submission_failed'].includes(sync.status) && !alreadySubmitted(sync) }
function alreadySubmitted(sync) { return Boolean(sync?.superpdp_invoice_id || sync?.submitted_at) }
function stagedOrImported(sync) { return sync && ['incoming_staged', 'imported'].includes(sync.status) }
function enabledDisabled(value) { return value ? 'Enabled' : 'Disabled' }
function yesNo(value) { return value ? 'Configured' : 'Missing' }
function humanize(value) { return value ? String(value).replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()) : '—' }
function syncStatusClass(row) {
  if (!row) return 'spdp-status-neutral'
  if (row.last_error || String(row.status).includes('failed') || row.status === 'import_blocked') return 'spdp-status-danger'
  if (['submitted', 'imported', 'incoming_staged', 'ready_to_submit'].includes(row.status)) return 'spdp-status-ok'
  return 'spdp-status-neutral'
}
function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
}
function formatDay(value) {
  if (!value) return '—'
  const date = new Date(String(value).length === 10 ? `${value}T12:00:00` : value)
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date)
}
function formatMoney(value, currency = 'EUR') {
  if (value === null || value === undefined) return '—'
  try { return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency || 'EUR' }).format(Number(value) / 100) }
  catch { return `${(Number(value) / 100).toFixed(2)} ${currency || ''}` }
}
function formatRemoteMoney(invoice) { return invoice.total === null || invoice.total === undefined ? 'Amount available after receipt' : `${invoice.total} ${invoice.currency || ''}` }
function formatSummaryMoney(summary) { return summary?.total_with_vat === undefined ? '—' : `${summary.total_with_vat} ${summary.currency_code || ''}` }
function validationLabel(validation) {
  if (!validation?.available) return 'Not run'
  return validation.passed ? `Passed ${formatDate(validation.validated_at)}` : `Failed ${formatDate(validation.validated_at)}`
}
function messageFor(errorValue) {
  const data = errorValue.response?.data
  const message = data?.message || errorValue.message || 'Unexpected request failure.'
  const issues = Array.isArray(data?.issues)
    ? data.issues.map((issue) => issue?.message || issue).filter(Boolean)
    : []
  return issues.length ? `${message} ${issues.join(' ')}` : message
}

onMounted(async () => {
  await Promise.all([loadDashboard(false), loadManual()])
})
</script>

<style>
.spdp-page { color: #111827; padding: 0 0 2rem 1.5rem; }
.spdp-heading { align-items: flex-start; display: flex; justify-content: space-between; gap: 1.5rem; margin-bottom: 1.5rem; }
.spdp-heading h2 { font-size: 1.5rem; font-weight: 700; line-height: 2rem; margin: .1rem 0 .25rem; }
.spdp-heading p { color: #6b7280; margin: 0; }
.spdp-kicker { color: #6366f1 !important; font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
.spdp-actions, .spdp-row-actions, .spdp-modal-actions { display: flex; flex-wrap: wrap; gap: .625rem; }
.spdp-workflow-options { align-items: flex-end; display: flex; flex-wrap: wrap; gap: .75rem; }
.spdp-recipient-field { display: grid; gap: .25rem; margin-top: .5rem; }
.spdp-button { background: #5851d8; border: 1px solid transparent; border-radius: .375rem; color: #fff; cursor: pointer; font-size: .875rem; font-weight: 600; padding: .625rem .9rem; }
.spdp-button:hover { background: #4942c3; }
.spdp-button:disabled, .spdp-link-button:disabled { cursor: not-allowed; opacity: .5; }
.spdp-button-secondary { background: #fff; border-color: #d1d5db; color: #374151; }
.spdp-button-secondary:hover { background: #f9fafb; }
.spdp-button-danger { background: #b91c1c; }
.spdp-stack { display: grid; gap: 1.25rem; }
.spdp-grid { display: grid; gap: 1.25rem; }
.spdp-grid-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.spdp-card { background: #fff; border: 1px solid #e5e7eb; border-radius: .625rem; box-shadow: 0 1px 2px rgb(0 0 0 / .04); padding: 1.25rem; }
.spdp-card-heading { align-items: center; display: flex; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
.spdp-card-heading h3, .spdp-inbox-heading h4, .spdp-incoming-preview h4, .spdp-modal h4 { font-size: 1rem; font-weight: 700; margin: 0; }
.spdp-card-heading p { color: #6b7280; font-size: .8125rem; margin: .2rem 0 0; }
.spdp-badge, .spdp-status, .spdp-direction { border-radius: 999px; display: inline-flex; font-size: .75rem; font-weight: 600; line-height: 1.25rem; padding: .1rem .55rem; white-space: nowrap; }
.spdp-badge-ok, .spdp-status-ok { background: #ecfdf5; color: #047857; }
.spdp-badge-muted, .spdp-status-neutral { background: #f3f4f6; color: #4b5563; }
.spdp-badge-warning { background: #fffbeb; color: #b45309; }
.spdp-badge-danger, .spdp-status-danger { background: #fef2f2; color: #b91c1c; }
.spdp-definition-list { display: grid; gap: .75rem; margin: 0; }
.spdp-definition-list div { display: grid; grid-template-columns: 9rem minmax(0, 1fr); gap: 1rem; }
.spdp-definition-list dt, .spdp-inline-field span, .spdp-import-defaults span { color: #6b7280; font-size: .75rem; }
.spdp-definition-list dd { font-size: .8125rem; font-weight: 600; margin: 0; }
.spdp-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.spdp-footnote, .spdp-generated, .spdp-check-stamp { color: #6b7280; font-size: .75rem; margin: 1rem 0 0; }
.spdp-error-text, .spdp-row-error { color: #b91c1c !important; }
.spdp-gates { display: grid; gap: .65rem; list-style: none; margin: 0; padding: 0; }
.spdp-gates li { align-items: center; display: flex; justify-content: space-between; gap: 1rem; font-size: .8125rem; }
.spdp-gates span { color: #6b7280; }
.spdp-workflow-card { padding: 0; overflow: hidden; }
.spdp-section-heading { padding: 1.25rem 1.25rem 0; }
.spdp-inline-field, .spdp-import-defaults label { display: grid; gap: .25rem; }
.spdp-inline-field select, .spdp-import-defaults select, .spdp-filters select, .spdp-modal input { background: #fff; border: 1px solid #d1d5db; border-radius: .375rem; color: #111827; font-size: .8125rem; padding: .5rem .65rem; }
.spdp-table-wrap { overflow-x: auto; }
.spdp-table { border-collapse: collapse; min-width: 760px; width: 100%; }
.spdp-table th { background: #f9fafb; color: #6b7280; font-size: .7rem; letter-spacing: .04em; padding: .7rem 1.25rem; text-align: left; text-transform: uppercase; }
.spdp-table td { border-top: 1px solid #e5e7eb; color: #374151; font-size: .8125rem; padding: .85rem 1.25rem; vertical-align: top; }
.spdp-operation-table th:last-child, .spdp-operation-table td:last-child { min-width: 19rem; }
.spdp-table a { color: #5851d8; font-weight: 600; text-decoration: none; }
.spdp-table small { color: #6b7280; display: block; font-size: .7rem; margin-top: .2rem; max-width: 25rem; }
.spdp-link-button { background: none; border: 0; color: #5851d8; cursor: pointer; font: inherit; font-weight: 600; padding: 0; text-decoration: none; }
.spdp-link-danger { color: #b91c1c; }
.spdp-row-error { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.spdp-direction-in { background: #eff6ff; color: #1d4ed8; }
.spdp-direction-out { background: #f5f3ff; color: #6d28d9; }
.spdp-empty { color: #6b7280 !important; padding: 2rem !important; text-align: center !important; }
.spdp-alert { border: 1px solid; border-radius: .5rem; font-size: .875rem; margin-bottom: 1.25rem; padding: .8rem 1rem; }
.spdp-alert-error, .spdp-inline-error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
.spdp-alert-warning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.spdp-alert-info { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
.spdp-inline-error { border: 1px solid #fecaca; border-radius: .375rem; font-size: .8125rem; margin: .75rem 1.25rem; padding: .625rem .75rem; }
.spdp-check-result { border-radius: .375rem; font-size: .75rem; margin-top: .65rem; padding: .5rem .625rem; }
.spdp-check-result ul { margin: .35rem 0 0; padding-left: 1.1rem; }
.spdp-check-ok { background: #ecfdf5; color: #047857; }
.spdp-check-bad { background: #fff7ed; color: #9a3412; }
.spdp-incoming-preview { border-top: 1px solid #e5e7eb; margin-top: 1rem; padding-top: 1rem; }
.spdp-incoming-preview h4, .spdp-inbox-heading, .spdp-check-stamp { margin-left: 1.25rem; margin-right: 1.25rem; }
.spdp-inbox-heading { align-items: end; border-top: 1px solid #e5e7eb; display: flex; justify-content: space-between; gap: 1rem; margin-top: 1.25rem; padding-top: 1.25rem; }
.spdp-import-defaults { display: flex; gap: .75rem; }
.spdp-activity-card { padding: 0; overflow: hidden; }
.spdp-activity-heading { padding: 1.25rem 1.25rem 0; }
.spdp-filters { display: flex; gap: .75rem; }
.spdp-filters label { color: #6b7280; display: grid; font-size: .7rem; gap: .2rem; }
.spdp-loading { background: #fff; border: 1px solid #e5e7eb; border-radius: .625rem; color: #6b7280; padding: 2rem; text-align: center; }
.spdp-modal-backdrop { align-items: center; background: rgb(17 24 39 / .55); display: flex; inset: 0; justify-content: center; padding: 1.5rem; position: fixed; z-index: 100; }
.spdp-modal { background: #fff; border-radius: .75rem; box-shadow: 0 24px 60px rgb(0 0 0 / .25); max-height: 90vh; max-width: 32rem; overflow-y: auto; padding: 1.5rem; width: 100%; }
.spdp-modal h3 { font-size: 1.1rem; margin: 0; }
.spdp-modal > p { color: #6b7280; font-size: .875rem; }
.spdp-modal > label { display: grid; font-size: .8125rem; gap: .4rem; }
.spdp-modal-actions { justify-content: flex-end; margin-top: 1.25rem; }
.spdp-modal .spdp-inline-error { margin: .75rem 0 0; }
.spdp-evidence-modal { max-width: 42rem; }
.spdp-close { background: none; border: 0; color: #6b7280; cursor: pointer; font-size: 1.75rem; line-height: 1; }
.spdp-evidence-actions { border-bottom: 1px solid #e5e7eb; border-top: 1px solid #e5e7eb; margin: 1rem 0; padding: 1rem 0; }
.spdp-validation-reports { display: grid; gap: .5rem; margin-top: 1rem; }
.spdp-validation-reports article { background: #f9fafb; border-radius: .375rem; font-size: .75rem; padding: .625rem .75rem; }
.spdp-validation-reports ul { margin: .35rem 0 0; padding-left: 1.1rem; }
.spdp-events { display: grid; gap: .5rem; list-style: none; padding: 0; }
.spdp-events li { align-items: center; background: #f9fafb; border-radius: .375rem; display: flex; justify-content: space-between; padding: .625rem .75rem; }
.spdp-events span, .spdp-empty-panel { color: #6b7280; font-size: .75rem; }
@media (max-width: 1100px) { .spdp-grid-overview { grid-template-columns: 1fr; } }
@media (max-width: 760px) {
  .spdp-page { padding-left: 0; }
  .spdp-heading, .spdp-section-heading, .spdp-activity-heading, .spdp-inbox-heading { align-items: stretch; flex-direction: column; }
  .spdp-actions { width: 100%; }
  .spdp-button { flex: 1; }
  .spdp-import-defaults, .spdp-filters { width: 100%; }
  .spdp-import-defaults label, .spdp-filters label { flex: 1; }
}
</style>
