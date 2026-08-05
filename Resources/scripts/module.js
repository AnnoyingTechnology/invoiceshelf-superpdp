import SuperPdpSettings from './SuperPdpSettings.vue'

window.InvoiceShelf.addMessages({
  en: {
    superpdp: {
      navigation: 'SUPER PDP',
    },
  },
  fr: {
    superpdp: {
      navigation: 'SUPER PDP',
    },
  },
})

window.InvoiceShelf.booting((_app, router) => {
  router.addRoute('settings', {
    path: 'superpdp',
    name: 'superpdp.settings',
    component: SuperPdpSettings,
    meta: {
      isOwner: true,
      requiresAuth: true,
    },
  })
})
