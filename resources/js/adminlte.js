/**
 * AdminLTE 4 + Bootstrap 5 entry point.
 *
 * Published by `php artisan adminlte:install`. Add this file to your
 * vite.config.js input array, then `npm run dev` / `npm run build`.
 */

// Bootstrap (provides dropdowns, modals, tooltips, offcanvas, etc.)
import 'bootstrap'

// OverlayScrollbars — AdminLTE uses it for the sidebar scroller (optional)
import { OverlayScrollbars } from 'overlayscrollbars'

// AdminLTE plugins (PushMenu, Treeview, CardWidget, FullScreen, DirectChat,
// Layout, accessibility). The data-lte-* API is wired on DOMContentLoaded.
import 'admin-lte'
import './api-client'

/**
 * Initialise an optional plugin only when its global is present.
 * Plugin libraries (ApexCharts, jsVectorMap, FullCalendar, Sortable,
 * Flatpickr, Tom Select, Tabulator, Quill) are loaded lazily via the
 * @pluginScripts directive as global <script> tags, so we feature-detect
 * before touching them.
 */
function whenReady(fn) {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', fn)
  } else {
    fn()
  }
}

function setGymControlFavicon() {
  fetch('/configuracoes/theme', { headers: { Accept: 'application/json' } })
    .then((response) => response.ok ? response.json() : null)
    .then((theme) => {
      if (!theme) return
      const favicon = document.querySelector('link[rel="icon"]') || document.createElement('link')
      favicon.rel = 'icon'
      favicon.href = theme.favicon_url
      document.head.appendChild(favicon)
      document.querySelectorAll('.brand-image').forEach((image) => {
        image.style.display = theme.logo_url ? '' : 'none'
        if (theme.logo_url) {
          image.src = theme.logo_url
          image.alt = theme.company_name || 'Logo da academia'
        }
      })
      document.querySelectorAll('.brand-text').forEach((brand) => {
        brand.innerHTML = theme.logo_url
          ? ''
          : '<span class="gym-brand-project">Gym</span><span class="gym-brand-control">Control</span>'
      })
      Object.entries(theme.colors || {}).forEach(([key, value]) => {
        document.documentElement.style.setProperty('--gym-' + key.replace('_color', ''), value)
      })
      const iconByText = { Dashboard: 'icon_dashboard', Alunos: 'icon_students', Instrutores: 'icon_teachers', Funcionários: 'icon_employees', Unidades: 'icon_units', Planos: 'icon_plans', Matrículas: 'icon_enrollments', Financeiro: 'icon_financial', Comunicação: 'icon_communication', Comunicados: 'icon_announcements', Mensagens: 'icon_messages', Relatórios: 'icon_reports', Presença: 'icon_attendance', Exercícios: 'icon_exercises', 'Fichas de treino': 'icon_workout_plans', 'Avaliações físicas': 'icon_assessments', Perfil: 'icon_profile' }
      document.querySelectorAll('.app-sidebar .nav-link').forEach((link) => {
        const label = link.querySelector('.nav-label')?.textContent.trim() || link.textContent.trim().replace(/\s+$/, '')
        const icon = link.querySelector('.nav-icon')
        const configured = theme.icons?.[iconByText[label]]
        if (icon && configured) icon.className = configured + ' nav-icon'
      })
    }).catch(() => {})
}

function initPwa() {
  if (!document.querySelector('link[rel="manifest"]')) {
    const manifest = document.createElement('link')
    manifest.rel = 'manifest'
    manifest.href = '/manifest.webmanifest'
    document.head.appendChild(manifest)
  }

  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.getRegistrations()
      .then((registrations) => Promise.all(registrations.map((registration) => registration.unregister())))
      .then(() => 'caches' in window ? caches.keys().then((keys) => Promise.all(keys.map((key) => caches.delete(key)))) : null)
      .catch(() => {})
  }
}

// Keep the user's fullscreen preference while navigating through the app.
// The browser still controls when fullscreen can be entered again (usually
// it requires a user gesture after a full page reload).
function initFullscreenPersistence() {
  const storageKey = 'gymcontrol.adminlte.fullscreen'
  const toggle = document.querySelector('[data-lte-toggle="fullscreen"]')
  if (!toggle) return

  const setPreference = (enabled) => {
    try {
      if (enabled) {
        localStorage.setItem(storageKey, 'true')
      } else {
        localStorage.removeItem(storageKey)
      }
    } catch (e) {
      console.warn('AdminLTE: fullscreen preference could not be saved', e)
    }
  }

  toggle.addEventListener('click', () => {
    window.setTimeout(() => {
      setPreference(Boolean(document.fullscreenElement))
    }, 0)
  })

  document.addEventListener('fullscreenchange', () => {
    setPreference(Boolean(document.fullscreenElement))
  })

}

function parseConfig(el, attr) {
  const raw = el.getAttribute(attr)
  if (!raw) return {}
  try {
    return JSON.parse(raw)
  } catch (e) {
    console.warn('AdminLTE: invalid JSON in', attr, e)
    return {}
  }
}

// --- ApexCharts ------------------------------------------------------------
function initCharts() {
  if (typeof window.ApexCharts === 'undefined') return
  document.querySelectorAll('[data-apexchart]').forEach((el) => {
    if (el.dataset.apexchartReady) return
    const config = parseConfig(el, 'data-apexchart-config')
    try {
      new window.ApexCharts(el, config).render()
      el.dataset.apexchartReady = 'true'
    } catch (e) {
      console.warn('AdminLTE: ApexCharts init failed (check the chart config)', e)
    }
  })
}

// --- jsVectorMap -----------------------------------------------------------
function initVectorMaps() {
  if (typeof window.jsVectorMap === 'undefined') return
  document.querySelectorAll('[data-jsvectormap]').forEach((el) => {
    if (el.dataset.jsvectormapReady || !el.id) return
    const config = parseConfig(el, 'data-jsvectormap-config')
    try {
      new window.jsVectorMap({ selector: '#' + el.id, ...config })
      el.dataset.jsvectormapReady = 'true'
    } catch (e) {
      console.warn('AdminLTE: jsVectorMap init failed (is the map data file loaded?)', e)
    }
  })
}

// --- FullCalendar ----------------------------------------------------------
function initCalendars() {
  if (typeof window.FullCalendar === 'undefined') return
  document.querySelectorAll('[data-fullcalendar]').forEach((el) => {
    if (el.dataset.fullcalendarReady) return
    const config = parseConfig(el, 'data-fullcalendar-config')
    new window.FullCalendar.Calendar(el, config).render()
    el.dataset.fullcalendarReady = 'true'
  })
}

// --- SortableJS (generic lists + kanban boards) ----------------------------
function initSortables() {
  if (typeof window.Sortable === 'undefined') return

  // Generic sortable lists — items in the same group can be dragged between lists.
  document.querySelectorAll('[data-sortable]').forEach((el) => {
    if (el.dataset.sortableReady) return
    const options = parseConfig(el, 'data-sortable-options')
    window.Sortable.create(el, { animation: 150, ...options })
    el.dataset.sortableReady = 'true'
  })

  // Kanban boards — every lane shares one group so cards move between lanes.
  document.querySelectorAll('[data-sortable-kanban]').forEach((board) => {
    board.querySelectorAll('[data-sortable-group]').forEach((lane) => {
      if (lane.dataset.sortableReady) return
      window.Sortable.create(lane, {
        group: 'kanban-' + (board.id || 'board'),
        animation: 150,
      })
      lane.dataset.sortableReady = 'true'
    })
  })
}

// --- Flatpickr (date/time pickers) -----------------------------------------
function initDatePickers() {
  if (typeof window.flatpickr === 'undefined') return
  document.querySelectorAll('[data-flatpickr]').forEach((el) => {
    if (el.dataset.flatpickrReady) return
    window.flatpickr(el, parseConfig(el, 'data-flatpickr-config'))
    el.dataset.flatpickrReady = 'true'
  })
}

// --- Tom Select (searchable selects) ---------------------------------------
function initTomSelects() {
  if (typeof window.TomSelect === 'undefined') return
  document.querySelectorAll('[data-tom-select]').forEach((el) => {
    if (el.dataset.tomSelectReady) return
    try {
      new window.TomSelect(el, parseConfig(el, 'data-tom-select-config'))
      el.dataset.tomSelectReady = 'true'
    } catch (e) {
      console.warn('AdminLTE: Tom Select init failed', e)
    }
  })
}

// --- Tabulator (data tables) ------------------------------------------------
function initDatatables() {
  if (typeof window.Tabulator === 'undefined') return
  document.querySelectorAll('[data-tabulator-config]').forEach((el) => {
    if (el.dataset.tabulatorReady) return
    try {
      new window.Tabulator(el, parseConfig(el, 'data-tabulator-config'))
      el.dataset.tabulatorReady = 'true'
    } catch (e) {
      console.warn('AdminLTE: Tabulator init failed (check the column/data config)', e)
    }
  })
}

// --- Quill (rich text editor) -----------------------------------------------
// The <x-adminlte-editor> component renders an empty div plus a hidden input
// that carries the value to the server. Quill owns the div; we mirror its HTML
// back into the input on every change so a normal form POST submits it.
function initEditors() {
  if (typeof window.Quill === 'undefined') return
  document.querySelectorAll('[data-quill]').forEach((el) => {
    if (el.dataset.quillReady) return

    const target = document.querySelector(el.getAttribute('data-quill-target'))
    let quill
    try {
      quill = new window.Quill(el, parseConfig(el, 'data-quill-config'))
    } catch (e) {
      console.warn('AdminLTE: Quill init failed', e)
      return
    }

    // Seed the editor with the current value (old input or the model's value).
    if (target && target.value) {
      quill.clipboard.dangerouslyPasteHTML(target.value)
    }

    if (target) {
      const sync = () => {
        // An empty Quill still reports '<p><br></p>'; store '' instead so
        // `required` and `nullable` validation behave as expected.
        target.value = quill.getText().trim() === '' ? '' : quill.root.innerHTML
      }
      quill.on('text-change', sync)
      // Catch programmatic changes that don't emit text-change.
      el.closest('form')?.addEventListener('submit', sync)
    }

    el.dataset.quillReady = 'true'
  })
}

// --- Sidebar treeview a11y --------------------------------------------------
// AdminLTE's Treeview toggles .menu-open on the <li>; mirror that state onto
// the toggle link's aria-expanded so screen readers track open/closed submenus.
function initTreeviewA11y() {
  const sidebar = document.querySelector('.app-sidebar')
  if (!sidebar || typeof MutationObserver === 'undefined') return
  const observer = new MutationObserver((mutations) => {
    mutations.forEach((m) => {
      const link = m.target.querySelector(':scope > a.nav-link[aria-expanded]')
      if (link) link.setAttribute('aria-expanded', m.target.classList.contains('menu-open') ? 'true' : 'false')
    })
  })
  sidebar.querySelectorAll('li.nav-item').forEach((li) => {
    if (li.querySelector(':scope > ul.nav-treeview')) {
      observer.observe(li, { attributes: true, attributeFilter: ['class'] })
    }
  })
}

// --- ViaCEP ---------------------------------------------------------------
function initViaCep() {
  document.querySelectorAll('form[data-viacep]').forEach((form) => {
    const zip = form.elements.namedItem('zip_code')
    if (!zip || zip.dataset.viacepReady) return

    const fields = ['address', 'neighborhood', 'city', 'state']
    const status = document.createElement('small')
    status.className = 'form-text'
    zip.closest('.form-group, .col-md-2, .col-md-3, .col-md-4, .mb-3')?.append(status)

    const lookup = async () => {
      const cep = zip.value.replace(/\D/g, '')
      if (cep.length !== 8) return

      status.textContent = 'Consultando CEP...'
      status.className = 'form-text text-muted'

      try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`)
        const data = await response.json()
        if (data.erro) throw new Error('CEP não encontrado')

        fields.forEach((field) => {
          const input = form.elements.namedItem(field)
          if (input && data[field === 'address' ? 'logradouro' : field === 'neighborhood' ? 'bairro' : field === 'city' ? 'localidade' : 'uf']) {
            input.value = data[field === 'address' ? 'logradouro' : field === 'neighborhood' ? 'bairro' : field === 'city' ? 'localidade' : 'uf']
          }
        })
        status.textContent = 'Endereço preenchido automaticamente.'
        status.className = 'form-text text-success'
      } catch (error) {
        status.textContent = 'CEP não encontrado.'
        status.className = 'form-text text-danger'
      }
    }

    zip.addEventListener('blur', lookup)
    zip.addEventListener('input', () => {
      zip.value = zip.value.replace(/\D/g, '').slice(0, 8)
    })
    zip.dataset.viacepReady = 'true'
  })
}

function formatCurrency(value) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}

async function initApiDashboard() {
  const dashboard = document.querySelector('[data-api-dashboard]')
  if (!dashboard || !window.GymControlApi?.token) return

  try {
    const payload = await window.GymControlApi.request('/dashboard/summary')
    const metrics = payload.data || {}
    dashboard.querySelector('[data-api-metric="students.active"]')?.replaceChildren(String(metrics.students?.active ?? 0))
    dashboard.querySelector('[data-api-metric="students.inactive"]')?.replaceChildren(String(metrics.students?.inactive ?? 0))
    dashboard.querySelector('[data-api-metric="teachers_active"]')?.replaceChildren(String(metrics.teachers_active ?? 0))
    dashboard.querySelector('[data-api-metric="enrollments_active"]')?.replaceChildren(String(metrics.enrollments_active ?? 0))
    dashboard.querySelector('[data-api-metric="monthly_revenue"]')?.replaceChildren(formatCurrency(metrics.monthly_revenue ?? 0))
  } catch (error) {
    console.warn('GymControl: API dashboard indisponível; mantendo dados da página.', error)
  }
}

function formatApiDate(value) {
  if (!value) return 'Imediata'
  return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value))
}

async function initApiAnnouncements() {
  const table = document.querySelector('[data-api-announcements]')
  const body = table?.querySelector('[data-api-announcements-body]')
  if (!body || !window.GymControlApi?.token) return

  try {
    const form = document.querySelector('form[action*="announcements"]')
    const query = new URLSearchParams(form ? new FormData(form) : window.location.search)
    const page = new URLSearchParams(window.location.search).get('page')
    if (page) query.set('page', page)
    const payload = await window.GymControlApi.request(`/announcements${query.toString() ? `?${query.toString()}` : ''}`)
    const announcements = payload.data || []
    body.replaceChildren(...announcements.map((announcement) => {
      const row = document.createElement('tr')
      const destination = announcement.unit_id ? `Unidade #${announcement.unit_id}` : 'Todas'
      const status = announcement.active ? 'Ativo' : 'Inativo'
      row.innerHTML = `
        <td>${escapeHtml(announcement.title)}</td>
        <td>${escapeHtml(destination)}</td>
        <td>${escapeHtml(announcement.target_role === 'all' || !announcement.target_role ? 'Todos' : announcement.target_role)}</td>
        <td><span class="status-pill status-pill-${announcement.active ? 'success' : 'neutral'}">${status}</span></td>
        <td>${formatApiDate(announcement.start_at)}</td>
        <td class="text-end"><a href="/announcements/${announcement.id}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Visualizar</a></td>`
      return row
    }))
  } catch (error) {
    console.warn('GymControl: comunicados via API indisponíveis; mantendo dados da página.', error)
  }
}

async function initApiMessages() {
  const table = document.querySelector('[data-api-messages]')
  const body = table?.querySelector('[data-api-messages-body]')
  if (!body || !window.GymControlApi?.token) return

  try {
    const query = new URLSearchParams(window.location.search)
    const payload = await window.GymControlApi.request(`/messages${query.toString() ? `?${query.toString()}` : ''}`)
    const messages = payload.data || []
    body.replaceChildren(...messages.map((message) => {
      const row = document.createElement('tr')
      const sender = message.sender?.name || '-'
      const recipient = message.recipient?.name || (message.audience === 'all' ? 'Todos' : (message.audience || '-'))
      const isOwnMessage = Number(message.sender?.id) === Number(window.gymControlUserId)
      const status = isOwnMessage && message.is_read ? 'Enviada' : (message.is_read ? 'Lida' : 'Não lida')
      const statusClass = isOwnMessage && message.is_read ? 'primary' : (message.is_read ? 'success' : 'warning')
      row.innerHTML = `
        <td>${escapeHtml(message.subject)}</td>
        <td>${escapeHtml(sender)}</td>
        <td>${escapeHtml(recipient)}</td>
        <td><span class="status-pill status-pill-${statusClass}">${status}</span></td>
        <td>${formatApiDate(message.created_at)}</td>
        <td class="text-end"><a href="/messages/${message.id}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Visualizar</a></td>`
      return row
    }))
  } catch (error) {
    console.warn('GymControl: mensagens via API indisponíveis; mantendo dados da página.', error)
  }
}

async function initApiStudents() {
  const table = document.querySelector('[data-api-students]')
  const body = table?.querySelector('[data-api-students-body]')
  if (!body || !window.GymControlApi?.token) return

  try {
    const form = document.querySelector('form[action*="students"]')
    const query = new URLSearchParams(form ? new FormData(form) : window.location.search)
    const page = new URLSearchParams(window.location.search).get('page')
    if (page) query.set('page', page)
    const payload = await window.GymControlApi.request(`/students${query.toString() ? `?${query.toString()}` : ''}`)
    const students = payload.data || []
    body.replaceChildren(...students.map((student) => {
      const row = document.createElement('tr')
      const user = student.user || {}
      const active = user.active === true
      row.innerHTML = `
        <td data-label="Nome">${escapeHtml(user.name || '-')}</td>
        <td data-label="CPF">${escapeHtml(student.cpf || '-')}</td>
        <td data-label="E-mail">${escapeHtml(user.email || '-')}</td>
        <td data-label="Telefone">${escapeHtml(student.phone || '-')}</td>
        <td data-label="Unidade">${escapeHtml(user.unit?.name || '-')}</td>
        <td data-label="Status"><span class="badge text-bg-${active ? 'success' : 'secondary'}">${active ? 'Ativo' : 'Inativo'}</span></td>
        <td data-label="Ações" class="text-end"><a href="/students/${student.id}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Visualizar</a></td>`
      return row
    }))
  } catch (error) {
    console.warn('GymControl: alunos via API indisponíveis; mantendo dados da página.', error)
  }
}

async function initApiFinancial() {
  const table = document.querySelector('[data-api-financial]')
  const body = table?.querySelector('[data-api-financial-body]')
  if (!body || !window.GymControlApi?.token) return

  try {
    const form = document.querySelector('form[action*="financial"]')
    const values = form ? new FormData(form) : new FormData()
    const query = new URLSearchParams(values)
    const page = new URLSearchParams(window.location.search).get('page')
    if (page) query.set('page', page)
    if (query.has('transaction_type')) {
      query.set('type', query.get('transaction_type') || '')
      query.delete('transaction_type')
    }
    const payload = await window.GymControlApi.request(`/financial-transactions?${query.toString()}`)
    const transactions = payload.data || []
    body.replaceChildren(...transactions.map((transaction) => {
      const row = document.createElement('tr')
      const status = transaction.status === 'paid' ? 'Pago' : transaction.status === 'overdue' ? 'Em atraso' : 'Pendente'
      const statusClass = transaction.status === 'paid' ? 'paid' : transaction.status === 'overdue' ? 'overdue' : 'pending'
      const student = transaction.student?.name || transaction.unit?.name || '-'
      const amount = formatCurrency(Number(transaction.amount || 0))
      row.innerHTML = `
        <td>${escapeHtml(transaction.description)}</td>
        <td>${escapeHtml(student)}</td>
        <td>${transaction.due_date ? new Intl.DateTimeFormat('pt-BR').format(new Date(`${transaction.due_date}T00:00:00`)) : '-'}</td>
        <td>${amount}</td>
        <td><span class="financial-status financial-status-${statusClass}">${status}</span></td>
        <td class="text-end">
          ${transaction.status !== 'paid' && transaction.status !== 'cancelled' ? `<a href="/financial/${transaction.id}/receive" class="btn btn-sm btn-success"><i class="bi bi-cash-coin"></i> Receber</a>` : ''}
          <a href="/financial/${transaction.id}" class="btn btn-sm btn-outline-primary">Visualizar</a>
        </td>`
      return row
    }))
  } catch (error) {
    console.warn('GymControl: financeiro via API indisponível; mantendo dados da página.', error)
  }
}

function escapeHtml(value) {
  const element = document.createElement('span')
  element.textContent = value ?? ''
  return element.innerHTML
}

async function initApiNavbar() {
  if (!window.GymControlApi?.token) return

  const messagesRoot = document.querySelector('[data-api-navbar-messages]')
  const notificationsRoot = document.querySelector('[data-api-navbar-notifications]')

  try {
    const payload = await window.GymControlApi.request('/messages')
    const unreadMessages = (payload.data || []).filter((message) => !message.is_read)
    const messages = unreadMessages.slice(0, 5)
    if (messagesRoot) {
      const count = payload.unread_count ?? unreadMessages.length
      messagesRoot.querySelector('[data-api-navbar-messages-header]').textContent = `${count} mensagem(ns) não lida(s)`
      const badge = messagesRoot.querySelector('[data-api-navbar-messages-badge]')
      badge.textContent = count > 99 ? '99+' : String(count)
      badge.classList.toggle('d-none', count === 0)
      const list = messagesRoot.querySelector('[data-api-navbar-messages-list]')
      list.replaceChildren(...(messages.length ? messages.map((message) => {
        const link = document.createElement('a')
        link.href = `/messages/${message.id}`
        link.className = 'dropdown-item'
        link.innerHTML = `<i class="bi bi-chat-left-text text-primary me-2"></i>${escapeHtml(message.subject)}<small class="d-block text-secondary ms-4">De: ${escapeHtml(message.sender?.name || '-')}</small><span class="float-end text-secondary fs-7">${formatApiDate(message.created_at)}</span>`
        return link
      }) : [Object.assign(document.createElement('span'), { className: 'dropdown-item text-secondary', textContent: 'Nenhuma mensagem nova.' })]))
    }
  } catch (error) {
    console.warn('GymControl: mensagens do menu indisponíveis.', error)
  }

  try {
    const payload = await window.GymControlApi.request('/notifications')
    const notifications = (payload.data || []).filter((notification) => !notification.read_at).slice(0, 5)
    if (notificationsRoot) {
      const count = notifications.length
      notificationsRoot.querySelector('[data-api-navbar-notifications-header]').textContent = `${count} notificação(ões) não lida(s)`
      const badge = notificationsRoot.querySelector('[data-api-navbar-notifications-badge]')
      badge.textContent = count > 99 ? '99+' : String(count)
      badge.classList.toggle('d-none', count === 0)
      const list = notificationsRoot.querySelector('[data-api-navbar-notifications-list]')
      list.replaceChildren(...(notifications.length ? notifications.map((notification) => {
        const link = document.createElement('a')
        const announcementId = notification.data?.announcement_id
        const targetUrl = notification.data?.type === 'announcement' && announcementId
          ? `/announcements/${announcementId}`
          : (notification.data?.url || null)
        link.href = targetUrl || '#'
        link.className = 'dropdown-item'
        link.innerHTML = `<i class="bi bi-bell text-warning me-2"></i>${escapeHtml(notification.data?.title || 'Nova notificação')}<small class="d-block text-secondary ms-4">${escapeHtml(notification.data?.message || '')}</small><span class="float-end text-secondary fs-7">${formatApiDate(notification.created_at)}</span>`
        link.addEventListener('click', async (event) => {
          event.preventDefault()
          await window.GymControlApi.request(`/notifications/${notification.id}/read`, { method: 'POST' })
          if (targetUrl) {
            window.location.href = targetUrl
          } else {
            link.remove()
          }
        })
        return link
      }) : [Object.assign(document.createElement('span'), { className: 'dropdown-item text-secondary', textContent: 'Nenhuma notificação nova.' })]))
    }
  } catch (error) {
    console.warn('GymControl: notificações do menu indisponíveis.', error)
  }
}

whenReady(() => {
  setGymControlFavicon()
  initPwa()
  initFullscreenPersistence()
  // Wire OverlayScrollbars to the sidebar (matches the AdminLTE demo behaviour)
  const sidebar = document.querySelector('.sidebar-wrapper')
  if (sidebar && window.innerWidth > 992) {
    OverlayScrollbars(sidebar, {
      scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
    })
  }

  initCharts()
  initVectorMaps()
  initCalendars()
  initSortables()
  initDatePickers()
  initTomSelects()
  initDatatables()
  initEditors()
  initTreeviewA11y()
  initViaCep()
  initApiDashboard()
  initApiAnnouncements()
  initApiMessages()
  initApiStudents()
  initApiFinancial()
  initApiNavbar()
})
