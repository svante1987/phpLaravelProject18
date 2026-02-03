# Mini-Affärssystem API

Ett REST API för ett förenklat affärssystem byggt med Laravel 12, demonstrerar modern PHP-utveckling och backend-kompetenser.

## Teknisk Stack

- **PHP 8.3** - Modern PHP med type hints, enums, constructor promotion
- **Laravel 12** - Senaste Laravel-versionen
- **MySQL 8.0** - Relationsdatabas
- **Laravel Sanctum** - Token-baserad autentisering
- **PHPUnit** - Testning

## Funktioner

- **Autentisering** - JWT-liknande token-autentisering med Sanctum
- **Kund-hantering** - Full CRUD för kunder med validering
- **Avtalshantering** - Hantera kundavtal med status
- **Fakturering** - Skapa och hantera fakturor med radposter
- **Bakgrundsprocesser** - Queue jobs för faktura-notifieringar
- **Caching** - Query caching för bättre prestanda
- **CI/CD** - GitHub Actions för automatisk testning

## Installation

### Förutsättningar

- PHP 8.2+
- Composer
- MySQL 8.0+
- Laragon (rekommenderat för Windows)

### Steg

1. Klona repot
```bash
git clone <repo-url>
cd phpLaravelProject18
```

2. Installera dependencies
```bash
composer install
```

3. Konfigurera miljövariabler
```bash
cp .env.example .env
php artisan key:generate
```

4. Konfigurera databas i `.env`
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_affar
DB_USERNAME=root
DB_PASSWORD=
```

5. Kör migrations och seeder
```bash
php artisan migrate
php artisan db:seed
```

6. Starta utvecklingsservern
```bash
php artisan serve
```

## API Dokumentation

### Bas-URL
```
http://localhost:8000/api
```

### Autentisering

#### Registrera
```http
POST /api/auth/register
Content-Type: application/json

{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### Logga in
```http
POST /api/auth/login
Content-Type: application/json

{
    "email": "admin@example.com",
    "password": "password"
}
```

**Response:**
```json
{
    "message": "Login successful",
    "user": {
        "id": 1,
        "name": "Admin User",
        "email": "admin@example.com",
        "role": "admin"
    },
    "token": "1|abc123..."
}
```

### Kunder

Alla endpoints kräver autentisering via Bearer token.

```http
Authorization: Bearer <token>
```

| Metod | Endpoint | Beskrivning |
|-------|----------|-------------|
| GET | `/api/customers` | Lista alla kunder (paginerad) |
| POST | `/api/customers` | Skapa ny kund |
| GET | `/api/customers/{id}` | Hämta specifik kund |
| PUT | `/api/customers/{id}` | Uppdatera kund |
| DELETE | `/api/customers/{id}` | Ta bort kund |

#### Skapa kund
```http
POST /api/customers
Content-Type: application/json
Authorization: Bearer <token>

{
    "company_name": "Acme AB",
    "org_number": "556123-4567",
    "contact_person": "Anna Andersson",
    "email": "anna@acme.se",
    "phone": "070-123 45 67",
    "address": "Storgatan 1, Stockholm"
}
```

### Avtal

| Metod | Endpoint | Beskrivning |
|-------|----------|-------------|
| GET | `/api/contracts` | Lista alla avtal |
| POST | `/api/contracts` | Skapa nytt avtal |
| GET | `/api/contracts/{id}` | Hämta specifikt avtal |
| PUT | `/api/contracts/{id}` | Uppdatera avtal |
| DELETE | `/api/contracts/{id}` | Ta bort avtal |

#### Skapa avtal
```http
POST /api/contracts
Content-Type: application/json
Authorization: Bearer <token>

{
    "customer_id": 1,
    "title": "Månadsavtal Support",
    "description": "Löpande support och underhåll",
    "monthly_amount": 15000,
    "start_date": "2024-01-01",
    "end_date": "2024-12-31",
    "status": "active"
}
```

### Fakturor

| Metod | Endpoint | Beskrivning |
|-------|----------|-------------|
| GET | `/api/invoices` | Lista alla fakturor |
| POST | `/api/invoices` | Skapa ny faktura |
| GET | `/api/invoices/{id}` | Hämta specifik faktura |
| PUT | `/api/invoices/{id}` | Uppdatera faktura |
| DELETE | `/api/invoices/{id}` | Ta bort faktura |
| POST | `/api/invoices/{id}/send` | Skicka faktura (queue) |

#### Skapa faktura med rader
```http
POST /api/invoices
Content-Type: application/json
Authorization: Bearer <token>

{
    "customer_id": 1,
    "contract_id": 1,
    "invoice_number": "INV-2024-0001",
    "issue_date": "2024-01-15",
    "due_date": "2024-02-15",
    "items": [
        {
            "description": "Konsulttimmar januari",
            "quantity": 40,
            "unit_price": 950
        },
        {
            "description": "Hosting",
            "quantity": 1,
            "unit_price": 1500
        }
    ]
}
```

## Testanvändare

| Email | Lösenord | Roll |
|-------|----------|------|
| admin@example.com | password | Admin |
| user@example.com | password | User |

## Köra tester

```bash
php artisan test
```

## Köra Queue Worker

För att processa bakgrundsjobb:
```bash
php artisan queue:work
```

## Projektstruktur

```
app/
├── Http/
│   ├── Controllers/Api/    # API Controllers
│   ├── Requests/           # Form Request validation
│   └── Resources/          # API Resources
├── Models/                 # Eloquent modeller
├── Jobs/                   # Queue Jobs
database/
├── migrations/             # Databasmigrations
├── seeders/               # Database seeders
routes/
└── api.php                # API routes
tests/
└── Feature/               # Feature tester
```

## Demonstrerade Kompetenser

| Krav | Implementation |
|------|---------------|
| PHP 8+ | Type hints, enums, constructor promotion |
| Laravel | Full MVC med API Resources |
| REST API | RESTful design med proper HTTP-verb |
| MySQL | Schema design, foreign keys, index |
| JWT/Auth | Sanctum token-autentisering |
| Queues | Laravel Jobs med database driver |
| Git | Strukturerade commits |
| CI/CD | GitHub Actions workflow |
| Testing | PHPUnit feature tests |

## Licens

MIT
