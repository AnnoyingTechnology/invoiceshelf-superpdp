const e = window.Vue.createElementVNode, l = window.Vue.toDisplayString, m = window.Vue.createTextVNode, o = window.Vue.openBlock, i = window.Vue.createElementBlock, a = window.Vue.createCommentVNode, U = window.Vue.normalizeClass, j = window.Vue.vModelSelect, V = window.Vue.withDirectives, y = window.Vue.renderList, f = window.Vue.Fragment, Ue = window.Vue.resolveComponent, Y = window.Vue.withCtx, Ve = window.Vue.createVNode, le = window.Vue.createBlock, Ne = window.Vue.vModelText, me = window.Vue.withModifiers, Me = window.Vue.vShow, Le = { class: "spdp-page" }, Ae = { class: "spdp-heading" }, Fe = { class: "spdp-actions" }, Te = ["disabled"], Oe = ["disabled"], Be = {
  key: 0,
  class: "spdp-alert spdp-alert-error",
  role: "alert"
}, qe = {
  key: 1,
  class: "spdp-alert spdp-alert-warning"
}, je = {
  key: 2,
  class: "spdp-alert spdp-alert-warning"
}, ze = {
  key: 3,
  class: "spdp-alert spdp-alert-warning"
}, Xe = {
  key: 4,
  class: "spdp-alert spdp-alert-info"
}, He = {
  key: 5,
  class: "spdp-stack"
}, Je = { class: "spdp-grid spdp-grid-overview" }, Ye = { class: "spdp-card" }, Ge = { class: "spdp-card-heading" }, Ke = { class: "spdp-definition-list" }, Qe = ["title"], We = { key: 0 }, Ze = { key: 1 }, et = { key: 2 }, tt = {
  key: 0,
  class: "spdp-error-text"
}, nt = { class: "spdp-card" }, st = { class: "spdp-card-heading" }, lt = { class: "spdp-gates" }, ot = { class: "spdp-card spdp-workflow-card" }, it = { class: "spdp-card-heading spdp-section-heading" }, at = { class: "spdp-inline-field" }, dt = {
  key: 0,
  class: "spdp-inline-error"
}, ut = { class: "spdp-table-wrap" }, rt = { class: "spdp-table spdp-operation-table" }, pt = { key: 0 }, ct = {
  key: 1,
  class: "spdp-row-error"
}, vt = { class: "spdp-row-actions" }, mt = ["disabled", "onClick"], _t = ["disabled", "onClick"], bt = ["onClick"], gt = ["onClick"], yt = { key: 0 }, ft = { key: 0 }, kt = { key: 1 }, ht = { class: "spdp-card spdp-workflow-card" }, wt = { class: "spdp-card-heading spdp-section-heading" }, St = ["disabled"], $t = {
  key: 0,
  class: "spdp-check-stamp"
}, Pt = {
  key: 1,
  class: "spdp-inline-error"
}, Ct = {
  key: 2,
  class: "spdp-incoming-preview"
}, Et = { class: "spdp-table-wrap" }, xt = { class: "spdp-table" }, It = ["disabled", "onClick"], Rt = { class: "spdp-inbox-heading" }, Dt = { class: "spdp-import-defaults" }, Ut = ["value"], Vt = ["value"], Nt = { class: "spdp-table-wrap" }, Mt = { class: "spdp-table spdp-operation-table" }, Lt = { key: 0 }, At = {
  key: 1,
  class: "spdp-row-error"
}, Ft = { class: "spdp-row-actions" }, Tt = ["onClick"], Ot = ["onClick"], Bt = ["onClick"], qt = ["disabled", "onClick"], jt = { key: 0 }, zt = { class: "spdp-card spdp-activity-card" }, Xt = { class: "spdp-card-heading spdp-activity-heading" }, Ht = { class: "spdp-filters" }, Jt = ["value"], Yt = { class: "spdp-table-wrap" }, Gt = { class: "spdp-table" }, Kt = { key: 2 }, Qt = { key: 3 }, Wt = {
  key: 0,
  class: "spdp-row-error"
}, Zt = ["onClick"], en = { key: 0 }, tn = { class: "spdp-generated" }, nn = {
  key: 6,
  class: "spdp-loading",
  "aria-live": "polite"
}, sn = {
  class: "spdp-modal",
  role: "dialog",
  "aria-modal": "true",
  "aria-labelledby": "spdp-submit-title"
}, ln = { id: "spdp-submit-title" }, on = ["placeholder"], an = {
  key: 0,
  class: "spdp-inline-error"
}, dn = { class: "spdp-modal-actions" }, un = ["disabled"], rn = ["disabled"], pn = {
  class: "spdp-modal spdp-evidence-modal",
  role: "dialog",
  "aria-modal": "true",
  "aria-labelledby": "spdp-evidence-title"
}, cn = { class: "spdp-card-heading" }, vn = { class: "spdp-definition-list" }, mn = {
  key: 0,
  class: "spdp-inline-error"
}, _n = {
  key: 1,
  class: "spdp-inline-error"
}, bn = {
  key: 2,
  class: "spdp-validation-reports"
}, gn = { key: 0 }, yn = { class: "spdp-row-actions spdp-evidence-actions" }, fn = ["onClick"], kn = ["disabled"], hn = {
  key: 3,
  class: "spdp-events"
}, wn = {
  key: 4,
  class: "spdp-empty-panel"
}, P = window.Vue.computed, Sn = window.Vue.onMounted, z = window.Vue.reactive, c = window.Vue.ref, $n = {
  __name: "SuperPdpSettings",
  setup(_e) {
    const _ = c(null), A = c(!0), G = c(!1), X = c(""), F = c(!0), S = c(""), N = c(""), K = c([]), Q = c(null), T = c("cii"), W = z({}), C = z({}), M = z({ direction: "", status: "" }), k = z({ outgoing: [], incoming: [], import_options: { categories: [], creators: [] } }), b = z({ categoryId: null, creatorId: null }), h = c(null), E = c(""), O = c(""), d = c(null), w = c(""), v = P(() => _.value?.health || { configuration: {}, local: {} }), r = P(() => v.value.configuration || {}), H = P(() => _.value?.activity || { total: 0, rows: [] }), be = P(() => Object.keys(v.value.local?.by_status || {}).sort()), oe = P(() => !!(r.value.enabled && r.value.credentials_configured && r.value.selected_company_matches_configuration)), ie = P(() => !!(b.categoryId && b.creatorId && r.value.enabled)), ae = P(() => r.value.credentials_configured ? v.value.remote ? v.value.remote.reachable ? { label: v.value.remote.company?.env === "production" ? "Production connected" : "Sandbox connected", className: "spdp-badge-ok" } : { label: "Unreachable", className: "spdp-badge-danger" } : { label: "Not checked", className: "spdp-badge-muted" } : { label: "Not configured", className: "spdp-badge-warning" }), ge = P(() => r.value.invoiceshelf_company_configured ? r.value.selected_company_matches_configuration ? "Matched" : "Different company" : "Missing");
    async function de(s) {
      await Promise.all([$(s), x()]);
    }
    async function $(s) {
      A.value = !0, G.value = s, X.value = "";
      try {
        const t = await window.axios.get("/api/v1/superpdp/dashboard", {
          params: { remote: s ? 1 : 0, direction: M.direction || void 0, status: M.status || void 0 }
        });
        _.value = t.data, T.value || (T.value = t.data?.health?.configuration?.outgoing_format || "cii");
      } catch (t) {
        X.value = L(t);
      } finally {
        A.value = !1, G.value = !1;
      }
    }
    async function x() {
      F.value = !0, S.value = "";
      try {
        const s = await window.axios.get("/api/v1/superpdp/manual");
        Object.assign(k, s.data), !b.categoryId && k.import_options.categories.length === 1 && (b.categoryId = k.import_options.categories[0].id), !b.creatorId && k.import_options.creators.length === 1 && (b.creatorId = k.import_options.creators[0].id);
      } catch (s) {
        S.value = L(s);
      } finally {
        F.value = !1;
      }
    }
    async function ye(s) {
      await I(`check-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/outgoing/${s.id}/check`);
        C[s.id] = t.data;
      }, (t) => {
        S.value = t;
      });
    }
    async function fe(s) {
      window.confirm(`Transmit ${s.invoice_number} to SUPER PDP for conversion and validation? This does not submit it.`) && await I(`prepare-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/outgoing/${s.id}/prepare`, { format: T.value });
        w.value = "", d.value = t.data, await Promise.all([x(), $(!1)]);
      }, (t) => {
        S.value = t;
      });
    }
    function ke(s) {
      h.value = s, E.value = "", O.value = "";
    }
    function Z() {
      h.value = null, E.value = "", O.value = "";
    }
    async function he() {
      const s = h.value;
      !s || E.value !== s.invoice_number || await I(`submit-${s.sync.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s.sync.id}/submit`, { confirmation: E.value });
        w.value = "", d.value = t.data, Z(), await Promise.all([x(), $(!1)]);
      }, (t) => {
        O.value = t;
      });
    }
    async function ue() {
      N.value = "", await I("incoming-preview", async () => {
        const s = await window.axios.get("/api/v1/superpdp/incoming/preview");
        K.value = s.data.rows, Q.value = s.data.checked_at;
      }, (s) => {
        N.value = s;
      });
    }
    async function we(s) {
      window.confirm(`Receive and store the documents for SUPER PDP invoice #${s.id}? This does not create an Expense.`) && await I(`receive-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/incoming/${s.id}/receive`);
        w.value = "", d.value = t.data, await Promise.all([x(), ue(), $(!1)]);
      }, (t) => {
        N.value = t;
      });
    }
    async function Se(s) {
      ie.value && window.confirm(`Create one InvoiceShelf Expense from ${s.invoice_number || `remote invoice #${s.superpdp_invoice_id}`}?`) && await I(`import-${s.id}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s.id}/import`, {
          expense_category_id: b.categoryId,
          creator_id: b.creatorId
        });
        w.value = "", d.value = t.data, await Promise.all([x(), $(!1)]);
      }, (t) => {
        N.value = t;
      });
    }
    async function ee(s) {
      S.value = "";
      try {
        const t = await window.axios.get(`/api/v1/superpdp/syncs/${s}`);
        w.value = "", d.value = t.data;
      } catch (t) {
        S.value = L(t);
      }
    }
    async function $e() {
      if (!d.value) return;
      const s = d.value.id;
      await I(`refresh-${s}`, async () => {
        const t = await window.axios.post(`/api/v1/superpdp/syncs/${s}/refresh`);
        w.value = "", d.value = t.data, await Promise.all([x(), $(!1)]);
      }, (t) => {
        w.value = t;
      });
    }
    async function te(s, t) {
      try {
        const g = await window.axios.get(`/api/v1/superpdp/syncs/${s}/artifacts/${t}`, { responseType: "blob" }), n = g.headers["content-disposition"] || "", u = n.match(/filename\*=UTF-8''([^;]+)/i)?.[1], B = n.match(/filename="?([^";]+)"?/i)?.[1], De = u ? decodeURIComponent(u) : B || `superpdp-${s}-${t}`, ve = URL.createObjectURL(g.data), q = document.createElement("a");
        q.href = ve, q.download = De, document.body.appendChild(q), q.click(), q.remove(), URL.revokeObjectURL(ve);
      } catch (g) {
        d.value ? w.value = L(g) : S.value = L(g);
      }
    }
    async function I(s, t, g) {
      W[s] = !0;
      try {
        await t();
      } catch (n) {
        g(L(n));
      } finally {
        delete W[s];
      }
    }
    function re() {
      d.value = null, w.value = "";
    }
    function p(s) {
      return !!W[s];
    }
    function Pe(s) {
      return s && ["ready_to_submit", "submission_failed"].includes(s.status) && !pe(s);
    }
    function pe(s) {
      return !!(s?.superpdp_invoice_id || s?.submitted_at);
    }
    function ce(s) {
      return s && ["incoming_staged", "imported"].includes(s.status);
    }
    function J(s) {
      return s ? "Enabled" : "Disabled";
    }
    function Ce(s) {
      return s ? "Configured" : "Missing";
    }
    function R(s) {
      return s ? String(s).replaceAll("_", " ").replace(/\b\w/g, (t) => t.toUpperCase()) : "—";
    }
    function ne(s) {
      return s ? s.last_error || String(s.status).includes("failed") || s.status === "import_blocked" ? "spdp-status-danger" : ["submitted", "imported", "incoming_staged", "ready_to_submit"].includes(s.status) ? "spdp-status-ok" : "spdp-status-neutral" : "spdp-status-neutral";
    }
    function D(s) {
      return s ? new Intl.DateTimeFormat(void 0, { dateStyle: "medium", timeStyle: "short" }).format(new Date(s)) : "—";
    }
    function se(s) {
      if (!s) return "—";
      const t = new Date(String(s).length === 10 ? `${s}T12:00:00` : s);
      return new Intl.DateTimeFormat(void 0, { dateStyle: "medium" }).format(t);
    }
    function Ee(s, t = "EUR") {
      if (s == null) return "—";
      try {
        return new Intl.NumberFormat(void 0, { style: "currency", currency: t || "EUR" }).format(Number(s) / 100);
      } catch {
        return `${(Number(s) / 100).toFixed(2)} ${t || ""}`;
      }
    }
    function xe(s) {
      return s.total === null || s.total === void 0 ? "Amount available after receipt" : `${s.total} ${s.currency || ""}`;
    }
    function Ie(s) {
      return s?.total_with_vat === void 0 ? "—" : `${s.total_with_vat} ${s.currency_code || ""}`;
    }
    function Re(s) {
      return s?.available ? s.passed ? `Passed ${D(s.validated_at)}` : `Failed ${D(s.validated_at)}` : "Not run";
    }
    function L(s) {
      return s.response?.data?.message || s.message || "Unexpected request failure.";
    }
    return Sn(async () => {
      await Promise.all([$(!1), x()]);
    }), (s, t) => {
      const g = Ue("router-link");
      return o(), i("div", Le, [
        e("section", Ae, [
          e("div", null, [
            t[12] || (t[12] = e("p", { class: "spdp-kicker" }, "French electronic invoicing", -1)),
            t[13] || (t[13] = e("h2", null, "SUPER PDP", -1)),
            e("p", null, [
              t[10] || (t[10] = m(" Manual invoice exchange for ", -1)),
              e("strong", null, l(_.value?.company?.name || "the selected company"), 1),
              t[11] || (t[11] = m(". ", -1))
            ])
          ]),
          e("div", Fe, [
            e("button", {
              class: "spdp-button spdp-button-secondary",
              disabled: A.value,
              onClick: t[0] || (t[0] = (n) => de(!1))
            }, " Refresh ", 8, Te),
            e("button", {
              class: "spdp-button",
              disabled: A.value,
              onClick: t[1] || (t[1] = (n) => de(!0))
            }, l(G.value ? "Checking…" : "Check connection"), 9, Oe)
          ])
        ]),
        X.value ? (o(), i("div", Be, [
          t[14] || (t[14] = e("strong", null, "SUPER PDP unavailable.", -1)),
          m(" " + l(X.value), 1)
        ])) : a("", !0),
        _.value && !v.value.local?.migrated ? (o(), i("div", qe, " The SUPER PDP database migration is pending. Run the module migration before using invoice operations. ")) : a("", !0),
        _.value && !r.value.invoiceshelf_company_configured ? (o(), i("div", je, [...t[15] || (t[15] = [
          m(" The InvoiceShelf company scope is not configured. Set ", -1),
          e("code", null, "SUPERPDP_INVOICESHELF_COMPANY_ID", -1),
          m(" first. ", -1)
        ])])) : _.value && !r.value.selected_company_matches_configuration ? (o(), i("div", ze, " Switch to the InvoiceShelf company configured for SUPER PDP. ")) : a("", !0),
        _.value && !r.value.enabled ? (o(), i("div", Xe, [...t[16] || (t[16] = [
          e("strong", null, "Manual processing is paused.", -1),
          m(" Connection checks remain available, but send and receive actions require ", -1),
          e("code", null, "SUPERPDP_ENABLED=true", -1),
          m(". Scheduling can remain disabled. ", -1)
        ])])) : a("", !0),
        _.value ? (o(), i("div", He, [
          e("section", Je, [
            e("article", Ye, [
              e("div", Ge, [
                t[17] || (t[17] = e("h3", null, "Connection", -1)),
                e("span", {
                  class: U(["spdp-badge", ae.value.className])
                }, l(ae.value.label), 3)
              ]),
              e("dl", Ke, [
                e("div", null, [
                  t[18] || (t[18] = e("dt", null, "Credentials", -1)),
                  e("dd", null, l(Ce(r.value.credentials_configured)), 1)
                ]),
                e("div", null, [
                  t[19] || (t[19] = e("dt", null, "Endpoint", -1)),
                  e("dd", {
                    class: "spdp-truncate",
                    title: r.value.base_url
                  }, l(r.value.base_url), 9, Qe)
                ]),
                v.value.remote ? (o(), i("div", We, [
                  t[20] || (t[20] = e("dt", null, "Environment", -1)),
                  e("dd", null, l(v.value.remote.company?.env || "Unknown"), 1)
                ])) : a("", !0),
                v.value.remote ? (o(), i("div", Ze, [
                  t[21] || (t[21] = e("dt", null, "Remote company", -1)),
                  e("dd", null, l(v.value.remote.company?.formal_name || "Unavailable"), 1)
                ])) : a("", !0),
                v.value.remote ? (o(), i("div", et, [
                  t[22] || (t[22] = e("dt", null, "Verification", -1)),
                  e("dd", null, l(v.value.remote.company_verification_status || "Unknown"), 1)
                ])) : a("", !0)
              ]),
              v.value.remote?.error ? (o(), i("p", tt, l(v.value.remote.error), 1)) : a("", !0),
              t[23] || (t[23] = e("p", { class: "spdp-footnote" }, "Credentials stay on the server and are never returned to this screen.", -1))
            ]),
            e("article", nt, [
              e("div", st, [
                t[24] || (t[24] = e("h3", null, "Processing controls", -1)),
                e("span", {
                  class: U(["spdp-badge", r.value.enabled ? "spdp-badge-ok" : "spdp-badge-muted"])
                }, l(r.value.enabled ? "Manual operations ready" : "Manual operations paused"), 3)
              ]),
              e("ul", lt, [
                e("li", null, [
                  t[25] || (t[25] = e("span", null, "Manual send / receive", -1)),
                  e("strong", null, l(J(r.value.enabled)), 1)
                ]),
                e("li", null, [
                  t[26] || (t[26] = e("span", null, "Scheduled processing", -1)),
                  e("strong", null, l(J(r.value.automation_enabled)), 1)
                ]),
                e("li", null, [
                  t[27] || (t[27] = e("span", null, "Automatic submission", -1)),
                  e("strong", null, l(J(r.value.auto_submit)), 1)
                ]),
                e("li", null, [
                  t[28] || (t[28] = e("span", null, "Automatic Expense import", -1)),
                  e("strong", null, l(J(r.value.incoming_auto_import)), 1)
                ]),
                e("li", null, [
                  t[29] || (t[29] = e("span", null, "Selected company scope", -1)),
                  e("strong", null, l(ge.value), 1)
                ]),
                e("li", null, [
                  t[30] || (t[30] = e("span", null, "Outgoing format", -1)),
                  e("strong", null, l(r.value.outgoing_format || "cii"), 1)
                ])
              ]),
              t[31] || (t[31] = e("p", { class: "spdp-footnote" }, "Manual actions do not require the Laravel scheduler. Every submission remains explicit.", -1))
            ])
          ]),
          e("section", ot, [
            e("div", it, [
              t[34] || (t[34] = e("div", null, [
                e("h3", null, "Send an InvoiceShelf invoice"),
                e("p", null, "Check locally, prepare and validate with SUPER PDP, review the artifact, then submit explicitly.")
              ], -1)),
              e("label", at, [
                t[33] || (t[33] = e("span", null, "Artifact format", -1)),
                V(e("select", {
                  "onUpdate:modelValue": t[2] || (t[2] = (n) => T.value = n)
                }, [...t[32] || (t[32] = [
                  e("option", { value: "cii" }, "CII XML", -1),
                  e("option", { value: "ubl" }, "UBL XML", -1),
                  e("option", { value: "factur-x" }, "Factur-X PDF", -1)
                ])], 512), [
                  [j, T.value]
                ])
              ])
            ]),
            S.value ? (o(), i("div", dt, l(S.value), 1)) : a("", !0),
            e("div", ut, [
              e("table", rt, [
                t[37] || (t[37] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Invoice"),
                    e("th", null, "Customer"),
                    e("th", null, "Total"),
                    e("th", null, "SUPER PDP"),
                    e("th", null, "Actions")
                  ])
                ], -1)),
                e("tbody", null, [
                  (o(!0), i(f, null, y(k.outgoing, (n) => (o(), i("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      Ve(g, {
                        to: `/admin/invoices/${n.id}/view`
                      }, {
                        default: Y(() => [
                          m(l(n.invoice_number), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"]),
                      e("small", null, l(se(n.invoice_date)) + " · " + l(R(n.status)), 1)
                    ]),
                    e("td", null, l(n.customer || "—"), 1),
                    e("td", null, l(Ee(n.total, n.currency)), 1),
                    e("td", null, [
                      e("span", {
                        class: U(["spdp-status", ne(n.sync)])
                      }, l(n.sync ? R(n.sync.status) : "Not prepared"), 3),
                      n.sync?.remote_status ? (o(), i("small", pt, l(n.sync.remote_status), 1)) : a("", !0),
                      n.sync?.last_error ? (o(), i("small", ct, l(n.sync.last_error), 1)) : a("", !0)
                    ]),
                    e("td", null, [
                      e("div", vt, [
                        e("button", {
                          class: "spdp-link-button",
                          disabled: p(`check-${n.id}`),
                          onClick: (u) => ye(n)
                        }, l(p(`check-${n.id}`) ? "Checking…" : "Check invoice"), 9, mt),
                        e("button", {
                          class: "spdp-link-button",
                          disabled: !oe.value || p(`prepare-${n.id}`) || pe(n.sync),
                          onClick: (u) => fe(n)
                        }, l(p(`prepare-${n.id}`) ? "Preparing…" : "Prepare & validate"), 9, _t),
                        n.sync ? (o(), i("button", {
                          key: 0,
                          class: "spdp-link-button",
                          onClick: (u) => ee(n.sync.id)
                        }, "Evidence", 8, bt)) : a("", !0),
                        Pe(n.sync) ? (o(), i("button", {
                          key: 1,
                          class: "spdp-link-button spdp-link-danger",
                          onClick: (u) => ke(n)
                        }, "Send", 8, gt)) : a("", !0)
                      ]),
                      C[n.id] ? (o(), i("div", {
                        key: 0,
                        class: U(["spdp-check-result", C[n.id].valid ? "spdp-check-ok" : "spdp-check-bad"])
                      }, [
                        e("strong", null, l(C[n.id].valid ? "Ready for EN16931" : `${C[n.id].issues.length} issue(s)`), 1),
                        C[n.id].valid ? a("", !0) : (o(), i("ul", yt, [
                          (o(!0), i(f, null, y(C[n.id].issues, (u) => (o(), i("li", {
                            key: `${u.path}-${u.message}`
                          }, l(u.message), 1))), 128))
                        ]))
                      ], 2)) : a("", !0)
                    ])
                  ]))), 128)),
                  !F.value && k.outgoing.length === 0 ? (o(), i("tr", ft, [...t[35] || (t[35] = [
                    e("td", {
                      colspan: "5",
                      class: "spdp-empty"
                    }, "No sent, viewed, or completed InvoiceShelf invoices are available.", -1)
                  ])])) : a("", !0),
                  F.value ? (o(), i("tr", kt, [...t[36] || (t[36] = [
                    e("td", {
                      colspan: "5",
                      class: "spdp-empty"
                    }, "Loading InvoiceShelf invoices…", -1)
                  ])])) : a("", !0)
                ])
              ])
            ])
          ]),
          e("section", ht, [
            e("div", wt, [
              t[38] || (t[38] = e("div", null, [
                e("h3", null, "Receive supplier invoices"),
                e("p", null, "Check the newest incoming invoices, receive selected documents, then import deliberately as Expenses.")
              ], -1)),
              e("button", {
                class: "spdp-button",
                disabled: !oe.value || p("incoming-preview"),
                onClick: ue
              }, l(p("incoming-preview") ? "Checking…" : "Check for incoming"), 9, St)
            ]),
            Q.value ? (o(), i("div", $t, " Last checked " + l(D(Q.value)) + ". Discovery does not create Expenses or advance the scheduler cursor. ", 1)) : a("", !0),
            N.value ? (o(), i("div", Pt, l(N.value), 1)) : a("", !0),
            K.value.length ? (o(), i("div", Ct, [
              t[40] || (t[40] = e("h4", null, "Available at SUPER PDP", -1)),
              e("div", Et, [
                e("table", xt, [
                  t[39] || (t[39] = e("thead", null, [
                    e("tr", null, [
                      e("th", null, "Remote invoice"),
                      e("th", null, "Supplier"),
                      e("th", null, "Status"),
                      e("th", null, "Action")
                    ])
                  ], -1)),
                  e("tbody", null, [
                    (o(!0), i(f, null, y(K.value, (n) => (o(), i("tr", {
                      key: n.id
                    }, [
                      e("td", null, [
                        e("strong", null, l(n.invoice_number || `Remote #${n.id}`), 1),
                        e("small", null, l(se(n.issue_date)) + " · " + l(xe(n)), 1)
                      ]),
                      e("td", null, l(n.seller || "Available after receipt"), 1),
                      e("td", null, l(n.sync ? R(n.sync.status) : n.remote_status || "Discovered"), 1),
                      e("td", null, [
                        e("button", {
                          class: "spdp-link-button",
                          disabled: p(`receive-${n.id}`) || ce(n.sync),
                          onClick: (u) => we(n)
                        }, l(p(`receive-${n.id}`) ? "Receiving…" : ce(n.sync) ? "Received" : "Receive documents"), 9, It)
                      ])
                    ]))), 128))
                  ])
                ])
              ])
            ])) : a("", !0),
            e("div", Rt, [
              t[45] || (t[45] = e("h4", null, "Received invoice inbox", -1)),
              e("div", Dt, [
                e("label", null, [
                  t[42] || (t[42] = e("span", null, "Expense category", -1)),
                  V(e("select", {
                    "onUpdate:modelValue": t[3] || (t[3] = (n) => b.categoryId = n)
                  }, [
                    t[41] || (t[41] = e("option", { value: null }, "Select category", -1)),
                    (o(!0), i(f, null, y(k.import_options.categories, (n) => (o(), i("option", {
                      key: n.id,
                      value: n.id
                    }, l(n.name), 9, Ut))), 128))
                  ], 512), [
                    [
                      j,
                      b.categoryId,
                      void 0,
                      { number: !0 }
                    ]
                  ])
                ]),
                e("label", null, [
                  t[44] || (t[44] = e("span", null, "Expense owner", -1)),
                  V(e("select", {
                    "onUpdate:modelValue": t[4] || (t[4] = (n) => b.creatorId = n)
                  }, [
                    t[43] || (t[43] = e("option", { value: null }, "Select owner", -1)),
                    (o(!0), i(f, null, y(k.import_options.creators, (n) => (o(), i("option", {
                      key: n.id,
                      value: n.id
                    }, l(n.name), 9, Vt))), 128))
                  ], 512), [
                    [
                      j,
                      b.creatorId,
                      void 0,
                      { number: !0 }
                    ]
                  ])
                ])
              ])
            ]),
            e("div", Nt, [
              e("table", Mt, [
                t[47] || (t[47] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Invoice"),
                    e("th", null, "Supplier"),
                    e("th", null, "Local state"),
                    e("th", null, "Documents and import")
                  ])
                ], -1)),
                e("tbody", null, [
                  (o(!0), i(f, null, y(k.incoming, (n) => (o(), i("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      e("strong", null, l(n.invoice_number || `Remote #${n.superpdp_invoice_id}`), 1),
                      e("small", null, l(se(n.summary?.issue_date)) + " · " + l(Ie(n.summary)), 1)
                    ]),
                    e("td", null, l(n.counterparty || "—"), 1),
                    e("td", null, [
                      e("span", {
                        class: U(["spdp-status", ne(n)])
                      }, l(R(n.status)), 3),
                      n.remote_status ? (o(), i("small", Lt, l(n.remote_status), 1)) : a("", !0),
                      n.last_error ? (o(), i("small", At, l(n.last_error), 1)) : a("", !0)
                    ]),
                    e("td", null, [
                      e("div", Ft, [
                        n.artifacts?.en16931?.available ? (o(), i("button", {
                          key: 0,
                          class: "spdp-link-button",
                          onClick: (u) => te(n.id, "en16931")
                        }, "EN16931 JSON", 8, Tt)) : a("", !0),
                        n.artifacts?.factur_x?.available ? (o(), i("button", {
                          key: 1,
                          class: "spdp-link-button",
                          onClick: (u) => te(n.id, "factur_x")
                        }, "Factur-X PDF", 8, Ot)) : a("", !0),
                        e("button", {
                          class: "spdp-link-button",
                          onClick: (u) => ee(n.id)
                        }, "Evidence", 8, Bt),
                        n.expense_id ? (o(), le(g, {
                          key: 2,
                          to: `/admin/expenses/${n.expense_id}/edit`
                        }, {
                          default: Y(() => [
                            m("Open Expense #" + l(n.expense_id), 1)
                          ]),
                          _: 2
                        }, 1032, ["to"])) : n.status === "incoming_staged" ? (o(), i("button", {
                          key: 3,
                          class: "spdp-link-button spdp-link-danger",
                          disabled: !ie.value || p(`import-${n.id}`),
                          onClick: (u) => Se(n)
                        }, l(p(`import-${n.id}`) ? "Importing…" : "Import as Expense"), 9, qt)) : a("", !0)
                      ])
                    ])
                  ]))), 128)),
                  !F.value && k.incoming.length === 0 ? (o(), i("tr", jt, [...t[46] || (t[46] = [
                    e("td", {
                      colspan: "4",
                      class: "spdp-empty"
                    }, "No incoming documents have been received yet. Use “Check for incoming”.", -1)
                  ])])) : a("", !0)
                ])
              ])
            ])
          ]),
          e("section", zt, [
            e("div", Xt, [
              e("div", null, [
                t[48] || (t[48] = e("h3", null, "Recent exchange activity", -1)),
                e("p", null, l(H.value.total) + " matching synchronization record" + l(H.value.total === 1 ? "" : "s"), 1)
              ]),
              e("div", Ht, [
                e("label", null, [
                  t[50] || (t[50] = e("span", null, "Direction", -1)),
                  V(e("select", {
                    "onUpdate:modelValue": t[5] || (t[5] = (n) => M.direction = n),
                    onChange: t[6] || (t[6] = (n) => $(!1))
                  }, [...t[49] || (t[49] = [
                    e("option", { value: "" }, "All", -1),
                    e("option", { value: "out" }, "Outgoing", -1),
                    e("option", { value: "in" }, "Incoming", -1)
                  ])], 544), [
                    [j, M.direction]
                  ])
                ]),
                e("label", null, [
                  t[53] || (t[53] = e("span", null, "Status", -1)),
                  V(e("select", {
                    "onUpdate:modelValue": t[7] || (t[7] = (n) => M.status = n),
                    onChange: t[8] || (t[8] = (n) => $(!1))
                  }, [
                    t[51] || (t[51] = e("option", { value: "" }, "All", -1)),
                    t[52] || (t[52] = e("option", { value: "failed" }, "Failures", -1)),
                    (o(!0), i(f, null, y(be.value, (n) => (o(), i("option", {
                      key: n,
                      value: n
                    }, l(R(n)), 9, Jt))), 128))
                  ], 544), [
                    [j, M.status]
                  ])
                ])
              ])
            ]),
            e("div", Yt, [
              e("table", Gt, [
                t[55] || (t[55] = e("thead", null, [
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
                  (o(!0), i(f, null, y(H.value.rows, (n) => (o(), i("tr", {
                    key: n.id
                  }, [
                    e("td", null, [
                      e("span", {
                        class: U(["spdp-direction", `spdp-direction-${n.direction}`])
                      }, l(n.direction === "in" ? "Incoming" : "Outgoing"), 3)
                    ]),
                    e("td", null, [
                      n.invoice_id ? (o(), le(g, {
                        key: 0,
                        to: `/admin/invoices/${n.invoice_id}/view`
                      }, {
                        default: Y(() => [
                          m("Invoice #" + l(n.invoice_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : n.expense_id ? (o(), le(g, {
                        key: 1,
                        to: `/admin/expenses/${n.expense_id}/edit`
                      }, {
                        default: Y(() => [
                          m("Expense #" + l(n.expense_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : (o(), i("span", Kt, "Sync #" + l(n.id), 1)),
                      n.superpdp_invoice_id ? (o(), i("small", Qt, "Remote #" + l(n.superpdp_invoice_id), 1)) : a("", !0)
                    ]),
                    e("td", null, [
                      e("span", {
                        class: U(["spdp-status", ne(n)])
                      }, l(R(n.status)), 3),
                      n.last_error ? (o(), i("small", Wt, l(n.last_error), 1)) : a("", !0)
                    ]),
                    e("td", null, l(n.remote_status || "—"), 1),
                    e("td", null, l(D(n.last_synced_at || n.updated_at)), 1),
                    e("td", null, [
                      e("button", {
                        class: "spdp-link-button",
                        onClick: (u) => ee(n.id)
                      }, "Evidence", 8, Zt)
                    ])
                  ]))), 128)),
                  H.value.rows.length === 0 ? (o(), i("tr", en, [...t[54] || (t[54] = [
                    e("td", {
                      colspan: "6",
                      class: "spdp-empty"
                    }, "No exchange activity has been recorded yet.", -1)
                  ])])) : a("", !0)
                ])
              ])
            ])
          ]),
          e("p", tn, "Updated " + l(D(_.value.generated_at)) + ". Scheduler and automatic actions remain server-controlled.", 1)
        ])) : A.value ? (o(), i("div", nn, "Loading SUPER PDP status…")) : a("", !0),
        h.value ? (o(), i("div", {
          key: 7,
          class: "spdp-modal-backdrop",
          role: "presentation",
          onClick: me(Z, ["self"])
        }, [
          e("section", sn, [
            e("h3", ln, "Submit " + l(h.value.invoice_number) + " to SUPER PDP?", 1),
            t[58] || (t[58] = e("p", null, "This is the actual electronic-invoice submission. It cannot be treated as a preview.", -1)),
            e("label", null, [
              e("span", null, [
                t[56] || (t[56] = m("Type ", -1)),
                e("strong", null, l(h.value.invoice_number), 1),
                t[57] || (t[57] = m(" to confirm", -1))
              ]),
              V(e("input", {
                "onUpdate:modelValue": t[9] || (t[9] = (n) => E.value = n),
                autocomplete: "off",
                placeholder: h.value.invoice_number
              }, null, 8, on), [
                [Ne, E.value]
              ])
            ]),
            O.value ? (o(), i("div", an, l(O.value), 1)) : a("", !0),
            e("div", dn, [
              e("button", {
                class: "spdp-button spdp-button-secondary",
                disabled: p(`submit-${h.value.sync.id}`),
                onClick: Z
              }, "Cancel", 8, un),
              e("button", {
                class: "spdp-button spdp-button-danger",
                disabled: E.value !== h.value.invoice_number || p(`submit-${h.value.sync.id}`),
                onClick: he
              }, l(p(`submit-${h.value.sync.id}`) ? "Submitting…" : "Submit invoice"), 9, rn)
            ])
          ])
        ])) : a("", !0),
        d.value ? (o(), i("div", {
          key: 8,
          class: "spdp-modal-backdrop",
          role: "presentation",
          onClick: me(re, ["self"])
        }, [
          e("section", pn, [
            e("div", cn, [
              e("div", null, [
                t[59] || (t[59] = e("h3", { id: "spdp-evidence-title" }, "Exchange evidence", -1)),
                e("p", null, l(d.value.invoice_number || `Sync #${d.value.id}`), 1)
              ]),
              e("button", {
                class: "spdp-close",
                "aria-label": "Close",
                onClick: re
              }, "×")
            ]),
            e("dl", vn, [
              e("div", null, [
                t[60] || (t[60] = e("dt", null, "Local state", -1)),
                e("dd", null, l(R(d.value.status)), 1)
              ]),
              e("div", null, [
                t[61] || (t[61] = e("dt", null, "SUPER PDP state", -1)),
                e("dd", null, l(d.value.remote_status || "Not submitted / no event yet"), 1)
              ]),
              e("div", null, [
                t[62] || (t[62] = e("dt", null, "Remote invoice", -1)),
                e("dd", null, l(d.value.superpdp_invoice_id ? `#${d.value.superpdp_invoice_id}` : "Not submitted"), 1)
              ]),
              e("div", null, [
                t[63] || (t[63] = e("dt", null, "Submitted", -1)),
                e("dd", null, l(D(d.value.submitted_at)), 1)
              ]),
              e("div", null, [
                t[64] || (t[64] = e("dt", null, "Validation", -1)),
                e("dd", null, l(Re(d.value.validation)), 1)
              ])
            ]),
            w.value ? (o(), i("div", mn, l(w.value), 1)) : a("", !0),
            d.value.last_error ? (o(), i("div", _n, l(d.value.last_error), 1)) : a("", !0),
            d.value.validation?.reports?.length ? (o(), i("div", bn, [
              (o(!0), i(f, null, y(d.value.validation.reports, (n, u) => (o(), i("article", {
                key: `${n.name}-${u}`
              }, [
                e("strong", null, l(n.name) + ": " + l(n.passed ? "Passed" : "Failed"), 1),
                n.messages.length ? (o(), i("ul", gn, [
                  (o(!0), i(f, null, y(n.messages, (B) => (o(), i("li", { key: B }, l(B), 1))), 128))
                ])) : a("", !0)
              ]))), 128))
            ])) : a("", !0),
            e("div", yn, [
              (o(!0), i(f, null, y(d.value.artifacts, (n, u) => V((o(), i("button", {
                key: u,
                class: "spdp-link-button",
                onClick: (B) => te(d.value.id, u)
              }, " Download " + l(n.format || u), 9, fn)), [
                [Me, n.available]
              ])), 128)),
              d.value.superpdp_invoice_id ? (o(), i("button", {
                key: 0,
                class: "spdp-link-button",
                disabled: p(`refresh-${d.value.id}`),
                onClick: $e
              }, l(p(`refresh-${d.value.id}`) ? "Refreshing…" : "Refresh lifecycle"), 9, kn)) : a("", !0)
            ]),
            t[65] || (t[65] = e("h4", null, "Lifecycle events", -1)),
            d.value.events?.length ? (o(), i("ol", hn, [
              (o(!0), i(f, null, y(d.value.events, (n) => (o(), i("li", {
                key: n.id
              }, [
                e("strong", null, l(n.status_code || "Event"), 1),
                e("span", null, l(D(n.occurred_at)), 1)
              ]))), 128))
            ])) : (o(), i("p", wn, "No lifecycle event has been recorded yet."))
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
window.InvoiceShelf.booting((_e, _) => {
  _.addRoute("settings", {
    path: "superpdp",
    name: "superpdp.settings",
    component: $n,
    meta: {
      isOwner: !0,
      requiresAuth: !0
    }
  });
});
