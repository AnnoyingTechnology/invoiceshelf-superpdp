const e = window.Vue.createElementVNode, t = window.Vue.toDisplayString, v = window.Vue.createTextVNode, l = window.Vue.openBlock, a = window.Vue.createElementBlock, r = window.Vue.createCommentVNode, m = window.Vue.normalizeClass, D = window.Vue.vModelSelect, E = window.Vue.withDirectives, N = window.Vue.renderList, x = window.Vue.Fragment, B = window.Vue.resolveComponent, U = window.Vue.withCtx, R = window.Vue.createBlock, L = { class: "spdp-page" }, $ = { class: "spdp-heading" }, z = { class: "spdp-actions" }, T = ["disabled"], j = ["disabled"], Q = {
  key: 0,
  class: "spdp-alert spdp-alert-error",
  role: "alert"
}, H = {
  key: 1,
  class: "spdp-alert spdp-alert-warning"
}, Y = {
  key: 2,
  class: "spdp-alert spdp-alert-warning"
}, G = {
  key: 3,
  class: "spdp-alert spdp-alert-warning"
}, J = {
  key: 4,
  class: "spdp-alert spdp-alert-info"
}, K = {
  key: 5,
  class: "spdp-stack"
}, W = { class: "spdp-grid spdp-grid-overview" }, X = { class: "spdp-card" }, Z = { class: "spdp-card-heading" }, ee = { class: "spdp-definition-list" }, ne = ["title"], te = { key: 0 }, se = { key: 1 }, le = { key: 2 }, oe = {
  key: 0,
  class: "spdp-error-text"
}, ie = { class: "spdp-card" }, ae = { class: "spdp-card-heading" }, de = { class: "spdp-gates" }, ue = {
  class: "spdp-metrics",
  "aria-label": "SUPER PDP totals"
}, re = { class: "spdp-card spdp-activity-card" }, pe = { class: "spdp-card-heading spdp-activity-heading" }, ce = { class: "spdp-filters" }, ve = ["value"], ge = { class: "spdp-table-wrap" }, me = { class: "spdp-table" }, fe = { key: 2 }, _e = { key: 3 }, be = ["title"], ye = { key: 0 }, we = {
  colspan: "5",
  class: "spdp-empty"
}, ke = { class: "spdp-generated" }, he = {
  key: 6,
  class: "spdp-loading",
  "aria-live": "polite"
}, g = window.Vue.computed, Pe = window.Vue.onMounted, Se = window.Vue.reactive, w = window.Vue.ref, Ve = {
  __name: "SuperPdpSettings",
  setup(I) {
    const u = w(null), p = w(!0), k = w(!1), _ = w(""), c = Se({ direction: "", status: "" }), o = g(() => u.value?.health || { configuration: {}, local: {} }), d = g(() => o.value.configuration || {}), b = g(() => u.value?.activity || { total: 0, rows: [] }), M = g(() => Object.keys(o.value.local?.by_status || {}).sort()), F = g(() => d.value.enabled ? c.direction || c.status ? "No synchronization records match these filters." : "No exchange activity has been recorded yet." : "No exchange activity. Processing is paused, so invoice discovery and preparation have not run."), h = g(() => d.value.credentials_configured ? o.value.remote ? o.value.remote.reachable ? { label: o.value.remote.company?.env === "production" ? "Production connected" : "Sandbox connected", className: "spdp-badge-ok" } : { label: "Unreachable", className: "spdp-badge-danger" } : { label: "Not checked", className: "spdp-badge-muted" } : { label: "Not configured", className: "spdp-badge-warning" }), A = g(() => d.value.invoiceshelf_company_configured ? d.value.selected_company_matches_configuration ? "Matched" : "Different company" : "Missing");
    async function f(i) {
      p.value = !0, k.value = i, _.value = "";
      try {
        const n = await window.axios.get("/api/v1/superpdp/dashboard", {
          params: {
            remote: i ? 1 : 0,
            direction: c.direction || void 0,
            status: c.status || void 0
          }
        });
        u.value = n.data;
      } catch (n) {
        _.value = n.response?.data?.message || n.message || "Unexpected request failure.";
      } finally {
        p.value = !1, k.value = !1;
      }
    }
    function P(i) {
      return o.value.local?.by_direction?.[i] || 0;
    }
    function y(i) {
      return i ? "Enabled" : "Disabled";
    }
    function O(i) {
      return i ? "Configured" : "Missing";
    }
    function S(i) {
      return i ? String(i).replaceAll("_", " ").replace(/\b\w/g, (n) => n.toUpperCase()) : "—";
    }
    function q(i) {
      return i.last_error || String(i.status).includes("failed") || i.status === "import_blocked" ? "spdp-status-danger" : ["submitted", "imported", "incoming_staged"].includes(i.status) ? "spdp-status-ok" : "spdp-status-neutral";
    }
    function V(i) {
      return i ? new Intl.DateTimeFormat(void 0, { dateStyle: "medium", timeStyle: "short" }).format(new Date(i)) : "—";
    }
    return Pe(() => f(!1)), (i, n) => {
      const C = B("router-link");
      return l(), a("div", L, [
        e("section", $, [
          e("div", null, [
            n[8] || (n[8] = e("p", { class: "spdp-kicker" }, "French electronic invoicing", -1)),
            n[9] || (n[9] = e("h2", null, "SUPER PDP", -1)),
            e("p", null, [
              n[6] || (n[6] = v(" Connection, automation and invoice exchange state for ", -1)),
              e("strong", null, t(u.value?.company?.name || "the selected company"), 1),
              n[7] || (n[7] = v(". ", -1))
            ])
          ]),
          e("div", z, [
            e("button", {
              class: "spdp-button spdp-button-secondary",
              disabled: p.value,
              onClick: n[0] || (n[0] = (s) => f(!1))
            }, " Refresh ", 8, T),
            e("button", {
              class: "spdp-button",
              disabled: p.value,
              onClick: n[1] || (n[1] = (s) => f(!0))
            }, t(k.value ? "Checking…" : "Check connection"), 9, j)
          ])
        ]),
        _.value ? (l(), a("div", Q, [
          n[10] || (n[10] = e("strong", null, "Dashboard unavailable.", -1)),
          v(" " + t(_.value), 1)
        ])) : r("", !0),
        !p.value && u.value && !o.value.local?.migrated ? (l(), a("div", H, " The SUPER PDP database migration is pending. Run the module migration before enabling it. ")) : r("", !0),
        !p.value && u.value && !d.value.invoiceshelf_company_configured ? (l(), a("div", Y, [...n[11] || (n[11] = [
          v(" The InvoiceShelf company scope is not configured. Set ", -1),
          e("code", null, "SUPERPDP_INVOICESHELF_COMPANY_ID", -1),
          v(" before enabling polling or automation. ", -1)
        ])])) : !p.value && u.value && !d.value.selected_company_matches_configuration ? (l(), a("div", G, " This is not the InvoiceShelf company configured for SUPER PDP. Switch company to view its synchronization state. ")) : r("", !0),
        !p.value && u.value && !d.value.enabled ? (l(), a("div", J, [...n[12] || (n[12] = [
          e("strong", null, "Invoice processing is paused.", -1),
          v(" Connection checks remain available, but invoice discovery, preparation, import and submission will not run until processing is explicitly enabled on the server. ", -1)
        ])])) : r("", !0),
        u.value ? (l(), a("div", K, [
          e("section", W, [
            e("article", X, [
              e("div", Z, [
                n[13] || (n[13] = e("h3", null, "Connection", -1)),
                e("span", {
                  class: m(["spdp-badge", h.value.className])
                }, t(h.value.label), 3)
              ]),
              e("dl", ee, [
                e("div", null, [
                  n[14] || (n[14] = e("dt", null, "Credentials", -1)),
                  e("dd", null, t(O(d.value.credentials_configured)), 1)
                ]),
                e("div", null, [
                  n[15] || (n[15] = e("dt", null, "Endpoint", -1)),
                  e("dd", {
                    class: "spdp-truncate",
                    title: d.value.base_url
                  }, t(d.value.base_url), 9, ne)
                ]),
                o.value.remote ? (l(), a("div", te, [
                  n[16] || (n[16] = e("dt", null, "Environment", -1)),
                  e("dd", null, t(o.value.remote.company?.env || "Unknown"), 1)
                ])) : r("", !0),
                o.value.remote ? (l(), a("div", se, [
                  n[17] || (n[17] = e("dt", null, "Remote company", -1)),
                  e("dd", null, t(o.value.remote.company?.formal_name || "Unavailable"), 1)
                ])) : r("", !0),
                o.value.remote ? (l(), a("div", le, [
                  n[18] || (n[18] = e("dt", null, "Verification", -1)),
                  e("dd", null, t(o.value.remote.company_verification_status || "Unknown"), 1)
                ])) : r("", !0)
              ]),
              o.value.remote?.error ? (l(), a("p", oe, t(o.value.remote.error), 1)) : r("", !0),
              n[19] || (n[19] = e("p", { class: "spdp-footnote" }, "Credentials are read from the server environment and are never returned here.", -1))
            ]),
            e("article", ie, [
              e("div", ae, [
                n[20] || (n[20] = e("h3", null, "Processing controls", -1)),
                e("span", {
                  class: m(["spdp-badge", d.value.enabled ? "spdp-badge-ok" : "spdp-badge-muted"])
                }, t(d.value.enabled ? "Processing enabled" : "Processing paused"), 3)
              ]),
              e("ul", de, [
                e("li", null, [
                  n[21] || (n[21] = e("span", null, "Scheduled processing", -1)),
                  e("strong", null, t(y(d.value.automation_enabled)), 1)
                ]),
                e("li", null, [
                  n[22] || (n[22] = e("span", null, "Automatic submission", -1)),
                  e("strong", null, t(y(d.value.auto_submit)), 1)
                ]),
                e("li", null, [
                  n[23] || (n[23] = e("span", null, "Automatic Expense import", -1)),
                  e("strong", null, t(y(d.value.incoming_auto_import)), 1)
                ]),
                e("li", null, [
                  n[24] || (n[24] = e("span", null, "Production processing permission", -1)),
                  e("strong", null, t(y(d.value.production_automation_allowed)), 1)
                ]),
                e("li", null, [
                  n[25] || (n[25] = e("span", null, "Selected company scope", -1)),
                  e("strong", null, t(A.value), 1)
                ]),
                e("li", null, [
                  n[26] || (n[26] = e("span", null, "Queue", -1)),
                  e("strong", null, t(d.value.queue || "default"), 1)
                ]),
                e("li", null, [
                  n[27] || (n[27] = e("span", null, "Outgoing format", -1)),
                  e("strong", null, t(d.value.outgoing_format || "—"), 1)
                ])
              ])
            ])
          ]),
          e("section", ue, [
            e("article", null, [
              n[28] || (n[28] = e("span", null, "Outgoing", -1)),
              e("strong", null, t(P("out")), 1)
            ]),
            e("article", null, [
              n[29] || (n[29] = e("span", null, "Incoming", -1)),
              e("strong", null, t(P("in")), 1)
            ]),
            e("article", null, [
              n[30] || (n[30] = e("span", null, "Failures", -1)),
              e("strong", {
                class: m({ "spdp-danger": Number(o.value.local?.failures || 0) > 0 })
              }, t(o.value.local?.failures || 0), 3)
            ]),
            e("article", null, [
              n[31] || (n[31] = e("span", null, "Queued", -1)),
              e("strong", null, t(o.value.local?.queue_depth ?? "—"), 1)
            ]),
            e("article", null, [
              n[32] || (n[32] = e("span", null, "Failed jobs", -1)),
              e("strong", {
                class: m({ "spdp-danger": Number(o.value.local?.failed_queue_jobs || 0) > 0 })
              }, t(o.value.local?.failed_queue_jobs ?? "—"), 3)
            ])
          ]),
          e("section", re, [
            e("div", pe, [
              e("div", null, [
                n[33] || (n[33] = e("h3", null, "Recent exchange activity", -1)),
                e("p", null, t(b.value.total) + " matching synchronization record" + t(b.value.total === 1 ? "" : "s"), 1)
              ]),
              e("div", ce, [
                e("label", null, [
                  n[35] || (n[35] = e("span", null, "Direction", -1)),
                  E(e("select", {
                    "onUpdate:modelValue": n[2] || (n[2] = (s) => c.direction = s),
                    onChange: n[3] || (n[3] = (s) => f(!1))
                  }, [...n[34] || (n[34] = [
                    e("option", { value: "" }, "All", -1),
                    e("option", { value: "out" }, "Outgoing", -1),
                    e("option", { value: "in" }, "Incoming", -1)
                  ])], 544), [
                    [D, c.direction]
                  ])
                ]),
                e("label", null, [
                  n[38] || (n[38] = e("span", null, "Status", -1)),
                  E(e("select", {
                    "onUpdate:modelValue": n[4] || (n[4] = (s) => c.status = s),
                    onChange: n[5] || (n[5] = (s) => f(!1))
                  }, [
                    n[36] || (n[36] = e("option", { value: "" }, "All", -1)),
                    n[37] || (n[37] = e("option", { value: "failed" }, "Failures", -1)),
                    (l(!0), a(x, null, N(M.value, (s) => (l(), a("option", {
                      key: s,
                      value: s
                    }, t(S(s)), 9, ve))), 128))
                  ], 544), [
                    [D, c.status]
                  ])
                ])
              ])
            ]),
            e("div", ge, [
              e("table", me, [
                n[39] || (n[39] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Direction"),
                    e("th", null, "InvoiceShelf"),
                    e("th", null, "Local state"),
                    e("th", null, "SUPER PDP state"),
                    e("th", null, "Last update")
                  ])
                ], -1)),
                e("tbody", null, [
                  (l(!0), a(x, null, N(b.value.rows, (s) => (l(), a("tr", {
                    key: s.id
                  }, [
                    e("td", null, [
                      e("span", {
                        class: m(["spdp-direction", `spdp-direction-${s.direction}`])
                      }, t(s.direction === "in" ? "Incoming" : "Outgoing"), 3)
                    ]),
                    e("td", null, [
                      s.invoice_id ? (l(), R(C, {
                        key: 0,
                        to: `/admin/invoices/${s.invoice_id}/view`
                      }, {
                        default: U(() => [
                          v("Invoice #" + t(s.invoice_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : s.expense_id ? (l(), R(C, {
                        key: 1,
                        to: `/admin/expenses/${s.expense_id}/edit`
                      }, {
                        default: U(() => [
                          v("Expense #" + t(s.expense_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : (l(), a("span", fe, "Sync #" + t(s.id), 1)),
                      s.superpdp_invoice_id ? (l(), a("small", _e, "Remote #" + t(s.superpdp_invoice_id), 1)) : r("", !0)
                    ]),
                    e("td", null, [
                      e("span", {
                        class: m(["spdp-status", q(s)])
                      }, t(S(s.status)), 3),
                      s.last_error ? (l(), a("small", {
                        key: 0,
                        class: "spdp-row-error",
                        title: s.last_error
                      }, t(s.last_error), 9, be)) : r("", !0)
                    ]),
                    e("td", null, t(s.remote_status || "—"), 1),
                    e("td", null, t(V(s.last_synced_at || s.updated_at)), 1)
                  ]))), 128)),
                  b.value.rows.length === 0 ? (l(), a("tr", ye, [
                    e("td", we, t(F.value), 1)
                  ])) : r("", !0)
                ])
              ])
            ])
          ]),
          e("p", ke, "Updated " + t(V(u.value.generated_at)) + ". Configuration changes remain server-managed.", 1)
        ])) : p.value ? (l(), a("div", he, "Loading SUPER PDP status…")) : r("", !0)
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
window.InvoiceShelf.booting((I, u) => {
  u.addRoute("settings", {
    path: "superpdp",
    name: "superpdp.settings",
    component: Ve,
    meta: {
      isOwner: !0,
      requiresAuth: !0
    }
  });
});
