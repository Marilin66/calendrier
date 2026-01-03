// logique de la page publique
(async function () {
  const $tbody = document.querySelector('#events-table tbody')
  const $yearSelect = document.getElementById('filter-year')
  const $type = document.getElementById('filter-type')
  const $date = document.getElementById('filter-date')
  const $start = document.getElementById('filter-start')
  const $end = document.getElementById('filter-end')
  const $btnFilter = document.getElementById('btn-filter')
  const $btnCsv = document.getElementById('btn-csv')
  const $msg = document.getElementById('public-msg')

  function formatDate(s) {
    if (!s) return '-'
    return s.replace('T', ' ').split('.')[0]
  }

  async function loadYears() {
    // Si tu n'as pas de route publique pour years, ignore l'erreur
    const r = await window.API.publicFetch('/public/years')
    if (r.ok) {
      const list = r.data.data ? r.data.data : r.data
      $yearSelect.innerHTML = '<option value="">Toutes</option>' + list.map(y => `<option value="${y.id}">${y.name}</option>`).join('')
    }
  }

  async function loadEvents() {
    $msg.textContent = ''
    $tbody.innerHTML = '<tr><td colspan="6">Chargement...</td></tr>'
    const params = new URLSearchParams()
    if ($yearSelect.value) params.set('academic_year_id', $yearSelect.value)
    if ($type.value) params.set('type', $type.value)
    if ($date.value) params.set('date', $date.value)
    if ($start.value) params.set('start_date', $start.value)
    if ($end.value) params.set('end_date', $end.value)
    params.set('per_page', 100) // affichage limité

    const r = await window.API.publicFetch('/public/events?' + params.toString())
    if (!r.ok) {
      $tbody.innerHTML = ''
      $msg.textContent = r.data?.message || 'Erreur lors du chargement'
      return
    }
    const list = r.data?.data ? r.data.data : r.data
    if (!list || list.length === 0) {
      $tbody.innerHTML = '<tr><td colspan="6">Aucun événement</td></tr>'
      return
    }
    $tbody.innerHTML = list.map(ev => `
      <tr>
        <td>${ev.id}</td>
        <td>${ev.title}</td>
        <td>${ev.type}</td>
        <td>${formatDate(ev.start_at)}</td>
        <td>${formatDate(ev.end_at)}</td>
        <td>${ev.academic_year ? ev.academic_year.name : (ev.academicYear ? ev.academicYear.name : '')}</td>
      </tr>`).join('')
  }

  $btnFilter.addEventListener('click', loadEvents)

  $btnCsv.addEventListener('click', () => {
    const params = new URLSearchParams()
    if ($yearSelect.value) params.set('academic_year_id', $yearSelect.value)
    if ($type.value) params.set('type', $type.value)
    if ($date.value) params.set('date', $date.value)
    if ($start.value) params.set('start_date', $start.value)
    if ($end.value) params.set('end_date', $end.value)
    // ouvre dans un nouvel onglet / déclenche téléchargement
    window.open(window.API.API_BASE + '/public/events/csv?' + params.toString(), '_blank')
  })

  // initial load
  await loadYears().catch(() => {})
  await loadEvents()
})()