# Ticket Management — Skeleton Belajar

Ini **bukan jawaban lengkap test**, tapi skeleton yang menunjukkan pola/alur yang dituntut kisi-kisi.
Baca bagian "Catatan Kritis" di bawah — itu bagian paling penting.

## Struktur

```
config.php              -> koneksi DB + konstanta API (GANTI saat hari-H)
lib/customer_client.php -> fungsi cURL ke Customer API (pegang token di sini)
api/customers.php       -> endpoint LOKAL yang dipanggil JS (proxy, token nggak keluar ke browser)
tickets/create.php      -> INSERT ticket (prepared statement + validasi server)
tickets/list.php        -> SELECT ticket + join nama customer dari API
tickets/update.php      -> GET (ambil 1 ticket) & POST (update)
tickets/delete.php      -> DELETE ticket
index.html + js/app.js  -> UI + fetch, loading/empty/error state
sql/schema.sql          -> struktur tabel tickets
```

## Cara jalanin

1. Buat database, lalu import `sql/schema.sql`:
   ```
   mysql -u root -p ticket_app < sql/schema.sql
   ```
2. Isi `config.php` — DB_HOST/DB_NAME/DB_USER/DB_PASS sesuai environment kamu.
3. Saat hari-H, ganti `API_BASE_URL` dan `API_TOKEN` di `config.php` dengan yang dikasih penguji.
4. Jalankan PHP built-in server dari root folder ini:
   ```
   php -S localhost:8000
   ```
5. Buka `http://localhost:8000`.

## Catatan Kritis (baca ini!)

1. **Field API belum pasti.** Di `tickets/list.php` dan `js/app.js`, gue asumsikan field API-nya
   `id` dan `name`. Begitu dikasih dokumentasi/response asli saat test, **cek dulu** bentuk JSON-nya
   pakai curl/Postman sebelum ngoding lanjut — jangan asumsi field sama kayak di sini.

2. **Kenapa proxy (`api/customers.php`), bukan JS fetch langsung ke Customer API?**
   Karena kalau JS fetch langsung ke API luar sambil nyelipin Bearer Token di header,
   token itu **kelihatan di DevTools/Network tab** siapa aja yang buka browser. Makanya token
   cuma boleh dipegang PHP (server-side), dan JS cuma manggil endpoint lokal kamu.

3. **`tickets/list.php` fetch semua customer sekali**, bukan 1 API call per baris ticket.
   Ini penting — kalau ticket ada 100 baris dan API dipanggil 100x, selain lambat, kemungkinan
   besar bakal kena rate limit atau timeout pas didemokan.

4. **Update pakai POST, bukan PUT beneran.** HTML form native cuma support GET/POST. Ini cukup
   untuk level junior sesuai target di kisi-kisi, tapi kalau ditanya pas interview, jelasin kamu
   tahu bedanya dan ini trade-off yang disengaja, bukan karena nggak tahu REST.

5. **Validasi selalu dobel**: di JS (`required` di HTML) untuk UX cepat, DAN di PHP
   (`tickets/create.php`, `update.php`) karena validasi JS bisa dibypass (misal orang matiin JS
   atau langsung curl ke endpoint-nya).

6. **Yang belum ada di skeleton ini** (kamu perlu tambahin sendiri / jadi bahan diskusi interview):
   - CSRF protection — biasanya di luar scope junior test, tapi bagus disebut kalau ditanya.
   - Pagination di list ticket — kalau data banyak, bakal jadi masalah performa.
   - `API_TOKEN` idealnya dari environment variable, bukan hardcoded di `config.php` — di sini
     disederhanakan biar gampang dibaca buat belajar.

7. **Git**: jangan cuma commit sekali di akhir. Commit per tahap (misal: "add ticket schema",
   "add customer API proxy", "add ticket CRUD", "add frontend fetch + validation") — ini dinilai
   eksplisit di kisi-kisi (5%).
