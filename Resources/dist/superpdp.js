const e = window.Vue.createElementVNode, n = window.Vue.toDisplayString, c = window.Vue.createTextVNode, s = window.Vue.openBlock, i = window.Vue.createElementBlock, r = window.Vue.createCommentVNode, m = window.Vue.normalizeClass, D = window.Vue.vModelSelect, E = window.Vue.withDirectives, N = window.Vue.renderList, U = window.Vue.Fragment, q = window.Vue.resolveComponent, x = window.Vue.withCtx, R = window.Vue.createBlock, B = { class: "spdp-page" }, L = { class: "spdp-heading" }, $ = { class: "spdp-actions" }, z = ["disabled"], T = ["disabled"], j = {
  key: 0,
  class: "spdp-alert spdp-alert-error",
  role: "alert"
}, Q = {
  key: 1,
  class: "spdp-alert spdp-alert-warning"
}, H = {
  key: 2,
  class: "spdp-alert spdp-alert-warning"
}, Y = {
  key: 3,
  class: "spdp-alert spdp-alert-warning"
}, G = {
  key: 4,
  class: "spdp-stack"
}, J = { class: "spdp-grid spdp-grid-overview" }, K = { class: "spdp-card" }, W = { class: "spdp-card-heading" }, X = { class: "spdp-definition-list" }, Z = ["title"], ee = { key: 0 }, te = { key: 1 }, ne = { key: 2 }, le = {
  key: 0,
  class: "spdp-error-text"
}, se = { class: "spdp-card" }, oe = { class: "spdp-card-heading" }, ae = { class: "spdp-gates" }, ie = {
  class: "spdp-metrics",
  "aria-label": "SUPER PDP totals"
}, de = { class: "spdp-card spdp-activity-card" }, ue = { class: "spdp-card-heading spdp-activity-heading" }, re = { class: "spdp-filters" }, pe = ["value"], ce = { class: "spdp-table-wrap" }, ve = { class: "spdp-table" }, me = { key: 2 }, ge = { key: 3 }, fe = ["title"], _e = { key: 0 }, be = { class: "spdp-generated" }, ye = {
  key: 5,
  class: "spdp-loading",
  "aria-live": "polite"
}, g = window.Vue.computed, we = window.Vue.onMounted, ke = window.Vue.reactive, w = window.Vue.ref, Se = {
  __name: "SuperPdpSettings",
  setup(I) {
    const u = w(null), p = w(!0), k = w(!1), _ = w(""), v = ke({ direction: "", status: "" }), o = g(() => u.value?.health || { configuration: {}, local: {} }), d = g(() => o.value.configuration || {}), b = g(() => u.value?.activity || { total: 0, rows: [] }), M = g(() => Object.keys(o.value.local?.by_status || {}).sort()), S = g(() => d.value.credentials_configured ? o.value.remote ? o.value.remote.reachable ? { label: o.value.remote.company?.env === "production" ? "Production connected" : "Sandbox connected", className: "spdp-badge-ok" } : { label: "Unreachable", className: "spdp-badge-danger" } : { label: "Not checked", className: "spdp-badge-muted" } : { label: "Not configured", className: "spdp-badge-warning" }), F = g(() => d.value.invoiceshelf_company_configured ? d.value.selected_company_matches_configuration ? "Matched" : "Different company" : "Missing");
    async function f(a) {
      p.value = !0, k.value = a, _.value = "";
      try {
        const t = await window.axios.get("/api/v1/superpdp/dashboard", {
          params: {
            remote: a ? 1 : 0,
            direction: v.direction || void 0,
            status: v.status || void 0
          }
        });
        u.value = t.data;
      } catch (t) {
        _.value = t.response?.data?.message || t.message || "Unexpected request failure.";
      } finally {
        p.value = !1, k.value = !1;
      }
    }
    function P(a) {
      return o.value.local?.by_direction?.[a] || 0;
    }
    function y(a) {
      return a ? "Enabled" : "Disabled";
    }
    function A(a) {
      return a ? "Configured" : "Missing";
    }
    function h(a) {
      return a ? String(a).replaceAll("_", " ").replace(/\b\w/g, (t) => t.toUpperCase()) : "—";
    }
    function O(a) {
      return a.last_error || String(a.status).includes("failed") || a.status === "import_blocked" ? "spdp-status-danger" : ["submitted", "imported", "incoming_staged"].includes(a.status) ? "spdp-status-ok" : "spdp-status-neutral";
    }
    function V(a) {
      return a ? new Intl.DateTimeFormat(void 0, { dateStyle: "medium", timeStyle: "short" }).format(new Date(a)) : "—";
    }
    return we(() => f(!1)), (a, t) => {
      const C = q("router-link");
      return s(), i("div", B, [
        e("section", L, [
          e("div", null, [
            t[8] || (t[8] = e("p", { class: "spdp-kicker" }, "French electronic invoicing", -1)),
            t[9] || (t[9] = e("h2", null, "SUPER PDP", -1)),
            e("p", null, [
              t[6] || (t[6] = c(" Connection, automation and invoice exchange state for ", -1)),
              e("strong", null, n(u.value?.company?.name || "the selected company"), 1),
              t[7] || (t[7] = c(". ", -1))
            ])
          ]),
          e("div", $, [
            e("button", {
              class: "spdp-button spdp-button-secondary",
              disabled: p.value,
              onClick: t[0] || (t[0] = (l) => f(!1))
            }, " Refresh ", 8, z),
            e("button", {
              class: "spdp-button",
              disabled: p.value,
              onClick: t[1] || (t[1] = (l) => f(!0))
            }, n(k.value ? "Checking…" : "Check connection"), 9, T)
          ])
        ]),
        _.value ? (s(), i("div", j, [
          t[10] || (t[10] = e("strong", null, "Dashboard unavailable.", -1)),
          c(" " + n(_.value), 1)
        ])) : r("", !0),
        !p.value && u.value && !o.value.local?.migrated ? (s(), i("div", Q, " The SUPER PDP database migration is pending. Run the module migration before enabling it. ")) : r("", !0),
        !p.value && u.value && !d.value.invoiceshelf_company_configured ? (s(), i("div", H, [...t[11] || (t[11] = [
          c(" The InvoiceShelf company scope is not configured. Set ", -1),
          e("code", null, "SUPERPDP_INVOICESHELF_COMPANY_ID", -1),
          c(" before enabling polling or automation. ", -1)
        ])])) : !p.value && u.value && !d.value.selected_company_matches_configuration ? (s(), i("div", Y, " This is not the InvoiceShelf company configured for SUPER PDP. Switch company to view its synchronization state. ")) : r("", !0),
        u.value ? (s(), i("div", G, [
          e("section", J, [
            e("article", K, [
              e("div", W, [
                t[12] || (t[12] = e("h3", null, "Connection", -1)),
                e("span", {
                  class: m(["spdp-badge", S.value.className])
                }, n(S.value.label), 3)
              ]),
              e("dl", X, [
                e("div", null, [
                  t[13] || (t[13] = e("dt", null, "Credentials", -1)),
                  e("dd", null, n(A(d.value.credentials_configured)), 1)
                ]),
                e("div", null, [
                  t[14] || (t[14] = e("dt", null, "Endpoint", -1)),
                  e("dd", {
                    class: "spdp-truncate",
                    title: d.value.base_url
                  }, n(d.value.base_url), 9, Z)
                ]),
                o.value.remote ? (s(), i("div", ee, [
                  t[15] || (t[15] = e("dt", null, "Environment", -1)),
                  e("dd", null, n(o.value.remote.company?.env || "Unknown"), 1)
                ])) : r("", !0),
                o.value.remote ? (s(), i("div", te, [
                  t[16] || (t[16] = e("dt", null, "Remote company", -1)),
                  e("dd", null, n(o.value.remote.company?.formal_name || "Unavailable"), 1)
                ])) : r("", !0),
                o.value.remote ? (s(), i("div", ne, [
                  t[17] || (t[17] = e("dt", null, "Verification", -1)),
                  e("dd", null, n(o.value.remote.company_verification_status || "Unknown"), 1)
                ])) : r("", !0)
              ]),
              o.value.remote?.error ? (s(), i("p", le, n(o.value.remote.error), 1)) : r("", !0),
              t[18] || (t[18] = e("p", { class: "spdp-footnote" }, "Credentials are read from the server environment and are never returned here.", -1))
            ]),
            e("article", se, [
              e("div", oe, [
                t[19] || (t[19] = e("h3", null, "Automation gates", -1)),
                e("span", {
                  class: m(["spdp-badge", d.value.enabled ? "spdp-badge-ok" : "spdp-badge-muted"])
                }, n(d.value.enabled ? "Module enabled" : "Module disabled"), 3)
              ]),
              e("ul", ae, [
                e("li", null, [
                  t[20] || (t[20] = e("span", null, "Scheduled automation", -1)),
                  e("strong", null, n(y(d.value.automation_enabled)), 1)
                ]),
                e("li", null, [
                  t[21] || (t[21] = e("span", null, "Automatic submission", -1)),
                  e("strong", null, n(y(d.value.auto_submit)), 1)
                ]),
                e("li", null, [
                  t[22] || (t[22] = e("span", null, "Automatic Expense import", -1)),
                  e("strong", null, n(y(d.value.incoming_auto_import)), 1)
                ]),
                e("li", null, [
                  t[23] || (t[23] = e("span", null, "Production automation", -1)),
                  e("strong", null, n(y(d.value.production_automation_allowed)), 1)
                ]),
                e("li", null, [
                  t[24] || (t[24] = e("span", null, "Selected company scope", -1)),
                  e("strong", null, n(F.value), 1)
                ]),
                e("li", null, [
                  t[25] || (t[25] = e("span", null, "Queue", -1)),
                  e("strong", null, n(d.value.queue || "default"), 1)
                ]),
                e("li", null, [
                  t[26] || (t[26] = e("span", null, "Outgoing format", -1)),
                  e("strong", null, n(d.value.outgoing_format || "—"), 1)
                ])
              ])
            ])
          ]),
          e("section", ie, [
            e("article", null, [
              t[27] || (t[27] = e("span", null, "Outgoing", -1)),
              e("strong", null, n(P("out")), 1)
            ]),
            e("article", null, [
              t[28] || (t[28] = e("span", null, "Incoming", -1)),
              e("strong", null, n(P("in")), 1)
            ]),
            e("article", null, [
              t[29] || (t[29] = e("span", null, "Failures", -1)),
              e("strong", {
                class: m({ "spdp-danger": Number(o.value.local?.failures || 0) > 0 })
              }, n(o.value.local?.failures || 0), 3)
            ]),
            e("article", null, [
              t[30] || (t[30] = e("span", null, "Queued", -1)),
              e("strong", null, n(o.value.local?.queue_depth ?? "—"), 1)
            ]),
            e("article", null, [
              t[31] || (t[31] = e("span", null, "Failed jobs", -1)),
              e("strong", {
                class: m({ "spdp-danger": Number(o.value.local?.failed_queue_jobs || 0) > 0 })
              }, n(o.value.local?.failed_queue_jobs ?? "—"), 3)
            ])
          ]),
          e("section", de, [
            e("div", ue, [
              e("div", null, [
                t[32] || (t[32] = e("h3", null, "Recent exchange activity", -1)),
                e("p", null, n(b.value.total) + " matching synchronization record" + n(b.value.total === 1 ? "" : "s"), 1)
              ]),
              e("div", re, [
                e("label", null, [
                  t[34] || (t[34] = e("span", null, "Direction", -1)),
                  E(e("select", {
                    "onUpdate:modelValue": t[2] || (t[2] = (l) => v.direction = l),
                    onChange: t[3] || (t[3] = (l) => f(!1))
                  }, [...t[33] || (t[33] = [
                    e("option", { value: "" }, "All", -1),
                    e("option", { value: "out" }, "Outgoing", -1),
                    e("option", { value: "in" }, "Incoming", -1)
                  ])], 544), [
                    [D, v.direction]
                  ])
                ]),
                e("label", null, [
                  t[37] || (t[37] = e("span", null, "Status", -1)),
                  E(e("select", {
                    "onUpdate:modelValue": t[4] || (t[4] = (l) => v.status = l),
                    onChange: t[5] || (t[5] = (l) => f(!1))
                  }, [
                    t[35] || (t[35] = e("option", { value: "" }, "All", -1)),
                    t[36] || (t[36] = e("option", { value: "failed" }, "Failures", -1)),
                    (s(!0), i(U, null, N(M.value, (l) => (s(), i("option", {
                      key: l,
                      value: l
                    }, n(h(l)), 9, pe))), 128))
                  ], 544), [
                    [D, v.status]
                  ])
                ])
              ])
            ]),
            e("div", ce, [
              e("table", ve, [
                t[39] || (t[39] = e("thead", null, [
                  e("tr", null, [
                    e("th", null, "Direction"),
                    e("th", null, "InvoiceShelf"),
                    e("th", null, "Local state"),
                    e("th", null, "SUPER PDP state"),
                    e("th", null, "Last update")
                  ])
                ], -1)),
                e("tbody", null, [
                  (s(!0), i(U, null, N(b.value.rows, (l) => (s(), i("tr", {
                    key: l.id
                  }, [
                    e("td", null, [
                      e("span", {
                        class: m(["spdp-direction", `spdp-direction-${l.direction}`])
                      }, n(l.direction === "in" ? "Incoming" : "Outgoing"), 3)
                    ]),
                    e("td", null, [
                      l.invoice_id ? (s(), R(C, {
                        key: 0,
                        to: `/admin/invoices/${l.invoice_id}/view`
                      }, {
                        default: x(() => [
                          c("Invoice #" + n(l.invoice_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : l.expense_id ? (s(), R(C, {
                        key: 1,
                        to: `/admin/expenses/${l.expense_id}/edit`
                      }, {
                        default: x(() => [
                          c("Expense #" + n(l.expense_id), 1)
                        ]),
                        _: 2
                      }, 1032, ["to"])) : (s(), i("span", me, "Sync #" + n(l.id), 1)),
                      l.superpdp_invoice_id ? (s(), i("small", ge, "Remote #" + n(l.superpdp_invoice_id), 1)) : r("", !0)
                    ]),
                    e("td", null, [
                      e("span", {
                        class: m(["spdp-status", O(l)])
                      }, n(h(l.status)), 3),
                      l.last_error ? (s(), i("small", {
                        key: 0,
                        class: "spdp-row-error",
                        title: l.last_error
                      }, n(l.last_error), 9, fe)) : r("", !0)
                    ]),
                    e("td", null, n(l.remote_status || "—"), 1),
                    e("td", null, n(V(l.last_synced_at || l.updated_at)), 1)
                  ]))), 128)),
                  b.value.rows.length === 0 ? (s(), i("tr", _e, [...t[38] || (t[38] = [
                    e("td", {
                      colspan: "5",
                      class: "spdp-empty"
                    }, "No synchronization records match these filters.", -1)
                  ])])) : r("", !0)
                ])
              ])
            ])
          ]),
          e("p", be, "Updated " + n(V(u.value.generated_at)) + ". Configuration changes remain server-managed.", 1)
        ])) : p.value ? (s(), i("div", ye, "Loading SUPER PDP status…")) : r("", !0)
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
    component: Se,
    meta: {
      isOwner: !0,
      requiresAuth: !0
    }
  });
});
