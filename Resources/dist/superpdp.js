const e = window.Vue.createElementVNode, l = window.Vue.toDisplayString, b = window.Vue.createTextVNode, o = window.Vue.openBlock, i = window.Vue.createElementBlock, a = window.Vue.createCommentVNode, N = window.Vue.normalizeClass, M = window.Vue.vModelSelect, P = window.Vue.withDirectives, g = window.Vue.renderList, f = window.Vue.Fragment, Me = window.Vue.resolveComponent, K = window.Vue.withCtx, Le = window.Vue.createVNode, ie = window.Vue.createBlock, Ae = window.Vue.vModelText, ye = window.Vue.withModifiers, Fe = window.Vue.vShow, Te = { class: "spdp-page" }, Be = { class: "spdp-heading" }, Oe = { class: "spdp-actions" }, qe = ["disabled"], je = ["disabled"], Xe = {
  key: 0,
  class: "spdp-alert spdp-alert-error",
  role: "alert"
}, ze = {
  key: 1,
  class: "spdp-alert spdp-alert-warning"
}, Ge = {
  key: 2,
  class: "spdp-alert spdp-alert-warning"
}, He = {
  key: 3,
  class: "spdp-alert spdp-alert-warning"
}, Je = {
  key: 4,
  class: "spdp-alert spdp-alert-warning"
}, Ye = {
  key: 5,
  class: "spdp-alert spdp-alert-info"
}, Ke = {
  key: 6,
  class: "spdp-stack"
}, Qe = { class: "spdp-grid spdp-grid-overview" }, We = { class: "spdp-card" }, Ze = { class: "spdp-card-heading" }, et = { class: "spdp-definition-list" }, tt = ["title"], nt = { key: 0 }, st = { key: 1 }, lt = { key: 2 }, ot = {
  key: 0,
  class: "spdp-error-text"
}, it = { class: "spdp-card" }, at = { class: "spdp-card-heading" }, dt = { class: "spdp-gates" }, ut = { class: "spdp-card spdp-workflow-card" }, rt = { class: "spdp-card-heading spdp-section-heading" }, pt = { class: "spdp-workflow-options" }, ct = { class: "spdp-inline-field" }, vt = { class: "spdp-inline-field" }, mt = {
  key: 0,
  class: "spdp-inline-error"
}, _t = { class: "spdp-table-wrap" }, yt = { class: "spdp-table spdp-operation-table" }, bt = { key: 0 }, gt = {
  key: 1,
  class: "spdp-row-error"
}, ft = { class: "spdp-row-actions" }, kt = ["disabled", "onClick"], ht = ["disabled", "onClick"], wt = ["onClick"], St = ["onClick"], $t = { key: 0 }, Ct = {
  key: 1,
  class: "spdp-recipient-field"
}, Pt = ["onUpdate:modelValue"], Et = ["value"], xt = { key: 2 }, It = { key: 0 }, Rt = { key: 1 }, Dt = { class: "spdp-card spdp-workflow-card" }, Ut = { class: "spdp-card-heading spdp-section-heading" }, Vt = ["disabled"], Nt = {
  key: 0,
  class: "spdp-check-stamp"
}, Mt = {
  key: 1,
  class: "spdp-inline-error"
}, Lt = {
  key: 2,
  class: "spdp-incoming-preview"
}, At = { class: "spdp-table-wrap" }, Ft = { class: "spdp-table" }, Tt = ["disabled", "onClick"], Bt = { class: "spdp-inbox-heading" }, Ot = { class: "spdp-import-defaults" }, qt = ["value"], jt = ["value"], Xt = { class: "spdp-table-wrap" }, zt = { class: "spdp-table spdp-operation-table" }, Gt = { key: 0 }, Ht = {
  key: 1,
  class: "spdp-row-error"
}, Jt = { class: "spdp-row-actions" }, Yt = ["onClick"], Kt = ["onClick"], Qt = ["onClick"], Wt = ["disabled", "onClick"], Zt = { key: 0 }, en = { class: "spdp-card spdp-activity-card" }, tn = { class: "spdp-card-heading spdp-activity-heading" }, nn = { class: "spdp-filters" }, sn = ["value"], ln = { class: "spdp-table-wrap" }, on = { class: "spdp-table" }, an = { key: 2 }, dn = { key: 3 }, un = {
  key: 0,
  class: "spdp-row-error"
}, rn = ["onClick"], pn = { key: 0 }, cn = { class: "spdp-generated" }, vn = {
  key: 7,
  class: "spdp-loading",
  "aria-live": "polite"
}, mn = {
  class: "spdp-modal",
  role: "dialog",
  "aria-modal": "true",
  "aria-labelledby": "spdp-submit-title"
}, _n = { id: "spdp-submit-title" }, yn = ["placeholder"], bn = {
  key: 0,
  class: "spdp-inline-error"
}, gn = { class: "spdp-modal-actions" }, fn = ["disabled"], kn = ["disabled"], hn = {
  class: "spdp-modal spdp-evidence-modal",
  role: "dialog",
  "aria-modal": "true",
  "aria-labelledby": "spdp-evidence-title"
}, wn = { class: "spdp-card-heading" }, Sn = { class: "spdp-definition-list" }, $n = { key: 0 }, Cn = { key: 1 }, Pn = {
  key: 0,
  class: "spdp-inline-error"
}, En = {
  key: 1,
  class: "spdp-inline-error"
}, xn = {
  key: 2,
  class: "spdp-validation-reports"
}, In = { key: 0 }, Rn = { class: "spdp-row-actions spdp-evidence-actions" }, Dn = ["onClick"], Un = ["disabled"], Vn = {
  key: 3,
  class: "spdp-events"
}, Nn = {
  key: 4,
  class: "spdp-empty-panel"
}, E = window.Vue.computed, Mn = window.Vue.onMounted, T = window.Vue.reactive, p = window.Vue.ref, Ln = {
  __name: "SuperPdpSettings",
  setup(be) {
    const _ = p(null), B = p(!0), Q = p(!1), H = p(""), O = p(!0), $ = p(""), L = p(""), W = p([]), Z = p(null), q = p(""), x = p(""), ee = T({}), y = T({}), j = T({}), A = T({ direction: "", status: "" }), h = T({ outgoing: [], incoming: [], import_options: { categories: [], creators: [] } }), k = T({ categoryId: null, creatorId: null }), w = p(null), I = p(""), X = p(""), d = p(null), S = p(""), m = E(() => _.value?.health || { configuration: {}, local: {} }), r = E(() => m.value.configuration || {}), J = E(() => _.value?.activity || { total: 0, rows: [] }), ge = E(() => Object.keys(m.value.local?.by_status || {}).sort()), ae = E(() => !!(r.value.enabled && r.value.credentials_configured && r.value.selected_company_matches_configuration)), de = E(() => !!(k.categoryId && k.creatorId && r.value.enabled)), ue = E(() => r.value.credentials_configured ? m.value.remote ? m.value.remote.reachable ? { label: m.value.remote.company?.env === "production" ? "Production connected" : "Sandbox connected", className: "spdp-badge-ok" } : { label: "Unreachable", className: "spdp-badge-danger" } : { label: "Not checked", className: "spdp-badge-muted" } : { label: "Not configured", className: "spdp-badge-warning" }), fe = E(() => r.value.invoiceshelf_company_configured ? r.value.selected_company_matches_configuration ? "Matched" : "Different company" : "Missing");
    async function re(s) {
      await Promise.all([C(s), R()]);
    }
    async function C(s) {
      B.value = !0, Q.value = s, H.value = "";
      try {
        const t = await window.axios.get("/api/v1/superpdp/dashboard", {
          params: { remote: s ? 1 : 0, direction: A.direction || void 0, status: A.status || void 0 }
        });
        _.value = t.data, q.value || (q.value = t.data?.health?.configuration?.outgoing_format || "cii"), x.value || (x.value = t.data?.health?.configuration?.business_process_type || "");
      } catch (t) {
        H.value = F(t);
      } finally {
        B.value = !1, Q.value = !1;
      }
    }
    async function R() {
      O.value = !0, $.value = "";
      try {
        const s = await window.axios.get("/api/v1/superpdp/manual");
        Object.assign(h, s.data), !k.categoryId && h.import_options.categories.length === 1 && (k.categoryId = h.import_options.categories[0].id), !k.creatorId && h.import_options.creators.length === 1 && (k.creatorId = h.import_options.creators[0].id);
      } catch (s) {
        $.value = F(s);
      } finally {
        O.value = !1;
      }
    }
    async function ke(s) {
      await D(`check-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/outgoing/${s.id}/check`, {
          business_process_type: x.value || null,
          buyer_electronic_address: j[s.id] || null
        });
        y[s.id] = t.data, t.data?.recipient_directory?.selected && (j[s.id] = t.data.recipient_directory.selected);
      }, (t) => {
        $.value = t;
      });
    }
    async function he(s) {
      window.confirm(`Transmit ${s.invoice_number} to SUPER PDP for conversion and validation? This does not submit it.`) && await D(`prepare-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/outgoing/${s.id}/prepare`, {
          format: q.value,
          business_process_type: x.value || null,
          buyer_electronic_address: j[s.id] || null
        });
        S.value = "", d.value = t.data, await Promise.all([R(), C(!1)]);
      }, (t) => {
        $.value = t;
      });
    }
    function we(s) {
      w.value = s, I.value = "", X.value = "";
    }
    function te() {
      w.value = null, I.value = "", X.value = "";
    }
    async function Se() {
      const s = w.value;
      !s || I.value !== s.invoice_number || await D(`submit-${s.sync.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s.sync.id}/submit`, { confirmation: I.value });
        S.value = "", d.value = t.data, te(), await Promise.all([R(), C(!1)]);
      }, (t) => {
        X.value = t;
      });
    }
    async function pe() {
      L.value = "", await D("incoming-preview", async () => {
        const s = await window.axios.get("/api/v1/superpdp/incoming/preview");
        W.value = s.data.rows, Z.value = s.data.checked_at;
      }, (s) => {
        L.value = s;
      });
    }
    async function $e(s) {
      window.confirm(`Receive and store the documents for SUPER PDP invoice #${s.id}? This does not create an Expense.`) && await D(`receive-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/incoming/${s.id}/receive`);
        S.value = "", d.value = t.data, await Promise.all([R(), pe(), C(!1)]);
      }, (t) => {
        L.value = t;
      });
    }
    async function Ce(s) {
      de.value && window.confirm(`Create one InvoiceShelf Expense from ${s.invoice_number || `remote invoice #${s.superpdp_invoice_id}`}?`) && await D(`import-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s.id}/import`, {
          expense_category_id: k.categoryId,
          creator_id: k.creatorId
        });
        S.value = "", d.value = t.data, await Promise.all([R(), C(!1)]);
      }, (t) => {
        L.value = t;
      });
    }
    async function ne(s) {
      $.value = "";
      try {
        const t = await window.axios.get(`/api/v1/superpdp/syncs/${s}`);
        S.value = "", d.value = t.data;
      } catch (t) {
        $.value = F(t);
      }
    }
    async function Pe() {
      if (!d.value) return;
      const s = d.value.id;
      await D(`refresh-${s}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s}/refresh`);
        S.value = "", d.value = t.data, await Promise.all([R(), C(!1)]);
      }, (t) => {
        S.value = t;
      });
    }
    async function se(s, t) {
      try {
        const v = await window.axios.get(`/api/v1/superpdp/syncs/${s}/artifacts/${t}`, { responseType: "blob" }), n = v.headers["content-disposition"] || "", u = n.match(/filename\*=UTF-8''([^;]+)/i)?.[1], z = n.match(/filename="?([^";]+)"?/i)?.[1], Ne = u ? decodeURIComponent(u) : z || `superpdp-${s}-${t}`, _e = URL.createObjectURL(v.data), G = document.createElement("a");
        G.href = _e, G.download = Ne, document.body.appendChild(G), G.click(), G.remove(), URL.revokeObjectURL(_e);
      } catch (v) {
        d.value ? S.value = F(v) : $.value = F(v);
      }
    }
    async function D(s, t, v) {
      ee[s] = !0;
      try {
        await t();
      } catch (n) {
        v(F(n));
      } finally {
        delete ee[s];
      }
    }
    function ce() {
      d.value = null, S.value = "";
    }
    function Ee() {
      Object.keys(y).forEach((s) => {
        delete y[s];
      });
    }
    function c(s) {
      return !!ee[s];
    }
    function xe(s) {
      return s && ["ready_to_submit", "submission_failed"].includes(s.status) && !ve(s);
    }
    function ve(s) {
      return !!(s?.superpdp_invoice_id || s?.submitted_at);
    }
    function me(s) {
      return s && ["incoming_staged", "imported"].includes(s.status);
    }
    function Y(s) {
      return s ? "Enabled" : "Disabled";
    }
    function Ie(s) {
      return s ? "Configured" : "Missing";
    }
    function U(s) {
      return s ? String(s).replaceAll("_", " ").replace(/\b\w/g, (t) => t.toUpperCase()) : "—";
    }
    function le(s) {
      return s ? s.last_error || String(s.status).includes("failed") || s.status === "import_blocked" ? "spdp-status-danger" : ["submitted", "imported", "incoming_staged", "ready_to_submit"].includes(s.status) ? "spdp-status-ok" : "spdp-status-neutral" : "spdp-status-neutral";
    }
    function V(s) {
      return s ? new Intl.DateTimeFormat(void 0, { dateStyle: "medium", timeStyle: "short" }).format(new Date(s)) : "—";
    }
    function oe(s) {
      if (!s) return "—";
      const t = new Date(String(s).length === 10 ? `${s}T12:00:00` : s);
      return new Intl.DateTimeFormat(void 0, { dateStyle: "medium" }).format(t);
    }
    function Re(s, t = "EUR") {
      if (s == null) return "—";
      try {
        return new Intl.NumberFormat(void 0, { style: "currency", currency: t || "EUR" }).format(Number(s) / 100);
      } catch {
        return `${(Number(s) / 100).toFixed(2)} ${t || ""}`;
      }
    }
    function De(s) {
      return s.total === null || s.total === void 0 ? "Amount available after receipt" : `${s.total} ${s.currency || ""}`;
    }
    function Ue(s) {
      return s?.total_with_vat === void 0 ? "—" : `${s.total_with_vat} ${s.currency_code || ""}`;
    }
    function Ve(s) {
      return s?.available ? s.passed ? `Passed ${V(s.validated_at)}` : `Failed ${V(s.validated_at)}` : "Not run";
    }
    function F(s) {
      const t = s.response?.data, v = t?.message || s.message || "Unexpected request failure.", n = Array.isArray(t?.issues) ? t.issues.map((u) => u?.message || u).filter(Boolean) : [];
      return n.length ? `${v} ${n.join(" ")}` : v;
    }
    return Mn(async () => {
      await Promise.all([C(!1), R()]);
    }), (s, t) => {
      const v = Me("router-link");
      return o(), i("div", Te, [
        e("section", Be, [
          e("div", null, [
            t[13] || (t[13] = e("p", { class: "spdp-kicker" }, "French electronic invoicing", -1)),
            t[14] || (t[14] = e("h2", null, "SUPER PDP", -1)),
            e("p", null, [
              t[11] || (t[11] = b(" Manual invoice exchange for ", -1)),
              e("strong", null, l(_.value?.company?.name || "the selected company"), 1),
              t[12] || (t[12] = b(". ", -1))
            ])
          ]),
          e("div", Oe, [
            e("button", {
              class: "spdp-button spdp-button-secondary",
              disabled: B.value,
              onClick: t[0] || (t[0] = (n) => re(!1))
            }, " Refresh ", 8, qe),
            e("button", {
              class: "spdp-button",
              disabled: B.value,
              onClick: t[1] || (t[1] = (n) => re(!0))
            }, l(Q.value ? "Checking…" : "Check connection"), 9, je)
          ])
        ]),
        H.value ? (o(), i("div", Xe, [
          t[15] || (t[15] = e("strong", null, "SUPER PDP unavailable.", -1)),
          b(" " + l(H.value), 1)
        ])) : a("", !0),
        _.value && !m.value.local?.migrated ? (o(), i("div", ze, " The SUPER PDP database migration is pending. Run the module migration before using invoice operations. ")) : a("", !0),
        _.value && !r.value.invoiceshelf_company_configured ? (o(), i("div", Ge, [...t[16] || (t[16] = [
          b(" The InvoiceShelf company scope is not configured. Set ", -1),
          e("code", null, "SUPERPDP_INVOICESHELF_COMPANY_ID", -1),
          b(" first. ", -1)
        ])])) : _.value && !r.value.selected_company_matches_configuration ? (o(), i("div", He, " Switch to the InvoiceShelf company configured for SUPER PDP. ")) : a("", !0),
        _.value && !r.value.french_legal_notes_configured ? (o(), i("div", Je, " French recovery-cost, late-payment, and early-payment-discount notes are not configured. Invoice checks will remain blocked until the three server-side notes are set. ")) : a("", !0),
        _.value && !r.value.enabled ? (o(), i("div", Ye, [...t[17] || (t[17] = [
          e("strong", null, "Manual processing is paused.", -1),
          b(" Connection checks remain available, but send and receive actions require ", -1),
          e("code", null, "SUPERPDP_ENABLED=true", -1),
          b(". Scheduling can remain disabled. ", -1)
        ])])) : a("", !0),
        _.value ? (o(), i("div", Ke, [
          e("section", Qe, [
            e("article", We, [
              e("div", Ze, [
                t[18] || (t[18] = e("h3", null, "Connection", -1)),
                e("span", {
                  class: N(["spdp-badge", ue.value.className])
                }, l(ue.value.label), 3)
              ]),
              e("dl", et, [
                e("div", null, [
                  t[19] || (t[19] = e("dt", null, "Credentials", -1)),
                  e("dd", null, l(Ie(r.value.credentials_configured)), 1)
                ]),
                e("div", null, [
                  t[20] || (t[20] = e("dt", null, "Endpoint", -1)),
                  e("dd", {
                    class: "spdp-truncate",
                    title: r.value.base_url
                  }, l(r.value.base_url), 9, tt)
                ]),
                m.value.remote ? (o(), i("div", nt, [
                  t[21] || (t[21] = e("dt", null, "Environment", -1)),
                  e("dd", null, l(m.value.remote.company?.env || "Unknown"), 1)
                ])) : a("", !0),
                m.value.remote ? (o(), i("div", st, [
                  t[22] || (t[22] = e("dt", null, "Remote company", -1)),
                  e("dd", null, l(m.value.remote.company?.formal_name || "Unavailable"), 1)
                ])) : a("", !0),
                m.value.remote ? (o(), i("div", lt, [
                  t[23] || (t[23] = e("dt", null, "Verification", -1)),
                  e("dd", null, l(m.value.remote.company_verification_status || "Unknown"), 1)
                ])) : a("", !0)
              ]),
              m.value.remote?.error ? (o(), i("p", ot, l(m.value.remote.error), 1)) : a("", !0),
              t[24] || (t[24] = e("p", { class: "spdp-footnote" }, "Credentials stay on the server and are never returned to this screen.", -1))
            ]),
            e("article", it, [
              e("div", at, [
                t[25] || (t[25] = e("h3", null, "Processing controls", -1)),
                e("span", {
                  class: N(["spdp-badge", r.value.enabled ? "spdp-badge-ok" : "spdp-badge-muted"])
                }, l(r.value.enabled ? "Manual operations ready" : "Manual operations paused"), 3)
              ]),
              e("ul", dt, [
                e("li", null, [
                  t[26] || (t[26] = e("span", null, "Manual send / receive", -1)),
                  e("strong", null, l(Y(r.value.enabled)), 1)
                ]),
                e("li", null, [
                  t[27] || (t[27] = e("span", null, "Scheduled processing", -1)),
                  e("strong", null, l(Y(r.value.automation_enabled)), 1)
                ]),
                e("li", null, [
                  t[28] || (t[28] = e("span", null, "Automatic submission", -1)),
                  e("strong", null, l(Y(r.value.auto_submit)), 1)
                ]),
                e("li", null, [
                  t[29] || (t[29] = e("span", null, "Automatic Expense import", -1)),
                  e("strong", null, l(Y(r.value.incoming_auto_import)), 1)
                ]),
                e("li", null, [
                  t[30] || (t[30] = e("span", null, "Selected company scope", -1)),
                  e("strong", null, l(fe.value), 1)
                ]),
                e("li", null, [
                  t[31] || (t[31] = e("span", null, "Outgoing format", -1)),
                  e("strong", null, l(r.value.outgoing_format || "cii"), 1)
                ]),
                e("li", null, [
                  t[32] || (t[32] = e("span", null, "Default billing framework", -1)),
                  e("strong", null, l(r.value.business_process_type || "Not configured"), 1)
                ])
              ]),
              t[33] || (t[33] = e("p", { class: "spdp-footnote" }, "Manual actions do not require the Laravel scheduler. Every submission remains explicit.", -1))
            ])
          ]),
          e("section", ut, [
            e("div", rt, [
              t[38] || (t[38] = e("div", null, [
                e("h3", null, "Send an InvoiceShelf invoice"),
                e("p", null, "Check invoice data and the live recipient directory, prepare and validate, review, then submit explicitly. Factur-X keeps the InvoiceShelf PDF design.")
              ], -1)),
              e("div", pt, [
                e("label", ct, [
                  t[35] || (t[35] = e("span", null, "Billing framework", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[2] || (t[2] = (n) => x.value = n),
                    onChange: Ee
                  }, [...t[34] || (t[34] = [
                    e("option", { value: "" }, "Choose…", -1),
                    e("option", { value: "S1" }, "Services (S1)", -1),
                    e("option", { value: "B1" }, "Goods (B1)", -1),
                    e("option", { value: "M1" }, "Mixed (M1)", -1)
                  ])], 544), [
                    [M, x.value]
                  ])
                ]),
                e("label", vt, [
                  t[37] || (t[37] = e("span", null, "Artifact format", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[3] || (t[3] = (n) => q.value = n)
                  }, [...t[36] || (t[36] = [
                    e("option", { value: "cii" }, "CII XML", -1),
                    e("option", { value: "ubl" }, "UBL XML", -1),
                    e("option", { value: "factur-x" }, "Factur-X PDF — preserve InvoiceShelf design", -1)
                  ])], 512), [
                    [M, q.value]
                  ])
                ])
              ])
            ]),
            $.value ? (o(), i("div", mt, l($.value), 1)) : a("", !0),
            e("div", _t, [
              e("table", yt, [
                t[44] || (t[44] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Invoice"),
                    e("th", null, "Customer"),
                    e("th", null, "Total"),
                    e("th", null, "SUPER PDP"),
                    e("th", null, "Actions")
                  ])
                ], -1)),
                e("tbody", null, [
                  (o(!0), i(f, null, g(h.outgoing, (n) => (o(), i("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      Le(v, {
                        to: `/admin/invoices/${n.id}/view`
                      }, {
                        default: K(() => [
                          b(l(n.invoice_number), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"]),
                      e("small", null, l(oe(n.invoice_date)) + " · " + l(U(n.status)), 1)
                    ]),
                    e("td", null, l(n.customer || "—"), 1),
                    e("td", null, l(Re(n.total, n.currency)), 1),
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-status", le(n.sync)])
                      }, l(n.sync ? U(n.sync.status) : "Not prepared"), 3),
                      n.sync?.remote_status ? (o(), i("small", bt, l(n.sync.remote_status), 1)) : a("", !0),
                      n.sync?.last_error ? (o(), i("small", gt, l(n.sync.last_error), 1)) : a("", !0)
                    ]),
                    e("td", null, [
                      e("div", ft, [
                        e("button", {
                          class: "spdp-link-button",
                          disabled: c(`check-${n.id}`),
                          onClick: (u) => ke(n)
                        }, l(c(`check-${n.id}`) ? "Checking…" : "Check invoice"), 9, kt),
                        e("button", {
                          class: "spdp-link-button",
                          disabled: !ae.value || !x.value || c(`prepare-${n.id}`) || ve(n.sync),
                          onClick: (u) => he(n)
                        }, l(c(`prepare-${n.id}`) ? "Preparing…" : "Prepare & validate"), 9, ht),
                        n.sync ? (o(), i("button", {
                          key: 0,
                          class: "spdp-link-button",
                          onClick: (u) => ne(n.sync.id)
                        }, "Evidence", 8, wt)) : a("", !0),
                        xe(n.sync) ? (o(), i("button", {
                          key: 1,
                          class: "spdp-link-button spdp-link-danger",
                          onClick: (u) => we(n)
                        }, "Send", 8, St)) : a("", !0)
                      ]),
                      y[n.id] ? (o(), i("div", {
                        key: 0,
                        class: N(["spdp-check-result", y[n.id].valid ? "spdp-check-ok" : "spdp-check-bad"])
                      }, [
                        e("strong", null, l(y[n.id].valid ? "Ready for EN16931" : `${y[n.id].issues.length} issue(s)`), 1),
                        y[n.id].recipient_directory?.selected ? (o(), i("small", $t, " Recipient: " + l(y[n.id].recipient_directory.selected), 1)) : a("", !0),
                        y[n.id].recipient_directory?.entries?.length > 1 ? (o(), i("label", Ct, [
                          t[40] || (t[40] = e("span", null, "Recipient address", -1)),
                          P(e("select", {
                            "onUpdate:modelValue": (u) => j[n.id] = u
                          }, [
                            t[39] || (t[39] = e("option", { value: "" }, "Choose…", -1)),
                            (o(!0), i(f, null, g(y[n.id].recipient_directory.entries, (u) => (o(), i("option", {
                              key: u,
                              value: u
                            }, l(u), 9, Et))), 128))
                          ], 8, Pt), [
                            [M, j[n.id]]
                          ]),
                          t[41] || (t[41] = e("small", null, "After choosing, check the invoice again.", -1))
                        ])) : a("", !0),
                        y[n.id].valid ? a("", !0) : (o(), i("ul", xt, [
                          (o(!0), i(f, null, g(y[n.id].issues, (u) => (o(), i("li", {
                            key: `${u.path}-${u.message}`
                          }, l(u.message), 1))), 128))
                        ]))
                      ], 2)) : a("", !0)
                    ])
                  ]))), 128)),
                  !O.value && h.outgoing.length === 0 ? (o(), i("tr", It, [...t[42] || (t[42] = [
                    e("td", {
                      colspan: "5",
                      class: "spdp-empty"
                    }, "No sent, viewed, or completed InvoiceShelf invoices are available.", -1)
                  ])])) : a("", !0),
                  O.value ? (o(), i("tr", Rt, [...t[43] || (t[43] = [
                    e("td", {
                      colspan: "5",
                      class: "spdp-empty"
                    }, "Loading InvoiceShelf invoices…", -1)
                  ])])) : a("", !0)
                ])
              ])
            ])
          ]),
          e("section", Dt, [
            e("div", Ut, [
              t[45] || (t[45] = e("div", null, [
                e("h3", null, "Receive supplier invoices"),
                e("p", null, "Check the newest incoming invoices, receive selected documents, then import deliberately as Expenses.")
              ], -1)),
              e("button", {
                class: "spdp-button",
                disabled: !ae.value || c("incoming-preview"),
                onClick: pe
              }, l(c("incoming-preview") ? "Checking…" : "Check for incoming"), 9, Vt)
            ]),
            Z.value ? (o(), i("div", Nt, " Last checked " + l(V(Z.value)) + ". Discovery does not create Expenses or advance the scheduler cursor. ", 1)) : a("", !0),
            L.value ? (o(), i("div", Mt, l(L.value), 1)) : a("", !0),
            W.value.length ? (o(), i("div", Lt, [
              t[47] || (t[47] = e("h4", null, "Available at SUPER PDP", -1)),
              e("div", At, [
                e("table", Ft, [
                  t[46] || (t[46] = e("thead", null, [
                    e("tr", null, [
                      e("th", null, "Remote invoice"),
                      e("th", null, "Supplier"),
                      e("th", null, "Status"),
                      e("th", null, "Action")
                    ])
                  ], -1)),
                  e("tbody", null, [
                    (o(!0), i(f, null, g(W.value, (n) => (o(), i("tr", {
                      key: n.id
                    }, [
                      e("td", null, [
                        e("strong", null, l(n.invoice_number || `Remote #${n.id}`), 1),
                        e("small", null, l(oe(n.issue_date)) + " · " + l(De(n)), 1)
                      ]),
                      e("td", null, l(n.seller || "Available after receipt"), 1),
                      e("td", null, l(n.sync ? U(n.sync.status) : n.remote_status || "Discovered"), 1),
                      e("td", null, [
                        e("button", {
                          class: "spdp-link-button",
                          disabled: c(`receive-${n.id}`) || me(n.sync),
                          onClick: (u) => $e(n)
                        }, l(c(`receive-${n.id}`) ? "Receiving…" : me(n.sync) ? "Received" : "Receive documents"), 9, Tt)
                      ])
                    ]))), 128))
                  ])
                ])
              ])
            ])) : a("", !0),
            e("div", Bt, [
              t[52] || (t[52] = e("h4", null, "Received invoice inbox", -1)),
              e("div", Ot, [
                e("label", null, [
                  t[49] || (t[49] = e("span", null, "Expense category", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[4] || (t[4] = (n) => k.categoryId = n)
                  }, [
                    t[48] || (t[48] = e("option", { value: null }, "Select category", -1)),
                    (o(!0), i(f, null, g(h.import_options.categories, (n) => (o(), i("option", {
                      key: n.id,
                      value: n.id
                    }, l(n.name), 9, qt))), 128))
                  ], 512), [
                    [
                      M,
                      k.categoryId,
                      void 0,
                      { number: !0 }
                    ]
                  ])
                ]),
                e("label", null, [
                  t[51] || (t[51] = e("span", null, "Expense owner", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[5] || (t[5] = (n) => k.creatorId = n)
                  }, [
                    t[50] || (t[50] = e("option", { value: null }, "Select owner", -1)),
                    (o(!0), i(f, null, g(h.import_options.creators, (n) => (o(), i("option", {
                      key: n.id,
                      value: n.id
                    }, l(n.name), 9, jt))), 128))
                  ], 512), [
                    [
                      M,
                      k.creatorId,
                      void 0,
                      { number: !0 }
                    ]
                  ])
                ])
              ])
            ]),
            e("div", Xt, [
              e("table", zt, [
                t[54] || (t[54] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Invoice"),
                    e("th", null, "Supplier"),
                    e("th", null, "Local state"),
                    e("th", null, "Documents and import")
                  ])
                ], -1)),
                e("tbody", null, [
                  (o(!0), i(f, null, g(h.incoming, (n) => (o(), i("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      e("strong", null, l(n.invoice_number || `Remote #${n.superpdp_invoice_id}`), 1),
                      e("small", null, l(oe(n.summary?.issue_date)) + " · " + l(Ue(n.summary)), 1)
                    ]),
                    e("td", null, l(n.counterparty || "—"), 1),
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-status", le(n)])
                      }, l(U(n.status)), 3),
                      n.remote_status ? (o(), i("small", Gt, l(n.remote_status), 1)) : a("", !0),
                      n.last_error ? (o(), i("small", Ht, l(n.last_error), 1)) : a("", !0)
                    ]),
                    e("td", null, [
                      e("div", Jt, [
                        n.artifacts?.en16931?.available ? (o(), i("button", {
                          key: 0,
                          class: "spdp-link-button",
                          onClick: (u) => se(n.id, "en16931")
                        }, "EN16931 JSON", 8, Yt)) : a("", !0),
                        n.artifacts?.factur_x?.available ? (o(), i("button", {
                          key: 1,
                          class: "spdp-link-button",
                          onClick: (u) => se(n.id, "factur_x")
                        }, "Factur-X PDF", 8, Kt)) : a("", !0),
                        e("button", {
                          class: "spdp-link-button",
                          onClick: (u) => ne(n.id)
                        }, "Evidence", 8, Qt),
                        n.expense_id ? (o(), ie(v, {
                          key: 2,
                          to: `/admin/expenses/${n.expense_id}/edit`
                        }, {
                          default: K(() => [
                            b("Open Expense #" + l(n.expense_id), 1)
                          ]),
                          _: 2
                        }, 1032, ["to"])) : n.status === "incoming_staged" ? (o(), i("button", {
                          key: 3,
                          class: "spdp-link-button spdp-link-danger",
                          disabled: !de.value || c(`import-${n.id}`),
                          onClick: (u) => Ce(n)
                        }, l(c(`import-${n.id}`) ? "Importing…" : "Import as Expense"), 9, Wt)) : a("", !0)
                      ])
                    ])
                  ]))), 128)),
                  !O.value && h.incoming.length === 0 ? (o(), i("tr", Zt, [...t[53] || (t[53] = [
                    e("td", {
                      colspan: "4",
                      class: "spdp-empty"
                    }, "No incoming documents have been received yet. Use “Check for incoming”.", -1)
                  ])])) : a("", !0)
                ])
              ])
            ])
          ]),
          e("section", en, [
            e("div", tn, [
              e("div", null, [
                t[55] || (t[55] = e("h3", null, "Recent exchange activity", -1)),
                e("p", null, l(J.value.total) + " matching synchronization record" + l(J.value.total === 1 ? "" : "s"), 1)
              ]),
              e("div", nn, [
                e("label", null, [
                  t[57] || (t[57] = e("span", null, "Direction", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[6] || (t[6] = (n) => A.direction = n),
                    onChange: t[7] || (t[7] = (n) => C(!1))
                  }, [...t[56] || (t[56] = [
                    e("option", { value: "" }, "All", -1),
                    e("option", { value: "out" }, "Outgoing", -1),
                    e("option", { value: "in" }, "Incoming", -1)
                  ])], 544), [
                    [M, A.direction]
                  ])
                ]),
                e("label", null, [
                  t[60] || (t[60] = e("span", null, "Status", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[8] || (t[8] = (n) => A.status = n),
                    onChange: t[9] || (t[9] = (n) => C(!1))
                  }, [
                    t[58] || (t[58] = e("option", { value: "" }, "All", -1)),
                    t[59] || (t[59] = e("option", { value: "failed" }, "Failures", -1)),
                    (o(!0), i(f, null, g(ge.value, (n) => (o(), i("option", {
                      key: n,
                      value: n
                    }, l(U(n)), 9, sn))), 128))
                  ], 544), [
                    [M, A.status]
                  ])
                ])
              ])
            ]),
            e("div", ln, [
              e("table", on, [
                t[62] || (t[62] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Direction"),
                    e("th", null, "InvoiceShelf"),
                    e("th", null, "Local state"),
                    e("th", null, "SUPER PDP state"),
                    e("th", null, "Last update"),
                    e("th")
                  ])
                ], -1)),
                e("tbody", null, [
                  (o(!0), i(f, null, g(J.value.rows, (n) => (o(), i("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-direction", `spdp-direction-${n.direction}`])
                      }, l(n.direction === "in" ? "Incoming" : "Outgoing"), 3)
                    ]),
                    e("td", null, [
                      n.invoice_id ? (o(), ie(v, {
                        key: 0,
                        to: `/admin/invoices/${n.invoice_id}/view`
                      }, {
                        default: K(() => [
                          b("Invoice #" + l(n.invoice_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : n.expense_id ? (o(), ie(v, {
                        key: 1,
                        to: `/admin/expenses/${n.expense_id}/edit`
                      }, {
                        default: K(() => [
                          b("Expense #" + l(n.expense_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : (o(), i("span", an, "Sync #" + l(n.id), 1)),
                      n.superpdp_invoice_id ? (o(), i("small", dn, "Remote #" + l(n.superpdp_invoice_id), 1)) : a("", !0)
                    ]),
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-status", le(n)])
                      }, l(U(n.status)), 3),
                      n.last_error ? (o(), i("small", un, l(n.last_error), 1)) : a("", !0)
                    ]),
                    e("td", null, l(n.remote_status || "—"), 1),
                    e("td", null, l(V(n.last_synced_at || n.updated_at)), 1),
                    e("td", null, [
                      e("button", {
                        class: "spdp-link-button",
                        onClick: (u) => ne(n.id)
                      }, "Evidence", 8, rn)
                    ])
                  ]))), 128)),
                  J.value.rows.length === 0 ? (o(), i("tr", pn, [...t[61] || (t[61] = [
                    e("td", {
                      colspan: "6",
                      class: "spdp-empty"
                    }, "No exchange activity has been recorded yet.", -1)
                  ])])) : a("", !0)
                ])
              ])
            ])
          ]),
          e("p", cn, "Updated " + l(V(_.value.generated_at)) + ". Scheduler and automatic actions remain server-controlled.", 1)
        ])) : B.value ? (o(), i("div", vn, "Loading SUPER PDP status…")) : a("", !0),
        w.value ? (o(), i("div", {
          key: 8,
          class: "spdp-modal-backdrop",
          role: "presentation",
          onClick: ye(te, ["self"])
        }, [
          e("section", mn, [
            e("h3", _n, "Submit " + l(w.value.invoice_number) + " to SUPER PDP?", 1),
            t[65] || (t[65] = e("p", null, "This is the actual electronic-invoice submission. It cannot be treated as a preview.", -1)),
            e("label", null, [
              e("span", null, [
                t[63] || (t[63] = b("Type ", -1)),
                e("strong", null, l(w.value.invoice_number), 1),
                t[64] || (t[64] = b(" to confirm", -1))
              ]),
              P(e("input", {
                "onUpdate:modelValue": t[10] || (t[10] = (n) => I.value = n),
                autocomplete: "off",
                placeholder: w.value.invoice_number
              }, null, 8, yn), [
                [Ae, I.value]
              ])
            ]),
            X.value ? (o(), i("div", bn, l(X.value), 1)) : a("", !0),
            e("div", gn, [
              e("button", {
                class: "spdp-button spdp-button-secondary",
                disabled: c(`submit-${w.value.sync.id}`),
                onClick: te
              }, "Cancel", 8, fn),
              e("button", {
                class: "spdp-button spdp-button-danger",
                disabled: I.value !== w.value.invoice_number || c(`submit-${w.value.sync.id}`),
                onClick: Se
              }, l(c(`submit-${w.value.sync.id}`) ? "Submitting…" : "Submit invoice"), 9, kn)
            ])
          ])
        ])) : a("", !0),
        d.value ? (o(), i("div", {
          key: 9,
          class: "spdp-modal-backdrop",
          role: "presentation",
          onClick: ye(ce, ["self"])
        }, [
          e("section", hn, [
            e("div", wn, [
              e("div", null, [
                t[66] || (t[66] = e("h3", { id: "spdp-evidence-title" }, "Exchange evidence", -1)),
                e("p", null, l(d.value.invoice_number || `Sync #${d.value.id}`), 1)
              ]),
              e("button", {
                class: "spdp-close",
                "aria-label": "Close",
                onClick: ce
              }, "×")
            ]),
            e("dl", Sn, [
              e("div", null, [
                t[67] || (t[67] = e("dt", null, "Local state", -1)),
                e("dd", null, l(U(d.value.status)), 1)
              ]),
              e("div", null, [
                t[68] || (t[68] = e("dt", null, "SUPER PDP state", -1)),
                e("dd", null, l(d.value.remote_status || "Not submitted / no event yet"), 1)
              ]),
              e("div", null, [
                t[69] || (t[69] = e("dt", null, "Remote invoice", -1)),
                e("dd", null, l(d.value.superpdp_invoice_id ? `#${d.value.superpdp_invoice_id}` : "Not submitted"), 1)
              ]),
              d.value.recipient_address ? (o(), i("div", $n, [
                t[70] || (t[70] = e("dt", null, "Recipient address", -1)),
                e("dd", null, l(d.value.recipient_address), 1)
              ])) : a("", !0),
              e("div", null, [
                t[71] || (t[71] = e("dt", null, "Submitted", -1)),
                e("dd", null, l(V(d.value.submitted_at)), 1)
              ]),
              d.value.submission?.provider_pre_check_bypassed ? (o(), i("div", Cn, [...t[72] || (t[72] = [
                e("dt", null, "Provider pre-check", -1),
                e("dd", null, "Bypassed after exact live-directory verification", -1)
              ])])) : a("", !0),
              e("div", null, [
                t[73] || (t[73] = e("dt", null, "Validation", -1)),
                e("dd", null, l(Ve(d.value.validation)), 1)
              ])
            ]),
            S.value ? (o(), i("div", Pn, l(S.value), 1)) : a("", !0),
            d.value.last_error ? (o(), i("div", En, l(d.value.last_error), 1)) : a("", !0),
            d.value.validation?.reports?.length ? (o(), i("div", xn, [
              (o(!0), i(f, null, g(d.value.validation.reports, (n, u) => (o(), i("article", {
                key: `${n.name}-${u}`
              }, [
                e("strong", null, l(n.name) + ": " + l(n.passed ? "Passed" : "Failed"), 1),
                n.messages.length ? (o(), i("ul", In, [
                  (o(!0), i(f, null, g(n.messages, (z) => (o(), i("li", { key: z }, l(z), 1))), 128))
                ])) : a("", !0)
              ]))), 128))
            ])) : a("", !0),
            e("div", Rn, [
              (o(!0), i(f, null, g(d.value.artifacts, (n, u) => P((o(), i("button", {
                key: u,
                class: "spdp-link-button",
                onClick: (z) => se(d.value.id, u)
              }, " Download " + l(n.format || u), 9, Dn)), [
                [Fe, n.available]
              ])), 128)),
              d.value.superpdp_invoice_id ? (o(), i("button", {
                key: 0,
                class: "spdp-link-button",
                disabled: c(`refresh-${d.value.id}`),
                onClick: Pe
              }, l(c(`refresh-${d.value.id}`) ? "Refreshing…" : "Refresh lifecycle"), 9, Un)) : a("", !0)
            ]),
            t[74] || (t[74] = e("h4", null, "Lifecycle events", -1)),
            d.value.events?.length ? (o(), i("ol", Vn, [
              (o(!0), i(f, null, g(d.value.events, (n) => (o(), i("li", {
                key: n.id
              }, [
                e("strong", null, l(n.status_code || "Event"), 1),
                e("span", null, l(V(n.occurred_at)), 1)
              ]))), 128))
            ])) : (o(), i("p", Nn, "No lifecycle event has been recorded yet."))
          ])
        ])) : a("", !0)
      ]);
    };
  }
};
window.InvoiceShelf.addMessages({
  en: {
    superpdp: {
      navigation: "SUPER PDP"
    }
  },
  fr: {
    superpdp: {
      navigation: "SUPER PDP"
    }
  }
});
window.InvoiceShelf.booting((be, _) => {
  _.addRoute("settings", {
    path: "superpdp",
    name: "superpdp.settings",
    component: Ln,
    meta: {
      isOwner: !0,
      requiresAuth: !0
    }
  });
});
