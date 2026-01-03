// Admin Dashboard Logic
(async function () {
  const $loginSection = document.getElementById('login-section')
  const $dashboard = document.getElementById('dashboard-section')
  const $loginForm = document.getElementById('login-form')
  const $email = document.getElementById('login-email')
  const $pass = document.getElementById('login-password')
  const $loginMsg = document.getElementById('login-msg')
  const $btnLogout = document.getElementById('btn-logout')

  const $yearsTbody = document.querySelector('#years-table tbody')
  const $yearsMsg = document.getElementById('years-msg')
  const $eventsTbody = document.querySelector('#events-table-admin tbody')
  const $eventsMsg = document.getElementById('events-msg')

  // Event form
  const $createForm = document.getElementById('create-event-form')
  const $createYear = document.getElementById('create-academic-year')
  const $createTitle = document.getElementById('create-title')
  const $createType = document.getElementById('create-type')
  const $createStart = document.getElementById('create-start')
  const $createEnd = document.getElementById('create-end')
  const $createDesc = document.getElementById('create-desc')

  // Year form
  const $createYearForm = document.getElementById('create-year-form')
  const $yearName = document.getElementById('year-name')
  const $yearStart = document.getElementById('year-start')
  const $yearEnd = document.getElementById('year-end')

  function formatDate(s) {
    if (!s) return '—'
    return s.replace('T', ' ').split('.')[0]
  }

  function showDashboard() {
    $loginSection.style.display = 'none'
    $dashboard.style.display = 'block'
  }

  function showLogin() {
    $loginSection.style.display = 'block'
    $dashboard.style.display = 'none'
  }

  async function fetchYearsAndEvents() {
    $yearsMsg.textContent = ''
    $eventsMsg.textContent = ''
    $yearsTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#666;">Chargement...</td></tr>'
    $eventsTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#666;">Chargement...</td></tr>'

    const yResp = await window.API.adminFetch('/admin/years')
    const eResp = await window.API.adminFetch('/admin/events?per_page=1000')

    if (!yResp.ok) {
      $yearsTbody.innerHTML = ''
      $yearsMsg.textContent = yResp.data?.message || 'Erreur de chargement'
    } else {
      const listY = yResp.data?.data ? yResp.data.data : yResp.data
      if (!listY || listY.length === 0) {
        $yearsTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#666;">Aucune année académique</td></tr>'
      } else {
        $yearsTbody.innerHTML = listY.map(y => `
          <tr>
            <td><strong>${y.id}</strong></td>
            <td>${y.name}</td>
            <td>${y.start_date || '—'}</td>
            <td>${y.end_date || '—'}</td>
            <td>${y.is_current ? '<span style="color:#10b981;font-weight:600;">✓ Oui</span>' : '<span style="color:#9ca3af;">Non</span>'}</td>
            <td>${y.is_open ? '<span style="color:#10b981;font-weight:600;">Ouvert</span>' : '<span style="color:#ef4444;font-weight:600;">Fermé</span>'}</td>
            <td>
              <button data-action="set-current" data-id="${y.id}">Définir en cours</button>
              <button data-action="toggle-open" data-id="${y.id}">${y.is_open ? 'Fermer' : 'Ouvrir'}</button>
            </td>
          </tr>`).join('')
      }
      // Populate year select for event creation
      $createYear.innerHTML = '<option value="">-- Sélectionner --</option>' + listY.map(y => `<option value="${y.id}">${y.name}</option>`).join('')
    }

    if (!eResp.ok) {
      $eventsTbody.innerHTML = ''
      $eventsMsg.textContent = eResp.data?.message || 'Erreur de chargement'
    } else {
      const listE = eResp.data?.data ? eResp.data.data : eResp.data
      if (!listE || listE.length === 0) {
        $eventsTbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#666;">Aucun événement</td></tr>'
      } else {
        $eventsTbody.innerHTML = listE.map(ev => `
          <tr>
            <td><strong>${ev.id}</strong></td>
            <td>${ev.title}</td>
            <td><span style="background:#e0e7ff;color:#4338ca;padding:2px 8px;border-radius:4px;font-size:12px;">${ev.type}</span></td>
            <td>${formatDate(ev.start_at)}</td>
            <td>${formatDate(ev.end_at)}</td>
            <td>${ev.academic_year ? ev.academic_year.name : (ev.academicYear ? ev.academicYear.name : '—')}</td>
            <td>
              <button data-action="delete-event" data-id="${ev.id}">Supprimer</button>
            </td>
          </tr>`).join('')
      }
    }
  }

  // Login form submit
  $loginForm.addEventListener('submit', async (ev) => {
    ev.preventDefault()
    $loginMsg.textContent = ''
    const email = $email.value.trim()
    const password = $pass.value
    try {
      const r = await window.API.adminFetch('/admin/login', {
        method: 'POST',
        body: JSON.stringify({ email, password })
      })
      if (!r.ok) {
        $loginMsg.textContent = r.data?.message || 'Erreur de connexion'
        return
      }
      const token = r.data.token || (r.data.data && r.data.data.token)
      if (!token) {
        $loginMsg.textContent = 'Aucun token reçu'
        return
      }
      localStorage.setItem('admin_token', token)
      showDashboard()
      await fetchYearsAndEvents()
    } catch (err) {
      $loginMsg.textContent = 'Erreur réseau'
    }
  })

  // Logout
  $btnLogout.addEventListener('click', async () => {
    try {
      await window.API.adminFetch('/admin/logout', { method: 'POST' })
    } catch (e) {}
    localStorage.removeItem('admin_token')
    showLogin()
  })

  // Actions on years / events (delegation)
  document.addEventListener('click', async (e) => {
    const btn = e.target
    const action = btn.getAttribute('data-action')
    const id = btn.getAttribute('data-id')
    if (!action) return

    if (action === 'set-current') {
      if (!confirm('Définir cette année comme année en cours ?')) return
      const r = await window.API.adminFetch(`/admin/years/${id}/set-current`, { method: 'POST' })
      if (!r.ok) alert(r.data?.message || 'Erreur')
      await fetchYearsAndEvents()
    }

    if (action === 'toggle-open') {
      const r = await window.API.adminFetch(`/admin/years/${id}/toggle-open`, { method: 'POST' })
      if (!r.ok) alert(r.data?.message || 'Erreur')
      await fetchYearsAndEvents()
    }

    if (action === 'delete-event') {
      if (!confirm('Supprimer cet événement ?')) return
      const r = await window.API.adminFetch(`/admin/events/${id}`, { method: 'DELETE' })
      if (!r.ok) alert(r.data?.message || 'Erreur')
      await fetchYearsAndEvents()
    }
  })

  // Create event form
  $createForm.addEventListener('submit', async (e) => {
    e.preventDefault()
    const payload = {
      academic_year_id: $createYear.value,
      title: $createTitle.value,
      type: $createType.value,
      start_at: $createStart.value ? $createStart.value.replace('T', ' ') + ':00' : null,
      end_at: $createEnd.value ? $createEnd.value.replace('T', ' ') + ':00' : null,
      description: $createDesc.value || null
    }
    const r = await window.API.adminFetch('/admin/events', { method: 'POST', body: JSON.stringify(payload) })
    if (!r.ok) {
      alert(r.data?.message || JSON.stringify(r.data?.errors) || 'Erreur création')
    } else {
      $createTitle.value = ''
      $createType.value = ''
      $createStart.value = ''
      $createEnd.value = ''
      $createDesc.value = ''
      await fetchYearsAndEvents()
    }
  })

  // Create academic year form
  $createYearForm.addEventListener('submit', async (e) => {
    e.preventDefault()
    const payload = {
      name: $yearName.value,
      start_date: $yearStart.value || null,
      end_date: $yearEnd.value || null
    }
    const r = await window.API.adminFetch('/admin/years', { method: 'POST', body: JSON.stringify(payload) })
    if (!r.ok) {
      alert(r.data?.message || JSON.stringify(r.data?.errors) || 'Erreur création')
    } else {
      $yearName.value = ''
      $yearStart.value = ''
      $yearEnd.value = ''
      await fetchYearsAndEvents()
    }
  })

  // Check if already logged in
  if (localStorage.getItem('admin_token')) {
    showDashboard()
    try {
      await fetchYearsAndEvents()
    } catch (e) {
      showLogin()
      localStorage.removeItem('admin_token')
    }
  } else {
    showLogin()
  }
})()
