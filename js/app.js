const API = {
  customers: 'api/customers.php',
  ticketsList: 'tickets/list.php',
  ticketsCreate: 'tickets/create.php',
  ticketsUpdate: 'tickets/update.php',
  ticketsDelete: 'tickets/delete.php',
};

let editingId = null;
let currentPage = 1;

async function loadCustomerDropdown() {
  const select = document.getElementById('customer_id');
  select.innerHTML = '<option>Loading...</option>';
  select.disabled = true;

  try {
    const res = await fetch(`${API.customers}?status=active`);
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Gagal memuat customer');

    const customers = data.data || data;
    if (!customers.length) {
      select.innerHTML = '<option value="">(Tidak ada customer aktif)</option>';
      return;
    }

    select.innerHTML = '<option value="">-- Pilih Customer --</option>';
    customers.forEach((c) => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = c.name;
      select.appendChild(opt);
    });
  } catch (err) {
    select.innerHTML = '<option value="">(Gagal memuat customer)</option>';
    showMessage('error', 'Customer API error: ' + err.message);
  } finally {
    select.disabled = false;
  }
}

function getFilterQuery() {
  const search = document.getElementById('filter-search').value.trim();
  const status = document.getElementById('filter-status').value;
  const priority = document.getElementById('filter-priority').value;

  const params = new URLSearchParams();
  if (search) params.set('search', search);
  if (status) params.set('status', status);
  if (priority) params.set('priority', priority);
  params.set('page', currentPage);

  return params.toString();
}

async function loadTickets() {
  const tbody = document.getElementById('ticket-list');
  tbody.innerHTML = '<tr><td colspan="6">Loading...</td></tr>';

  try {
    const res = await fetch(`${API.ticketsList}?${getFilterQuery()}`);
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Gagal memuat ticket');

    if (data.customer_api_warning) {
      showMessage('warning', 'Nama customer mungkin tidak akurat: ' + data.customer_api_warning);
    }

    if (!data.tickets.length) {
      tbody.innerHTML = '<tr><td colspan="6">Tidak ada ticket yang cocok.</td></tr>';
    } else {
      tbody.innerHTML = '';
      data.tickets.forEach((t, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${index + 1}</td>
          <td class="subject-cell"></td>
          <td>${t.priority}</td>
          <td>${t.status}</td>
          <td class="assigned-cell"></td>
          <td><button data-edit="${t.id}">Edit</button> <button data-delete="${t.id}">Hapus</button></td>
        `;
        tr.querySelector('.subject-cell').textContent = `${t.subject} — ${t.customer_name}`;
        tr.querySelector('.assigned-cell').textContent = t.assigned_to || '-';
        tbody.appendChild(tr);
      });
    }

    renderPagination(data.pagination);
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="6">Error: ${err.message}</td></tr>`;
  }
}

function renderPagination(pagination) {
  const el = document.getElementById('pagination-info');
  if (!pagination) { el.textContent = ''; return; }

  el.textContent = `Halaman ${pagination.page} dari ${pagination.total_pages} (${pagination.total_rows} ticket)`;
  document.getElementById('btn-prev').disabled = pagination.page <= 1;
  document.getElementById('btn-next').disabled = pagination.page >= pagination.total_pages;
}

document.getElementById('btn-prev').addEventListener('click', () => {
  if (currentPage > 1) { currentPage--; loadTickets(); }
});

document.getElementById('btn-next').addEventListener('click', () => {
  currentPage++;
  loadTickets();
});

document.getElementById('btn-filter').addEventListener('click', () => {
  currentPage = 1; // filter baru -> balik ke halaman 1
  loadTickets();
});

document.getElementById('filter-search').addEventListener('keydown', (e) => {
  if (e.key === 'Enter') {
    e.preventDefault();
    currentPage = 1;
    loadTickets();
  }
});

document.getElementById('ticket-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const formData = new FormData(form);

  if (editingId) formData.append('id', editingId);
  const url = editingId ? API.ticketsUpdate : API.ticketsCreate;

  try {
    const res = await fetch(url, { method: 'POST', body: formData });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Gagal menyimpan');

    showMessage('success', editingId ? 'Ticket diupdate.' : 'Ticket dibuat.');
    form.reset();
    editingId = null;
    loadTickets();
  } catch (err) {
    showMessage('error', err.message);
  }
});

document.getElementById('ticket-list').addEventListener('click', async (e) => {
  if (e.target.dataset.delete) {
    if (!confirm('Hapus ticket ini?')) return;
    const formData = new FormData();
    formData.append('id', e.target.dataset.delete);

    const res = await fetch(API.ticketsDelete, { method: 'POST', body: formData });
    const data = await res.json();

    if (!res.ok) {
      showMessage('error', data.error || 'Gagal menghapus ticket.');
      return;
    }
    showMessage('success', 'Ticket dihapus.');
    loadTickets();
  }
  
  if (e.target.dataset.edit) {
    const res = await fetch(`${API.ticketsUpdate}?id=${e.target.dataset.edit}`);
    const t = await res.json();
    document.getElementById('customer_id').value = t.customer_id;
    document.getElementById('subject').value = t.subject;
    document.getElementById('description').value = t.description || '';
    document.getElementById('priority').value = t.priority;
    document.getElementById('status').value = t.status;
    document.getElementById('assigned_to').value = t.assigned_to || '';
    document.getElementById('resolution').value = t.resolution || '';
    editingId = t.id;
  }
});

function showMessage(type, text) {
  const el = document.getElementById('message');
  el.textContent = text;
  el.className = type;
}

loadCustomerDropdown();
loadTickets();