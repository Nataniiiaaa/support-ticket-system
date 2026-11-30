# Ticket Management System

A web-based ticket management app for support staff, built with **PHP Native** and **MySQL**.
Ticket data is stored locally, while customer data lives in a **separate system** and is pulled through a **REST API** (see [customer-api-laravel](https://github.com/Nataniiiaaa/customer-api-laravel)).

Staff and admins log in to create, track, and resolve customer tickets. Customers do not log in to this system.

## Features

- **Authentication**: session-based login with hashed passwords (`password_hash` / `password_verify`)
- **Role-based access**: `admin` and `staff`
  - Admins can manage users and delete tickets
  - Staff can create, view, and update tickets
- **Ticket CRUD**: subject, description, priority, status, assignee, resolution notes, and an automatic `closed_at` timestamp
- **Search, filter, and pagination**: search by subject, filter by status and priority, 10 tickets per page
- **Customer data from an external REST API**: customer dropdown and customer names in the ticket list
- **Error handling**: API timeouts and 401 / 404 / 422 / 500 responses produce clear messages, and the ticket list still loads if the Customer API is down

## Architecture

```
Browser (JS fetch)
   │  calls local endpoints only
   ▼
PHP backend ──────────────► MySQL (tickets, users)
   │
   │  server-side cURL + Bearer token
   ▼
Customer API (separate system)
```

**Why a server-side proxy?** The browser never calls the Customer API directly. `api/customers.php` checks the user's session, forwards only allowed parameters (`status`, `search`), and attaches the API token on the server. This keeps the token out of the browser's DevTools.

**Why is `customer_id` not a foreign key?** Customers belong to another system with its own database, so referential integrity cannot be enforced across systems. The ticket table stores the customer ID as a reference, and names are resolved through the API.

## Security

| Concern                 | Approach                                                                         |
| ----------------------- | -------------------------------------------------------------------------------- |
| SQL injection           | PDO prepared statements for all queries                                          |
| Password storage        | `password_hash()` (bcrypt)                                                       |
| API token exposure      | Token stored in `.env` and used only on the server                               |
| Unauthorized access     | Session guards: `401` when not logged in, `403` when the role is insufficient    |
| XSS in the ticket table | User-provided text is rendered with `textContent`                                |
| Invalid input           | Validation on both the client (HTML `required`) and the server (`422` responses) |

## Tech Stack

PHP 8 (Native, PDO, cURL) · MySQL · JavaScript (Fetch API) · HTML/CSS

## Project Structure

```
config.php                  # loads .env, PDO connection
login.php / logout.php      # authentication
index.php + js/app.js       # main UI: ticket form, list, filters, pagination
manage-users.php            # admin only: add users
guard/
  guard.php                 # page guard (redirects to login)
  guard_admin.php           # admin-only page guard (403)
  guard_api.php             # JSON endpoint guard (401)
api/customers.php           # proxy to the Customer API
lib/customer_client.php     # cURL client + error handling
tickets/                    # create, list, update, delete endpoints
mock-api/index.php          # mock Customer API for local testing
sql/schema.sql              # database schema
```

## Getting Started

### 1. Create the database

```bash
mysql -u root -p -e "CREATE DATABASE ticket_app"
mysql -u root -p ticket_app < sql/schema.sql
```

### 2. Configure environment variables

```bash
cp .env.example .env
```

Fill in `.env`:

```
DB_HOST=localhost
DB_NAME=ticket_app
DB_USER=root
DB_PASS=
API_BASE_URL=http://localhost:9000
API_TOKEN=test123
```

### 3. Create the first admin account

Generate a password hash:

```bash
php -r "echo password_hash('your_password', PASSWORD_DEFAULT);"
```

Insert the admin user:

```sql
INSERT INTO users (name, email, password_hash, role)
VALUES ('Admin', 'admin@example.com', '<paste_hash_here>', 'admin');
```

Additional staff and admin accounts can then be added from **Kelola User** in the app.

### 4. Run the Customer API

Use the included mock API (default):

```bash
php -S localhost:9000 mock-api/index.php
```

The mock API expects the token `test123`.

Or use the real [customer-api-laravel](https://github.com/Nataniiiaaa/customer-api-laravel) (runs on port 8000). In that case, set in `.env`:

```
API_BASE_URL=http://localhost:8000/api
API_TOKEN=<the API_TOKEN set in customer-api-laravel>
```

### 5. Run the app

```bash
php -S localhost:8080
```

Open `http://localhost:8080` and log in with the admin account.

## Known Limitations & Next Steps

- Add CSRF tokens to forms
- Regenerate the session ID after login
- Validate that a customer exists in the Customer API before saving a ticket
- Hide admin-only actions (such as delete) from staff in the UI (already blocked on the server)
- Updates use `POST` because native HTML forms only support GET/POST; a full REST version would use `PUT`/`DELETE`