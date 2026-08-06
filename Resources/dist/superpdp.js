const e = window.Vue.createElementVNode, l = window.Vue.toDisplayString, b = window.Vue.createTextVNode, o = window.Vue.openBlock, a = window.Vue.createElementBlock, i = window.Vue.createCommentVNode, N = window.Vue.normalizeClass, F = window.Vue.vModelSelect, P = window.Vue.withDirectives, y = window.Vue.renderList, f = window.Vue.Fragment, Ne = window.Vue.resolveComponent, Y = window.Vue.withCtx, Me = window.Vue.createVNode, oe = window.Vue.createBlock, Le = window.Vue.vModelText, _e = window.Vue.withModifiers, Ae = window.Vue.vShow, Fe = { class: "spdp-page" }, Te = { class: "spdp-heading" }, Be = { class: "spdp-actions" }, Oe = ["disabled"], qe = ["disabled"], je = {
  key: 0,
  class: "spdp-alert spdp-alert-error",
  role: "alert"
}, ze = {
  key: 1,
  class: "spdp-alert spdp-alert-warning"
}, Xe = {
  key: 2,
  class: "spdp-alert spdp-alert-warning"
}, Ge = {
  key: 3,
  class: "spdp-alert spdp-alert-warning"
}, He = {
  key: 4,
  class: "spdp-alert spdp-alert-warning"
}, Je = {
  key: 5,
  class: "spdp-alert spdp-alert-info"
}, Ye = {
  key: 6,
  class: "spdp-stack"
}, Ke = { class: "spdp-grid spdp-grid-overview" }, Qe = { class: "spdp-card" }, We = { class: "spdp-card-heading" }, Ze = { class: "spdp-definition-list" }, et = ["title"], tt = { key: 0 }, nt = { key: 1 }, st = { key: 2 }, lt = {
  key: 0,
  class: "spdp-error-text"
}, ot = { class: "spdp-card" }, at = { class: "spdp-card-heading" }, it = { class: "spdp-gates" }, dt = { class: "spdp-card spdp-workflow-card" }, ut = { class: "spdp-card-heading spdp-section-heading" }, rt = { class: "spdp-workflow-options" }, pt = { class: "spdp-inline-field" }, ct = { class: "spdp-inline-field" }, vt = {
  key: 0,
  class: "spdp-inline-error"
}, mt = { class: "spdp-table-wrap" }, _t = { class: "spdp-table spdp-operation-table" }, bt = { key: 0 }, gt = {
  key: 1,
  class: "spdp-row-error"
}, yt = { class: "spdp-row-actions" }, ft = ["disabled", "onClick"], kt = ["disabled", "onClick"], ht = ["onClick"], wt = ["onClick"], St = { key: 0 }, $t = { key: 0 }, Ct = { key: 1 }, Pt = { class: "spdp-card spdp-workflow-card" }, Et = { class: "spdp-card-heading spdp-section-heading" }, xt = ["disabled"], It = {
  key: 0,
  class: "spdp-check-stamp"
}, Rt = {
  key: 1,
  class: "spdp-inline-error"
}, Dt = {
  key: 2,
  class: "spdp-incoming-preview"
}, Ut = { class: "spdp-table-wrap" }, Vt = { class: "spdp-table" }, Nt = ["disabled", "onClick"], Mt = { class: "spdp-inbox-heading" }, Lt = { class: "spdp-import-defaults" }, At = ["value"], Ft = ["value"], Tt = { class: "spdp-table-wrap" }, Bt = { class: "spdp-table spdp-operation-table" }, Ot = { key: 0 }, qt = {
  key: 1,
  class: "spdp-row-error"
}, jt = { class: "spdp-row-actions" }, zt = ["onClick"], Xt = ["onClick"], Gt = ["onClick"], Ht = ["disabled", "onClick"], Jt = { key: 0 }, Yt = { class: "spdp-card spdp-activity-card" }, Kt = { class: "spdp-card-heading spdp-activity-heading" }, Qt = { class: "spdp-filters" }, Wt = ["value"], Zt = { class: "spdp-table-wrap" }, en = { class: "spdp-table" }, tn = { key: 2 }, nn = { key: 3 }, sn = {
  key: 0,
  class: "spdp-row-error"
}, ln = ["onClick"], on = { key: 0 }, an = { class: "spdp-generated" }, dn = {
  key: 7,
  class: "spdp-loading",
  "aria-live": "polite"
}, un = {
  class: "spdp-modal",
  role: "dialog",
  "aria-modal": "true",
  "aria-labelledby": "spdp-submit-title"
}, rn = { id: "spdp-submit-title" }, pn = ["placeholder"], cn = {
  key: 0,
  class: "spdp-inline-error"
}, vn = { class: "spdp-modal-actions" }, mn = ["disabled"], _n = ["disabled"], bn = {
  class: "spdp-modal spdp-evidence-modal",
  role: "dialog",
  "aria-modal": "true",
  "aria-labelledby": "spdp-evidence-title"
}, gn = { class: "spdp-card-heading" }, yn = { class: "spdp-definition-list" }, fn = {
  key: 0,
  class: "spdp-inline-error"
}, kn = {
  key: 1,
  class: "spdp-inline-error"
}, hn = {
  key: 2,
  class: "spdp-validation-reports"
}, wn = { key: 0 }, Sn = { class: "spdp-row-actions spdp-evidence-actions" }, $n = ["onClick"], Cn = ["disabled"], Pn = {
  key: 3,
  class: "spdp-events"
}, En = {
  key: 4,
  class: "spdp-empty-panel"
}, E = window.Vue.computed, xn = window.Vue.onMounted, X = window.Vue.reactive, p = window.Vue.ref, In = {
  __name: "SuperPdpSettings",
  setup(be) {
    const _ = p(null), T = p(!0), K = p(!1), G = p(""), B = p(!0), S = p(""), M = p(""), Q = p([]), W = p(null), O = p(""), x = p(""), Z = X({}), $ = X({}), L = X({ direction: "", status: "" }), k = X({ outgoing: [], incoming: [], import_options: { categories: [], creators: [] } }), g = X({ categoryId: null, creatorId: null }), h = p(null), I = p(""), q = p(""), d = p(null), w = p(""), m = E(() => _.value?.health || { configuration: {}, local: {} }), r = E(() => m.value.configuration || {}), H = E(() => _.value?.activity || { total: 0, rows: [] }), ge = E(() => Object.keys(m.value.local?.by_status || {}).sort()), ae = E(() => !!(r.value.enabled && r.value.credentials_configured && r.value.selected_company_matches_configuration)), ie = E(() => !!(g.categoryId && g.creatorId && r.value.enabled)), de = E(() => r.value.credentials_configured ? m.value.remote ? m.value.remote.reachable ? { label: m.value.remote.company?.env === "production" ? "Production connected" : "Sandbox connected", className: "spdp-badge-ok" } : { label: "Unreachable", className: "spdp-badge-danger" } : { label: "Not checked", className: "spdp-badge-muted" } : { label: "Not configured", className: "spdp-badge-warning" }), ye = E(() => r.value.invoiceshelf_company_configured ? r.value.selected_company_matches_configuration ? "Matched" : "Different company" : "Missing");
    async function ue(s) {
      await Promise.all([C(s), R()]);
    }
    async function C(s) {
      T.value = !0, K.value = s, G.value = "";
      try {
        const t = await window.axios.get("/api/v1/superpdp/dashboard", {
          params: { remote: s ? 1 : 0, direction: L.direction || void 0, status: L.status || void 0 }
        });
        _.value = t.data, O.value || (O.value = t.data?.health?.configuration?.outgoing_format || "cii"), x.value || (x.value = t.data?.health?.configuration?.business_process_type || "");
      } catch (t) {
        G.value = A(t);
      } finally {
        T.value = !1, K.value = !1;
      }
    }
    async function R() {
      B.value = !0, S.value = "";
      try {
        const s = await window.axios.get("/api/v1/superpdp/manual");
        Object.assign(k, s.data), !g.categoryId && k.import_options.categories.length === 1 && (g.categoryId = k.import_options.categories[0].id), !g.creatorId && k.import_options.creators.length === 1 && (g.creatorId = k.import_options.creators[0].id);
      } catch (s) {
        S.value = A(s);
      } finally {
        B.value = !1;
      }
    }
    async function fe(s) {
      await D(`check-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/outgoing/${s.id}/check`, {
          business_process_type: x.value || null
        });
        $[s.id] = t.data;
      }, (t) => {
        S.value = t;
      });
    }
    async function ke(s) {
      window.confirm(`Transmit ${s.invoice_number} to SUPER PDP for conversion and validation? This does not submit it.`) && await D(`prepare-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/outgoing/${s.id}/prepare`, {
          format: O.value,
          business_process_type: x.value || null
        });
        w.value = "", d.value = t.data, await Promise.all([R(), C(!1)]);
      }, (t) => {
        S.value = t;
      });
    }
    function he(s) {
      h.value = s, I.value = "", q.value = "";
    }
    function ee() {
      h.value = null, I.value = "", q.value = "";
    }
    async function we() {
      const s = h.value;
      !s || I.value !== s.invoice_number || await D(`submit-${s.sync.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s.sync.id}/submit`, { confirmation: I.value });
        w.value = "", d.value = t.data, ee(), await Promise.all([R(), C(!1)]);
      }, (t) => {
        q.value = t;
      });
    }
    async function re() {
      M.value = "", await D("incoming-preview", async () => {
        const s = await window.axios.get("/api/v1/superpdp/incoming/preview");
        Q.value = s.data.rows, W.value = s.data.checked_at;
      }, (s) => {
        M.value = s;
      });
    }
    async function Se(s) {
      window.confirm(`Receive and store the documents for SUPER PDP invoice #${s.id}? This does not create an Expense.`) && await D(`receive-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/incoming/${s.id}/receive`);
        w.value = "", d.value = t.data, await Promise.all([R(), re(), C(!1)]);
      }, (t) => {
        M.value = t;
      });
    }
    async function $e(s) {
      ie.value && window.confirm(`Create one InvoiceShelf Expense from ${s.invoice_number || `remote invoice #${s.superpdp_invoice_id}`}?`) && await D(`import-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s.id}/import`, {
          expense_category_id: g.categoryId,
          creator_id: g.creatorId
        });
        w.value = "", d.value = t.data, await Promise.all([R(), C(!1)]);
      }, (t) => {
        M.value = t;
      });
    }
    async function te(s) {
      S.value = "";
      try {
        const t = await window.axios.get(`/api/v1/superpdp/syncs/${s}`);
        w.value = "", d.value = t.data;
      } catch (t) {
        S.value = A(t);
      }
    }
    async function Ce() {
      if (!d.value) return;
      const s = d.value.id;
      await D(`refresh-${s}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s}/refresh`);
        w.value = "", d.value = t.data, await Promise.all([R(), C(!1)]);
      }, (t) => {
        w.value = t;
      });
    }
    async function ne(s, t) {
      try {
        const v = await window.axios.get(`/api/v1/superpdp/syncs/${s}/artifacts/${t}`, { responseType: "blob" }), n = v.headers["content-disposition"] || "", u = n.match(/filename\*=UTF-8''([^;]+)/i)?.[1], j = n.match(/filename="?([^";]+)"?/i)?.[1], Ve = u ? decodeURIComponent(u) : j || `superpdp-${s}-${t}`, me = URL.createObjectURL(v.data), z = document.createElement("a");
        z.href = me, z.download = Ve, document.body.appendChild(z), z.click(), z.remove(), URL.revokeObjectURL(me);
      } catch (v) {
        d.value ? w.value = A(v) : S.value = A(v);
      }
    }
    async function D(s, t, v) {
      Z[s] = !0;
      try {
        await t();
      } catch (n) {
        v(A(n));
      } finally {
        delete Z[s];
      }
    }
    function pe() {
      d.value = null, w.value = "";
    }
    function Pe() {
      Object.keys($).forEach((s) => {
        delete $[s];
      });
    }
    function c(s) {
      return !!Z[s];
    }
    function Ee(s) {
      return s && ["ready_to_submit", "submission_failed"].includes(s.status) && !ce(s);
    }
    function ce(s) {
      return !!(s?.superpdp_invoice_id || s?.submitted_at);
    }
    function ve(s) {
      return s && ["incoming_staged", "imported"].includes(s.status);
    }
    function J(s) {
      return s ? "Enabled" : "Disabled";
    }
    function xe(s) {
      return s ? "Configured" : "Missing";
    }
    function U(s) {
      return s ? String(s).replaceAll("_", " ").replace(/\b\w/g, (t) => t.toUpperCase()) : "—";
    }
    function se(s) {
      return s ? s.last_error || String(s.status).includes("failed") || s.status === "import_blocked" ? "spdp-status-danger" : ["submitted", "imported", "incoming_staged", "ready_to_submit"].includes(s.status) ? "spdp-status-ok" : "spdp-status-neutral" : "spdp-status-neutral";
    }
    function V(s) {
      return s ? new Intl.DateTimeFormat(void 0, { dateStyle: "medium", timeStyle: "short" }).format(new Date(s)) : "—";
    }
    function le(s) {
      if (!s) return "—";
      const t = new Date(String(s).length === 10 ? `${s}T12:00:00` : s);
      return new Intl.DateTimeFormat(void 0, { dateStyle: "medium" }).format(t);
    }
    function Ie(s, t = "EUR") {
      if (s == null) return "—";
      try {
        return new Intl.NumberFormat(void 0, { style: "currency", currency: t || "EUR" }).format(Number(s) / 100);
      } catch {
        return `${(Number(s) / 100).toFixed(2)} ${t || ""}`;
      }
    }
    function Re(s) {
      return s.total === null || s.total === void 0 ? "Amount available after receipt" : `${s.total} ${s.currency || ""}`;
    }
    function De(s) {
      return s?.total_with_vat === void 0 ? "—" : `${s.total_with_vat} ${s.currency_code || ""}`;
    }
    function Ue(s) {
      return s?.available ? s.passed ? `Passed ${V(s.validated_at)}` : `Failed ${V(s.validated_at)}` : "Not run";
    }
    function A(s) {
      const t = s.response?.data, v = t?.message || s.message || "Unexpected request failure.", n = Array.isArray(t?.issues) ? t.issues.map((u) => u?.message || u).filter(Boolean) : [];
      return n.length ? `${v} ${n.join(" ")}` : v;
    }
    return xn(async () => {
      await Promise.all([C(!1), R()]);
    }), (s, t) => {
      const v = Ne("router-link");
      return o(), a("div", Fe, [
        e("section", Te, [
          e("div", null, [
            t[13] || (t[13] = e("p", { class: "spdp-kicker" }, "French electronic invoicing", -1)),
            t[14] || (t[14] = e("h2", null, "SUPER PDP", -1)),
            e("p", null, [
              t[11] || (t[11] = b(" Manual invoice exchange for ", -1)),
              e("strong", null, l(_.value?.company?.name || "the selected company"), 1),
              t[12] || (t[12] = b(". ", -1))
            ])
          ]),
          e("div", Be, [
            e("button", {
              class: "spdp-button spdp-button-secondary",
              disabled: T.value,
              onClick: t[0] || (t[0] = (n) => ue(!1))
            }, " Refresh ", 8, Oe),
            e("button", {
              class: "spdp-button",
              disabled: T.value,
              onClick: t[1] || (t[1] = (n) => ue(!0))
            }, l(K.value ? "Checking…" : "Check connection"), 9, qe)
          ])
        ]),
        G.value ? (o(), a("div", je, [
          t[15] || (t[15] = e("strong", null, "SUPER PDP unavailable.", -1)),
          b(" " + l(G.value), 1)
        ])) : i("", !0),
        _.value && !m.value.local?.migrated ? (o(), a("div", ze, " The SUPER PDP database migration is pending. Run the module migration before using invoice operations. ")) : i("", !0),
        _.value && !r.value.invoiceshelf_company_configured ? (o(), a("div", Xe, [...t[16] || (t[16] = [
          b(" The InvoiceShelf company scope is not configured. Set ", -1),
          e("code", null, "SUPERPDP_INVOICESHELF_COMPANY_ID", -1),
          b(" first. ", -1)
        ])])) : _.value && !r.value.selected_company_matches_configuration ? (o(), a("div", Ge, " Switch to the InvoiceShelf company configured for SUPER PDP. ")) : i("", !0),
        _.value && !r.value.french_legal_notes_configured ? (o(), a("div", He, " French recovery-cost, late-payment, and early-payment-discount notes are not configured. Invoice checks will remain blocked until the three server-side notes are set. ")) : i("", !0),
        _.value && !r.value.enabled ? (o(), a("div", Je, [...t[17] || (t[17] = [
          e("strong", null, "Manual processing is paused.", -1),
          b(" Connection checks remain available, but send and receive actions require ", -1),
          e("code", null, "SUPERPDP_ENABLED=true", -1),
          b(". Scheduling can remain disabled. ", -1)
        ])])) : i("", !0),
        _.value ? (o(), a("div", Ye, [
          e("section", Ke, [
            e("article", Qe, [
              e("div", We, [
                t[18] || (t[18] = e("h3", null, "Connection", -1)),
                e("span", {
                  class: N(["spdp-badge", de.value.className])
                }, l(de.value.label), 3)
              ]),
              e("dl", Ze, [
                e("div", null, [
                  t[19] || (t[19] = e("dt", null, "Credentials", -1)),
                  e("dd", null, l(xe(r.value.credentials_configured)), 1)
                ]),
                e("div", null, [
                  t[20] || (t[20] = e("dt", null, "Endpoint", -1)),
                  e("dd", {
                    class: "spdp-truncate",
                    title: r.value.base_url
                  }, l(r.value.base_url), 9, et)
                ]),
                m.value.remote ? (o(), a("div", tt, [
                  t[21] || (t[21] = e("dt", null, "Environment", -1)),
                  e("dd", null, l(m.value.remote.company?.env || "Unknown"), 1)
                ])) : i("", !0),
                m.value.remote ? (o(), a("div", nt, [
                  t[22] || (t[22] = e("dt", null, "Remote company", -1)),
                  e("dd", null, l(m.value.remote.company?.formal_name || "Unavailable"), 1)
                ])) : i("", !0),
                m.value.remote ? (o(), a("div", st, [
                  t[23] || (t[23] = e("dt", null, "Verification", -1)),
                  e("dd", null, l(m.value.remote.company_verification_status || "Unknown"), 1)
                ])) : i("", !0)
              ]),
              m.value.remote?.error ? (o(), a("p", lt, l(m.value.remote.error), 1)) : i("", !0),
              t[24] || (t[24] = e("p", { class: "spdp-footnote" }, "Credentials stay on the server and are never returned to this screen.", -1))
            ]),
            e("article", ot, [
              e("div", at, [
                t[25] || (t[25] = e("h3", null, "Processing controls", -1)),
                e("span", {
                  class: N(["spdp-badge", r.value.enabled ? "spdp-badge-ok" : "spdp-badge-muted"])
                }, l(r.value.enabled ? "Manual operations ready" : "Manual operations paused"), 3)
              ]),
              e("ul", it, [
                e("li", null, [
                  t[26] || (t[26] = e("span", null, "Manual send / receive", -1)),
                  e("strong", null, l(J(r.value.enabled)), 1)
                ]),
                e("li", null, [
                  t[27] || (t[27] = e("span", null, "Scheduled processing", -1)),
                  e("strong", null, l(J(r.value.automation_enabled)), 1)
                ]),
                e("li", null, [
                  t[28] || (t[28] = e("span", null, "Automatic submission", -1)),
                  e("strong", null, l(J(r.value.auto_submit)), 1)
                ]),
                e("li", null, [
                  t[29] || (t[29] = e("span", null, "Automatic Expense import", -1)),
                  e("strong", null, l(J(r.value.incoming_auto_import)), 1)
                ]),
                e("li", null, [
                  t[30] || (t[30] = e("span", null, "Selected company scope", -1)),
                  e("strong", null, l(ye.value), 1)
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
          e("section", dt, [
            e("div", ut, [
              t[38] || (t[38] = e("div", null, [
                e("h3", null, "Send an InvoiceShelf invoice"),
                e("p", null, "Check locally, prepare and validate with SUPER PDP, review the artifact, then submit explicitly.")
              ], -1)),
              e("div", rt, [
                e("label", pt, [
                  t[35] || (t[35] = e("span", null, "Billing framework", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[2] || (t[2] = (n) => x.value = n),
                    onChange: Pe
                  }, [...t[34] || (t[34] = [
                    e("option", { value: "" }, "Choose…", -1),
                    e("option", { value: "S1" }, "Services (S1)", -1),
                    e("option", { value: "B1" }, "Goods (B1)", -1),
                    e("option", { value: "M1" }, "Mixed (M1)", -1)
                  ])], 544), [
                    [F, x.value]
                  ])
                ]),
                e("label", ct, [
                  t[37] || (t[37] = e("span", null, "Artifact format", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[3] || (t[3] = (n) => O.value = n)
                  }, [...t[36] || (t[36] = [
                    e("option", { value: "cii" }, "CII XML", -1),
                    e("option", { value: "ubl" }, "UBL XML", -1),
                    e("option", { value: "factur-x" }, "Factur-X PDF", -1)
                  ])], 512), [
                    [F, O.value]
                  ])
                ])
              ])
            ]),
            S.value ? (o(), a("div", vt, l(S.value), 1)) : i("", !0),
            e("div", mt, [
              e("table", _t, [
                t[41] || (t[41] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Invoice"),
                    e("th", null, "Customer"),
                    e("th", null, "Total"),
                    e("th", null, "SUPER PDP"),
                    e("th", null, "Actions")
                  ])
                ], -1)),
                e("tbody", null, [
                  (o(!0), a(f, null, y(k.outgoing, (n) => (o(), a("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      Me(v, {
                        to: `/admin/invoices/${n.id}/view`
                      }, {
                        default: Y(() => [
                          b(l(n.invoice_number), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"]),
                      e("small", null, l(le(n.invoice_date)) + " · " + l(U(n.status)), 1)
                    ]),
                    e("td", null, l(n.customer || "—"), 1),
                    e("td", null, l(Ie(n.total, n.currency)), 1),
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-status", se(n.sync)])
                      }, l(n.sync ? U(n.sync.status) : "Not prepared"), 3),
                      n.sync?.remote_status ? (o(), a("small", bt, l(n.sync.remote_status), 1)) : i("", !0),
                      n.sync?.last_error ? (o(), a("small", gt, l(n.sync.last_error), 1)) : i("", !0)
                    ]),
                    e("td", null, [
                      e("div", yt, [
                        e("button", {
                          class: "spdp-link-button",
                          disabled: c(`check-${n.id}`),
                          onClick: (u) => fe(n)
                        }, l(c(`check-${n.id}`) ? "Checking…" : "Check invoice"), 9, ft),
                        e("button", {
                          class: "spdp-link-button",
                          disabled: !ae.value || !x.value || c(`prepare-${n.id}`) || ce(n.sync),
                          onClick: (u) => ke(n)
                        }, l(c(`prepare-${n.id}`) ? "Preparing…" : "Prepare & validate"), 9, kt),
                        n.sync ? (o(), a("button", {
                          key: 0,
                          class: "spdp-link-button",
                          onClick: (u) => te(n.sync.id)
                        }, "Evidence", 8, ht)) : i("", !0),
                        Ee(n.sync) ? (o(), a("button", {
                          key: 1,
                          class: "spdp-link-button spdp-link-danger",
                          onClick: (u) => he(n)
                        }, "Send", 8, wt)) : i("", !0)
                      ]),
                      $[n.id] ? (o(), a("div", {
                        key: 0,
                        class: N(["spdp-check-result", $[n.id].valid ? "spdp-check-ok" : "spdp-check-bad"])
                      }, [
                        e("strong", null, l($[n.id].valid ? "Ready for EN16931" : `${$[n.id].issues.length} issue(s)`), 1),
                        $[n.id].valid ? i("", !0) : (o(), a("ul", St, [
                          (o(!0), a(f, null, y($[n.id].issues, (u) => (o(), a("li", {
                            key: `${u.path}-${u.message}`
                          }, l(u.message), 1))), 128))
                        ]))
                      ], 2)) : i("", !0)
                    ])
                  ]))), 128)),
                  !B.value && k.outgoing.length === 0 ? (o(), a("tr", $t, [...t[39] || (t[39] = [
                    e("td", {
                      colspan: "5",
                      class: "spdp-empty"
                    }, "No sent, viewed, or completed InvoiceShelf invoices are available.", -1)
                  ])])) : i("", !0),
                  B.value ? (o(), a("tr", Ct, [...t[40] || (t[40] = [
                    e("td", {
                      colspan: "5",
                      class: "spdp-empty"
                    }, "Loading InvoiceShelf invoices…", -1)
                  ])])) : i("", !0)
                ])
              ])
            ])
          ]),
          e("section", Pt, [
            e("div", Et, [
              t[42] || (t[42] = e("div", null, [
                e("h3", null, "Receive supplier invoices"),
                e("p", null, "Check the newest incoming invoices, receive selected documents, then import deliberately as Expenses.")
              ], -1)),
              e("button", {
                class: "spdp-button",
                disabled: !ae.value || c("incoming-preview"),
                onClick: re
              }, l(c("incoming-preview") ? "Checking…" : "Check for incoming"), 9, xt)
            ]),
            W.value ? (o(), a("div", It, " Last checked " + l(V(W.value)) + ". Discovery does not create Expenses or advance the scheduler cursor. ", 1)) : i("", !0),
            M.value ? (o(), a("div", Rt, l(M.value), 1)) : i("", !0),
            Q.value.length ? (o(), a("div", Dt, [
              t[44] || (t[44] = e("h4", null, "Available at SUPER PDP", -1)),
              e("div", Ut, [
                e("table", Vt, [
                  t[43] || (t[43] = e("thead", null, [
                    e("tr", null, [
                      e("th", null, "Remote invoice"),
                      e("th", null, "Supplier"),
                      e("th", null, "Status"),
                      e("th", null, "Action")
                    ])
                  ], -1)),
                  e("tbody", null, [
                    (o(!0), a(f, null, y(Q.value, (n) => (o(), a("tr", {
                      key: n.id
                    }, [
                      e("td", null, [
                        e("strong", null, l(n.invoice_number || `Remote #${n.id}`), 1),
                        e("small", null, l(le(n.issue_date)) + " · " + l(Re(n)), 1)
                      ]),
                      e("td", null, l(n.seller || "Available after receipt"), 1),
                      e("td", null, l(n.sync ? U(n.sync.status) : n.remote_status || "Discovered"), 1),
                      e("td", null, [
                        e("button", {
                          class: "spdp-link-button",
                          disabled: c(`receive-${n.id}`) || ve(n.sync),
                          onClick: (u) => Se(n)
                        }, l(c(`receive-${n.id}`) ? "Receiving…" : ve(n.sync) ? "Received" : "Receive documents"), 9, Nt)
                      ])
                    ]))), 128))
                  ])
                ])
              ])
            ])) : i("", !0),
            e("div", Mt, [
              t[49] || (t[49] = e("h4", null, "Received invoice inbox", -1)),
              e("div", Lt, [
                e("label", null, [
                  t[46] || (t[46] = e("span", null, "Expense category", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[4] || (t[4] = (n) => g.categoryId = n)
                  }, [
                    t[45] || (t[45] = e("option", { value: null }, "Select category", -1)),
                    (o(!0), a(f, null, y(k.import_options.categories, (n) => (o(), a("option", {
                      key: n.id,
                      value: n.id
                    }, l(n.name), 9, At))), 128))
                  ], 512), [
                    [
                      F,
                      g.categoryId,
                      void 0,
                      { number: !0 }
                    ]
                  ])
                ]),
                e("label", null, [
                  t[48] || (t[48] = e("span", null, "Expense owner", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[5] || (t[5] = (n) => g.creatorId = n)
                  }, [
                    t[47] || (t[47] = e("option", { value: null }, "Select owner", -1)),
                    (o(!0), a(f, null, y(k.import_options.creators, (n) => (o(), a("option", {
                      key: n.id,
                      value: n.id
                    }, l(n.name), 9, Ft))), 128))
                  ], 512), [
                    [
                      F,
                      g.creatorId,
                      void 0,
                      { number: !0 }
                    ]
                  ])
                ])
              ])
            ]),
            e("div", Tt, [
              e("table", Bt, [
                t[51] || (t[51] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Invoice"),
                    e("th", null, "Supplier"),
                    e("th", null, "Local state"),
                    e("th", null, "Documents and import")
                  ])
                ], -1)),
                e("tbody", null, [
                  (o(!0), a(f, null, y(k.incoming, (n) => (o(), a("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      e("strong", null, l(n.invoice_number || `Remote #${n.superpdp_invoice_id}`), 1),
                      e("small", null, l(le(n.summary?.issue_date)) + " · " + l(De(n.summary)), 1)
                    ]),
                    e("td", null, l(n.counterparty || "—"), 1),
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-status", se(n)])
                      }, l(U(n.status)), 3),
                      n.remote_status ? (o(), a("small", Ot, l(n.remote_status), 1)) : i("", !0),
                      n.last_error ? (o(), a("small", qt, l(n.last_error), 1)) : i("", !0)
                    ]),
                    e("td", null, [
                      e("div", jt, [
                        n.artifacts?.en16931?.available ? (o(), a("button", {
                          key: 0,
                          class: "spdp-link-button",
                          onClick: (u) => ne(n.id, "en16931")
                        }, "EN16931 JSON", 8, zt)) : i("", !0),
                        n.artifacts?.factur_x?.available ? (o(), a("button", {
                          key: 1,
                          class: "spdp-link-button",
                          onClick: (u) => ne(n.id, "factur_x")
                        }, "Factur-X PDF", 8, Xt)) : i("", !0),
                        e("button", {
                          class: "spdp-link-button",
                          onClick: (u) => te(n.id)
                        }, "Evidence", 8, Gt),
                        n.expense_id ? (o(), oe(v, {
                          key: 2,
                          to: `/admin/expenses/${n.expense_id}/edit`
                        }, {
                          default: Y(() => [
                            b("Open Expense #" + l(n.expense_id), 1)
                          ]),
                          _: 2
                        }, 1032, ["to"])) : n.status === "incoming_staged" ? (o(), a("button", {
                          key: 3,
                          class: "spdp-link-button spdp-link-danger",
                          disabled: !ie.value || c(`import-${n.id}`),
                          onClick: (u) => $e(n)
                        }, l(c(`import-${n.id}`) ? "Importing…" : "Import as Expense"), 9, Ht)) : i("", !0)
                      ])
                    ])
                  ]))), 128)),
                  !B.value && k.incoming.length === 0 ? (o(), a("tr", Jt, [...t[50] || (t[50] = [
                    e("td", {
                      colspan: "4",
                      class: "spdp-empty"
                    }, "No incoming documents have been received yet. Use “Check for incoming”.", -1)
                  ])])) : i("", !0)
                ])
              ])
            ])
          ]),
          e("section", Yt, [
            e("div", Kt, [
              e("div", null, [
                t[52] || (t[52] = e("h3", null, "Recent exchange activity", -1)),
                e("p", null, l(H.value.total) + " matching synchronization record" + l(H.value.total === 1 ? "" : "s"), 1)
              ]),
              e("div", Qt, [
                e("label", null, [
                  t[54] || (t[54] = e("span", null, "Direction", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[6] || (t[6] = (n) => L.direction = n),
                    onChange: t[7] || (t[7] = (n) => C(!1))
                  }, [...t[53] || (t[53] = [
                    e("option", { value: "" }, "All", -1),
                    e("option", { value: "out" }, "Outgoing", -1),
                    e("option", { value: "in" }, "Incoming", -1)
                  ])], 544), [
                    [F, L.direction]
                  ])
                ]),
                e("label", null, [
                  t[57] || (t[57] = e("span", null, "Status", -1)),
                  P(e("select", {
                    "onUpdate:modelValue": t[8] || (t[8] = (n) => L.status = n),
                    onChange: t[9] || (t[9] = (n) => C(!1))
                  }, [
                    t[55] || (t[55] = e("option", { value: "" }, "All", -1)),
                    t[56] || (t[56] = e("option", { value: "failed" }, "Failures", -1)),
                    (o(!0), a(f, null, y(ge.value, (n) => (o(), a("option", {
                      key: n,
                      value: n
                    }, l(U(n)), 9, Wt))), 128))
                  ], 544), [
                    [F, L.status]
                  ])
                ])
              ])
            ]),
            e("div", Zt, [
              e("table", en, [
                t[59] || (t[59] = e("thead", null, [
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
                  (o(!0), a(f, null, y(H.value.rows, (n) => (o(), a("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-direction", `spdp-direction-${n.direction}`])
                      }, l(n.direction === "in" ? "Incoming" : "Outgoing"), 3)
                    ]),
                    e("td", null, [
                      n.invoice_id ? (o(), oe(v, {
                        key: 0,
                        to: `/admin/invoices/${n.invoice_id}/view`
                      }, {
                        default: Y(() => [
                          b("Invoice #" + l(n.invoice_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : n.expense_id ? (o(), oe(v, {
                        key: 1,
                        to: `/admin/expenses/${n.expense_id}/edit`
                      }, {
                        default: Y(() => [
                          b("Expense #" + l(n.expense_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : (o(), a("span", tn, "Sync #" + l(n.id), 1)),
                      n.superpdp_invoice_id ? (o(), a("small", nn, "Remote #" + l(n.superpdp_invoice_id), 1)) : i("", !0)
                    ]),
                    e("td", null, [
                      e("span", {
                        class: N(["spdp-status", se(n)])
                      }, l(U(n.status)), 3),
                      n.last_error ? (o(), a("small", sn, l(n.last_error), 1)) : i("", !0)
                    ]),
                    e("td", null, l(n.remote_status || "—"), 1),
                    e("td", null, l(V(n.last_synced_at || n.updated_at)), 1),
                    e("td", null, [
                      e("button", {
                        class: "spdp-link-button",
                        onClick: (u) => te(n.id)
                      }, "Evidence", 8, ln)
                    ])
                  ]))), 128)),
                  H.value.rows.length === 0 ? (o(), a("tr", on, [...t[58] || (t[58] = [
                    e("td", {
                      colspan: "6",
                      class: "spdp-empty"
                    }, "No exchange activity has been recorded yet.", -1)
                  ])])) : i("", !0)
                ])
              ])
            ])
          ]),
          e("p", an, "Updated " + l(V(_.value.generated_at)) + ". Scheduler and automatic actions remain server-controlled.", 1)
        ])) : T.value ? (o(), a("div", dn, "Loading SUPER PDP status…")) : i("", !0),
        h.value ? (o(), a("div", {
          key: 8,
          class: "spdp-modal-backdrop",
          role: "presentation",
          onClick: _e(ee, ["self"])
        }, [
          e("section", un, [
            e("h3", rn, "Submit " + l(h.value.invoice_number) + " to SUPER PDP?", 1),
            t[62] || (t[62] = e("p", null, "This is the actual electronic-invoice submission. It cannot be treated as a preview.", -1)),
            e("label", null, [
              e("span", null, [
                t[60] || (t[60] = b("Type ", -1)),
                e("strong", null, l(h.value.invoice_number), 1),
                t[61] || (t[61] = b(" to confirm", -1))
              ]),
              P(e("input", {
                "onUpdate:modelValue": t[10] || (t[10] = (n) => I.value = n),
                autocomplete: "off",
                placeholder: h.value.invoice_number
              }, null, 8, pn), [
                [Le, I.value]
              ])
            ]),
            q.value ? (o(), a("div", cn, l(q.value), 1)) : i("", !0),
            e("div", vn, [
              e("button", {
                class: "spdp-button spdp-button-secondary",
                disabled: c(`submit-${h.value.sync.id}`),
                onClick: ee
              }, "Cancel", 8, mn),
              e("button", {
                class: "spdp-button spdp-button-danger",
                disabled: I.value !== h.value.invoice_number || c(`submit-${h.value.sync.id}`),
                onClick: we
              }, l(c(`submit-${h.value.sync.id}`) ? "Submitting…" : "Submit invoice"), 9, _n)
            ])
          ])
        ])) : i("", !0),
        d.value ? (o(), a("div", {
          key: 9,
          class: "spdp-modal-backdrop",
          role: "presentation",
          onClick: _e(pe, ["self"])
        }, [
          e("section", bn, [
            e("div", gn, [
              e("div", null, [
                t[63] || (t[63] = e("h3", { id: "spdp-evidence-title" }, "Exchange evidence", -1)),
                e("p", null, l(d.value.invoice_number || `Sync #${d.value.id}`), 1)
              ]),
              e("button", {
                class: "spdp-close",
                "aria-label": "Close",
                onClick: pe
              }, "×")
            ]),
            e("dl", yn, [
              e("div", null, [
                t[64] || (t[64] = e("dt", null, "Local state", -1)),
                e("dd", null, l(U(d.value.status)), 1)
              ]),
              e("div", null, [
                t[65] || (t[65] = e("dt", null, "SUPER PDP state", -1)),
                e("dd", null, l(d.value.remote_status || "Not submitted / no event yet"), 1)
              ]),
              e("div", null, [
                t[66] || (t[66] = e("dt", null, "Remote invoice", -1)),
                e("dd", null, l(d.value.superpdp_invoice_id ? `#${d.value.superpdp_invoice_id}` : "Not submitted"), 1)
              ]),
              e("div", null, [
                t[67] || (t[67] = e("dt", null, "Submitted", -1)),
                e("dd", null, l(V(d.value.submitted_at)), 1)
              ]),
              e("div", null, [
                t[68] || (t[68] = e("dt", null, "Validation", -1)),
                e("dd", null, l(Ue(d.value.validation)), 1)
              ])
            ]),
            w.value ? (o(), a("div", fn, l(w.value), 1)) : i("", !0),
            d.value.last_error ? (o(), a("div", kn, l(d.value.last_error), 1)) : i("", !0),
            d.value.validation?.reports?.length ? (o(), a("div", hn, [
              (o(!0), a(f, null, y(d.value.validation.reports, (n, u) => (o(), a("article", {
                key: `${n.name}-${u}`
              }, [
                e("strong", null, l(n.name) + ": " + l(n.passed ? "Passed" : "Failed"), 1),
                n.messages.length ? (o(), a("ul", wn, [
                  (o(!0), a(f, null, y(n.messages, (j) => (o(), a("li", { key: j }, l(j), 1))), 128))
                ])) : i("", !0)
              ]))), 128))
            ])) : i("", !0),
            e("div", Sn, [
              (o(!0), a(f, null, y(d.value.artifacts, (n, u) => P((o(), a("button", {
                key: u,
                class: "spdp-link-button",
                onClick: (j) => ne(d.value.id, u)
              }, " Download " + l(n.format || u), 9, $n)), [
                [Ae, n.available]
              ])), 128)),
              d.value.superpdp_invoice_id ? (o(), a("button", {
                key: 0,
                class: "spdp-link-button",
                disabled: c(`refresh-${d.value.id}`),
                onClick: Ce
              }, l(c(`refresh-${d.value.id}`) ? "Refreshing…" : "Refresh lifecycle"), 9, Cn)) : i("", !0)
            ]),
            t[69] || (t[69] = e("h4", null, "Lifecycle events", -1)),
            d.value.events?.length ? (o(), a("ol", Pn, [
              (o(!0), a(f, null, y(d.value.events, (n) => (o(), a("li", {
                key: n.id
              }, [
                e("strong", null, l(n.status_code || "Event"), 1),
                e("span", null, l(V(n.occurred_at)), 1)
              ]))), 128))
            ])) : (o(), a("p", En, "No lifecycle event has been recorded yet."))
          ])
        ])) : i("", !0)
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
    component: In,
    meta: {
      isOwner: !0,
      requiresAuth: !0
    }
  });
});
