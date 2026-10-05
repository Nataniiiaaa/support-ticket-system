<?php require 'guard/guard.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ticket Management</title>
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background-color: #f4f6f9;
      color: #2d3142;
      margin: 0;
      padding: 40px 20px;
      line-height: 1.5;
    }
    .container { max-width: 860px; margin: 0 auto; }
    h1 { font-size: 26px; margin: 0 0 4px; color: #1a1d29; }
    .subtitle { color: #6b7280; margin: 0 0 24px; font-size: 14px; }
    .card {
      background: #fff;
      padding: 28px;
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
      margin-bottom: 24px;
    }
    .card h2 { margin: 0 0 20px; font-size: 17px; font-weight: 600; color: #1a1d29; }
    label {
      display: block; font-size: 13px; font-weight: 600; color: #4b5563;
      margin-top: 16px; margin-bottom: 6px;
    }
    label:first-of-type { margin-top: 0; }
    input, select, textarea {
      width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px;
      font-size: 14px; font-family: inherit; background-color: #fff; color: #1a1d29;
    }
    textarea { resize: vertical; min-height: 70px; }
    input:focus, select:focus, textarea:focus {
      outline: none; border-color: #4a74e8; box-shadow: 0 0 0 3px rgba(74,116,232,0.12);
    }
    button {
      padding: 10px 18px; border: none; border-radius: 8px; font-size: 14px;
      font-weight: 600; cursor: pointer;
    }
    button[type="submit"] { margin-top: 22px; background-color: #4a74e8; color: #fff; }
    button[type="submit"]:hover { background-color: #3a5fd0; }
    .filter-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }
    .filter-row > div { flex: 1; min-width: 140px; }
    .filter-row label { margin-top: 0; }
    #btn-filter { background: #eef1f6; color: #333; height: 42px; }
    #btn-filter:hover { background: #e0e4ea; }
    .table-wrapper { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 12px 10px; text-align: left; font-size: 14px; border-bottom: 1px solid #eef0f3; }
    th { font-size: 12px; text-transform: uppercase; letter-spacing: 0.03em; color: #6b7280; font-weight: 600; }
    tbody tr:hover { background-color: #fafbfc; }
    .btn-action {
      padding: 6px 12px; border-radius: 6px; border: 1px solid #d1d5db;
      background: #fff; font-size: 13px; cursor: pointer; margin-right: 6px;
    }
    .pagination { display: flex; align-items: center; justify-content: space-between; margin-top: 16px; }
    #pagination-info { font-size: 13px; color: #6b7280; }
    .pagination button { background: #fff; border: 1px solid #d1d5db; padding: 6px 14px; }
    .pagination button:disabled { opacity: 0.4; cursor: not-allowed; }
    #message { padding: 12px 14px; border-radius: 8px; font-size: 14px; margin-bottom: 16px; }
    #message:empty { display: none; }
    .error   { color: #b42318; background-color: #fee4e2; }
    .success { color: #067647; background-color: #dcfae6; }
    .warning { color: #b54708; background-color: #fef0c7; }
    @media (max-width: 600px) {
      body { padding: 20px 12px; }
      .card { padding: 18px; }
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Ticket Management</h1>
    <p class="subtitle">Kelola dan monitor customer ticket.</p>
    <p>Login sebagai: <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)
      <?php if ($_SESSION['role'] === 'admin'): ?>
        — <a href="manage-users.php">Kelola User</a>
      <?php endif; ?>
        — <a href="logout.php">Logout</a></p>
    <p id="message"></p>

    <div class="card">
      <h2>Tambah Ticket</h2>
      <form id="ticket-form">
        <label for="customer_id">Customer</label>
        <select id="customer_id" name="customer_id" required>
          <option value="">-- Pilih Customer --</option>
        </select>

        <label for="subject">Subject</label>
        <input type="text" id="subject" name="subject" placeholder="Masukkan subject ticket" required>

        <label for="description">Description</label>
        <textarea id="description" name="description" placeholder="Detail masalah dari customer (opsional)" rows="3"></textarea>

        <label for="priority">Priority</label>
        <select id="priority" name="priority" required>
          <option value="low">Low</option>
          <option value="medium" selected>Medium</option>
          <option value="high">High</option>
        </select>

        <label for="status">Status</label>
        <select id="status" name="status" required>
          <option value="open" selected>Open</option>
          <option value="progress">Progress</option>
          <option value="closed">Closed</option>
        </select>

        <label for="assigned_to">Assigned To</label>
        <input type="text" id="assigned_to" name="assigned_to" placeholder="Nama staff yang menangani (opsional)">

        <label for="resolution">Resolution</label>
        <textarea id="resolution" name="resolution" placeholder="Catatan penyelesaian masalah (opsional)" rows="3"></textarea>

        <button type="submit">Simpan Ticket</button>
      </form>
    </div>

    <div class="card">
      <h2>Filter & Pencarian</h2>
      <div class="filter-row">
        <div>
          <label for="filter-search">Cari Subject</label>
          <input type="text" id="filter-search" placeholder="Ketik lalu Enter...">
        </div>
        <div>
          <label for="filter-status">Status</label>
          <select id="filter-status">
            <option value="">Semua</option>
            <option value="open">Open</option>
            <option value="progress">Progress</option>
            <option value="closed">Closed</option>
          </select>
        </div>
        <div>
          <label for="filter-priority">Priority</label>
          <select id="filter-priority">
            <option value="">Semua</option>
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
          </select>
        </div>
        <div style="flex: 0 0 auto;">
          <button id="btn-filter" type="button">Terapkan</button>
        </div>
      </div>
    </div>

    <div class="card">
      <h2>Daftar Ticket</h2>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Subject / Customer</th>
              <th>Priority</th>
              <th>Status</th>
              <th>Assigned</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="ticket-list"></tbody>
        </table>
      </div>

      <div class="pagination">
        <button id="btn-prev" type="button">&larr; Sebelumnya</button>
        <span id="pagination-info"></span>
        <button id="btn-next" type="button">Berikutnya &rarr;</button>
      </div>
    </div>
  </div>

  <script src="js/app.js"></script>
</body>
</html>