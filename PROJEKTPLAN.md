# Projektplan: Mini-Affärssystem API

> **KONTEXT FÖR CLAUDE (läs detta först vid ny session)**
>
> Detta är ett Laravel 12 REST API-projekt skapat som demo för en jobbansökan till Våning 18 (Backendutvecklare).
>
> **Projektstatus:** ✅ KOMPLETT - Alla kärnfunktioner implementerade och testade
>
> **Sökväg:** `C:\Users\svant\source\repos\phpLaravelProject18`
>
> **Teknisk stack:** PHP 8.3, Laravel 12, MySQL 8.4, Sanctum, Laragon
>
> **Viktiga filer:**
> - `routes/api.php` - 20 API endpoints
> - `app/Http/Controllers/Api/` - AuthController, CustomerController, ContractController, InvoiceController
> - `app/Models/` - User, Customer, Contract, Invoice, InvoiceItem (med enums och relationer)
> - `app/Jobs/SendInvoiceNotification.php` - Queue job för faktura-utskick
> - `database/migrations/` - Komplett databasschema med FK och index
> - `.github/workflows/ci.yml` - CI/CD pipeline med tester och kodkvalitet
>
> **Tester (46 st, alla godkända):**
> - `tests/Feature/AuthApiTest.php` - 10 tester (register, login, logout, profil)
> - `tests/Feature/CustomerApiTest.php` - 8 tester (CRUD, validering)
> - `tests/Feature/ContractApiTest.php` - 11 tester (CRUD, filtrering, validering)
> - `tests/Feature/InvoiceApiTest.php` - 15 tester (CRUD, items, send, beräkning)
>
> **Kommandon:**
> - Starta server: `php artisan serve`
> - Kör tester: `php artisan test` (46 tester, 156 assertions)
> - Kör migrations: `php artisan migrate`
> - Queue worker: `php artisan queue:work`
>
> **Testanvändare:** admin@example.com / password (eller user@example.com / password)
>
> **Git commits:**
> - `8eefccd` Add comprehensive API tests for all endpoints
> - `8b9bd70` Add Claude context section and Sanctum migration
> - `a261042` Initial commit: Mini-Affärssystem REST API
>
> **Nästa steg (valfritt):**
> - Pusha till GitHub
> - Lägg till Postman collection
> - Eventuellt React-frontend (meriterande enligt annons)

---

## Projektöversikt
Ett demo-projekt som visar backend-kompetenser för tjänsten som Backendutvecklare på Våning 18. Projektet är ett förenklat affärssystem med REST API som hanterar kunder, avtal och fakturering.

---

## Teknisk Stack

| Teknologi | Version | Syfte |
|-----------|---------|-------|
| PHP | 8.2+ | Språk |
| Laravel | 11.x | Framework |
| MySQL | 8.0 | Databas |
| Redis | (valfritt) | Cache & Köer |
| Laragon | - | Lokal utvecklingsmiljö |
| GitHub Actions | - | CI/CD |

---

## Utvecklingsmiljö (utan Docker)

### Alternativ 1: Laragon (Rekommenderat för Windows)
- Ladda ner från [laragon.org](https://laragon.org/download/)
- Inkluderar PHP 8, MySQL, Redis, Composer, Git
- Ett klick för att skapa Laravel-projekt
- Automatisk virtual host (t.ex. `projektnamn.test`)

### Alternativ 2: XAMPP
- Ladda ner från [apachefriends.org](https://www.apachefriends.org/)
- Installera Composer separat
- Manuell konfiguration krävs

### Alternativ 3: Manuell installation
- PHP 8.2+ med extensions
- MySQL 8.0
- Composer
- Redis (valfritt, kan använda database driver istället)

---

## Funktioner - STATUS

### Dag 1: Grundstruktur & Kärnfunktionalitet

#### Förmiddag (4h)
- [x] **Utvecklingsmiljö** ✅
  - Laragon installerat med PHP 8.3, MySQL 8.4
  - Composer fungerar

- [x] **Laravel-projekt** ✅
  - Laravel 12 projekt skapat
  - .env konfigurerad
  - Databasanslutning verifierad

- [x] **Databasschema** ✅
  - Alla migrations skapade och körda
  - Foreign keys och relationer
  - Index för optimering

#### Eftermiddag (4h)
- [x] **Autentisering (JWT/Sanctum)** ✅
  - Laravel Sanctum installerat
  - Login/Logout/Register endpoints
  - Token-baserad autentisering
  - auth:sanctum middleware

- [x] **Kund-API (CRUD)** ✅
  - Alla endpoints implementerade
  - Form Request validation
  - API Resources
  - Paginering och sökning

---

### Dag 2: Avancerade Funktioner & Polish

#### Förmiddag (4h)
- [x] **Avtal & Faktura-API** ✅
  - Full CRUD för avtal
  - Full CRUD för fakturor
  - Fakturastatus med enum

- [x] **Bakgrundsprocesser (Queues)** ✅
  - SendInvoiceNotification job
  - Database driver konfigurerad
  - Retry och error handling

- [x] **Caching** ✅
  - Cache för kundlista
  - Cache invalidering vid CRUD

#### Eftermiddag (4h)
- [x] **Prestandaoptimering** ✅
  - Eager loading i controllers
  - WithCount för relationer
  - Index på viktiga kolumner

- [x] **CI/CD Pipeline** ✅
  - GitHub Actions workflow
  - PHPUnit tester
  - Pint och PHPStan

- [x] **Dokumentation** ✅
  - Komplett README med API-dokumentation
  - Installationsinstruktioner

---

## Databasdesign (ER-diagram)

```
users
├── id (PK)
├── name
├── email (unique)
├── password
├── role (enum: admin, user)
├── created_at
└── updated_at

customers
├── id (PK)
├── company_name
├── org_number (unique)
├── contact_person
├── email
├── phone
├── address
├── created_at
└── updated_at

contracts
├── id (PK)
├── customer_id (FK → customers)
├── title
├── description
├── monthly_amount
├── start_date
├── end_date
├── status (enum: active, paused, terminated)
├── created_at
└── updated_at

invoices
├── id (PK)
├── customer_id (FK → customers)
├── contract_id (FK → contracts, nullable)
├── invoice_number (unique)
├── issue_date
├── due_date
├── status (enum: draft, sent, paid, overdue)
├── total_amount
├── created_at
└── updated_at

invoice_items
├── id (PK)
├── invoice_id (FK → invoices)
├── description
├── quantity
├── unit_price
├── total
├── created_at
└── updated_at
```

---

## API Endpoints

### Autentisering
| Metod | Endpoint | Beskrivning |
|-------|----------|-------------|
| POST | `/api/auth/login` | Logga in, returnerar token |
| POST | `/api/auth/logout` | Logga ut |
| GET | `/api/auth/me` | Hämta inloggad användare |

### Kunder
| Metod | Endpoint | Beskrivning |
|-------|----------|-------------|
| GET | `/api/customers` | Lista alla kunder |
| POST | `/api/customers` | Skapa ny kund |
| GET | `/api/customers/{id}` | Hämta specifik kund |
| PUT | `/api/customers/{id}` | Uppdatera kund |
| DELETE | `/api/customers/{id}` | Ta bort kund |

### Avtal
| Metod | Endpoint | Beskrivning |
|-------|----------|-------------|
| GET | `/api/contracts` | Lista alla avtal |
| POST | `/api/contracts` | Skapa nytt avtal |
| GET | `/api/contracts/{id}` | Hämta specifikt avtal |
| PUT | `/api/contracts/{id}` | Uppdatera avtal |
| DELETE | `/api/contracts/{id}` | Ta bort avtal |

### Fakturor
| Metod | Endpoint | Beskrivning |
|-------|----------|-------------|
| GET | `/api/invoices` | Lista alla fakturor |
| POST | `/api/invoices` | Skapa ny faktura |
| GET | `/api/invoices/{id}` | Hämta specifik faktura |
| PUT | `/api/invoices/{id}` | Uppdatera faktura |
| POST | `/api/invoices/{id}/send` | Skicka faktura (queue job) |

---

## Kompetenser som Demonstreras

| Krav från Annons | Hur det Visas |
|------------------|---------------|
| Modern PHP 8+ | Type hints, enums, constructor promotion, match expressions |
| Laravel | Hela projektet byggt i Laravel 11 |
| REST API:er | Fullständig CRUD med proper HTTP-verb och statuskoder |
| MySQL & queryoptimering | Schema design, index, eager loading, raw queries |
| JWT/OAuth | Token-baserad autentisering med Sanctum |
| Köer & bakgrundsprocesser | Laravel Jobs med database driver |
| Git | Strukturerade commits, feature branches |
| Cache | Query caching med file/database driver |
| CI/CD | GitHub Actions pipeline |

---

## Mappstruktur

```
phpLaravelProject18/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Models/
│   ├── Jobs/
│   └── Services/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── routes/
│   └── api.php
├── tests/
│   └── Feature/
├── .github/
│   └── workflows/
│       └── ci.yml
├── README.md
└── PROJEKTPLAN.md
```

---

## Status

**Måste ha:** ✅ KLART
1. ✅ Utvecklingsmiljö (Laragon)
2. ✅ Autentisering med Sanctum
3. ✅ Kund-CRUD med validation
4. ✅ Grundläggande tester (8 tester, alla godkända)

**Bör ha:** ✅ KLART
5. ✅ Avtal & Fakturor
6. ✅ Queue jobs
7. ✅ Caching
8. ✅ CI/CD pipeline

**Bonus:**
9. ⬜ API-dokumentation med Postman (README dokumentation finns)
10. ⬜ Avancerad queryoptimering

---

## Färdigt att Använda

Projektet är redo för demonstration! Starta servern med:
```bash
php artisan serve
```

Testanvändare:
- admin@example.com / password
- user@example.com / password

*Skapad: 2026-02-03*
*Implementerat: 2026-02-03*
