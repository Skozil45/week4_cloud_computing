const page = document.body.dataset.page
const $ = (id) => document.getElementById(id)
const getToken = () => localStorage.getItem('token')

async function api(url, options = {}) {
  const res = await fetch(url, {
    ...options,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      Authorization: 'Bearer ' + getToken(),
      ...options.headers,
    },
  })
  const data = res.status === 204 ? null : await res.json().catch(() => null)
  return { res, data }
}

function showNotice(message, type = 'error') {
  const notice = $('formNotice')
  notice.textContent = message
  notice.className = `notice ${type}`
  notice.hidden = !message
}

function clearErrors(form) {
  showNotice('')
  form.querySelectorAll('.field-error').forEach((p) => (p.textContent = ''))
  form.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'))
}

// 422 → messages under each field; anything else → the notice box
function showErrors(form, data) {
  const fieldErrors = Object.entries(data?.errors || {}).filter(([field]) => form.querySelector(`#${field}-error`))
  fieldErrors.forEach(([field, messages]) => {
    form.querySelector(`#${field}-error`).textContent = messages[0]
    $(field).setAttribute('aria-invalid', 'true')
  })
  if (!fieldErrors.length) showNotice(data?.error || 'Terjadi kesalahan. Silakan coba lagi.')
  form.querySelector('[aria-invalid]')?.focus()
}

// Disables the submit button while `task` runs and restores its label afterwards.
async function busy(form, task) {
  const button = form.querySelector('[type=submit]')
  const label = button.textContent
  button.disabled = true
  button.textContent = button.dataset.busy
  try {
    return await task()
  } catch {
    showNotice('Tidak dapat terhubung ke server. Periksa koneksi kamu.')
  } finally {
    button.disabled = false
    // the task may have relabelled the button (e.g. edit → add mode); keep that
    if (button.textContent === button.dataset.busy) button.textContent = label
  }
}

function handleAuthForm(form, url, fields, onSuccess) {
  form.addEventListener('submit', (e) => {
    e.preventDefault()
    clearErrors(form)
    busy(form, async () => {
      const body = Object.fromEntries(fields.map((f) => [f, $(f).value.trim()]))
      body.password = $('password').value
      const { res, data } = await api(url, { method: 'POST', body: JSON.stringify(body) })
      res.ok ? onSuccess(data, body) : showErrors(form, data)
    })
  })
}

if (page === 'register') {
  handleAuthForm($('registerForm'), '/api/auth/register', ['name', 'email'], (data, body) => {
    sessionStorage.setItem('registeredEmail', body.email)
    window.location = data.redirect
  })
}

if (page === 'verify') {
  const email = sessionStorage.getItem('registeredEmail')
  if (email) $('verifyEmail').textContent = email
}

if (page === 'login') {
  if (getToken()) window.location = '/contacts'
  handleAuthForm($('loginForm'), '/api/auth/login', ['email'], (data) => {
    localStorage.setItem('token', data.access_token)
    localStorage.setItem('refresh', data.refresh_token)
    window.location = '/contacts'
  })
}

if (page === 'contacts') {
  const API_URL = '/api/contacts'
  const form = $('contactForm')
  const submitBtn = $('submitBtn')
  const cancelBtn = $('cancelBtn')
  const idInput = $('contactId')
  const fields = ['name', 'email', 'note']

  function toLogin() {
    localStorage.removeItem('token')
    localStorage.removeItem('refresh')
    location = '/login'
  }

  async function loadUser() {
    if (!getToken()) return toLogin()
    const { res, data } = await api('/api/auth/me')
    if (!res.ok) return toLogin()
    $('user').textContent = data.user.user_metadata?.display_name || data.user.email
    return true
  }

  async function fetchContacts() {
    try {
      const { res, data } = await api(API_URL)
      if (res.status === 401) return toLogin()
      if (res.ok) renderList(data)
      else showNotice(data?.error || 'Kontak belum bisa dimuat.')
    } catch (error) {
      console.error('Error fetching contacts:', error)
    }
  }

  function button(label, classes, onClick) {
    const btn = document.createElement('button')
    btn.type = 'button'
    btn.textContent = label
    btn.className = `btn btn-small ${classes}`
    btn.addEventListener('click', onClick)
    return btn
  }

  // textContent (not innerHTML) so contact data can't inject markup
  function el(tag, className, text) {
    const node = document.createElement(tag)
    node.className = className
    if (text !== undefined) node.textContent = text
    return node
  }

  function renderList(contacts) {
    const list = $('contactList')
    $('contactCount').textContent = contacts.length ? `${contacts.length} kontak` : ''
    list.replaceChildren()
    if (!contacts.length) {
      list.append(el('li', 'empty', 'Belum ada kontak. Simpan penerima kartu lewat form di atas.'))
      return
    }
    contacts.forEach((c) => {
      const info = el('div', 'contact-info')
      info.append(el('span', 'contact-name', c.name), el('span', 'contact-email', c.email))
      if (c.note) info.append(el('span', 'contact-note', c.note))

      const send = el('a', 'btn btn-small', 'Kirim kartu')
      send.href = '/?to=' + encodeURIComponent(c.email)
      const actions = el('div', 'contact-actions')
      actions.append(
        send,
        button('Ubah', 'btn-ghost', () => editContact(c)),
        button('Hapus', 'btn-danger', () => deleteContact(c)),
      )

      const item = el('li', 'contact-item')
      item.append(info, actions)
      list.append(item)
    })
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault()
    clearErrors(form)
    busy(form, async () => {
      const id = idInput.value
      const body = JSON.stringify(Object.fromEntries(fields.map((f) => [f, $(f).value.trim() || null])))
      const { res, data } = await api(id ? `${API_URL}/${id}` : API_URL, { method: id ? 'PUT' : 'POST', body })
      if (res.status === 401) return toLogin()
      if (!res.ok) return showErrors(form, data)
      resetForm()
      showNotice(id ? 'Kontak berhasil diperbarui.' : 'Kontak berhasil disimpan.', 'success')
      fetchContacts()
    })
  })

  function editContact(c) {
    clearErrors(form)
    idInput.value = c.id
    fields.forEach((f) => ($(f).value = c[f] || ''))
    submitBtn.textContent = 'Simpan perubahan'
    $('form-title').textContent = 'Ubah kontak'
    form.scrollIntoView({ behavior: 'smooth', block: 'center' })
    cancelBtn.hidden = false
    $('name').focus()
  }

  function resetForm() {
    idInput.value = ''
    form.reset()
    submitBtn.textContent = 'Simpan kontak'
    $('form-title').textContent = 'Tambah kontak'
    cancelBtn.hidden = true
  }

  cancelBtn.addEventListener('click', () => {
    resetForm()
    clearErrors(form)
  })

  async function deleteContact(c) {
    if (!confirm(`Hapus kontak ${c.name}?`)) return
    const { res, data } = await api(`${API_URL}/${c.id}`, { method: 'DELETE' })
    if (res.status === 401) return toLogin()
    res.ok ? showNotice(`Kontak ${c.name} sudah dihapus.`, 'success') : showNotice(data?.error || 'Gagal menghapus kontak.')
    if (idInput.value == c.id) resetForm()
    fetchContacts()
  }

  $('logoutBtn').addEventListener('click', async () => {
    await api('/api/auth/logout', { method: 'POST' }).catch(() => null)
    toLogin()
  })

  function subscribeRealtime() {
    const live = $('liveStatus')
    if (!window.supabase) {
      live.textContent = 'Pembaruan langsung tidak tersedia'
      return
    }
    const meta = (name) => document.querySelector(`meta[name="${name}"]`).content
    const client = window.supabase.createClient(meta('supabase-url'), meta('supabase-key'), {
      realtime: { params: { eventsPerSecond: 10 } },
    })
    // Realtime respects RLS, so it must act as the signed-in user to receive their own rows.
    client.realtime.setAuth(getToken())
    client
      .channel('realtime-contacts')
      .on('postgres_changes', { event: '*', schema: 'public', table: 'contacts' }, fetchContacts)
      .subscribe((status) => {
        const on = status === 'SUBSCRIBED'
        live.dataset.state = on ? 'on' : 'off'
        live.textContent = on ? 'Pembaruan langsung aktif' : 'Pembaruan langsung terputus'
      })
  }

  loadUser().then((ok) => {
    if (!ok) return
    fetchContacts()
    subscribeRealtime()
  })
}
