# ApexCRM Enterprise — Multi-Tenant SaaS CRM / ERP Platform

[![CI / Security Verification](https://github.com/your-org/apexcrm/actions/workflows/ci.yml/badge.svg)](https://github.com/your-org/apexcrm/actions)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://php.net)
[![Framework](https://img.shields.io/badge/Laravel-11-red.svg)](https://laravel.com)
[![Frontend](https://img.shields.io/badge/Vue.js-3%20Composition%20API-emerald.svg)](https://vuejs.org)
[![Inertia](https://img.shields.io/badge/Inertia.js-v2%20SPA-purple.svg)](https://inertiajs.com)
[![Security Tested](https://img.shields.io/badge/OWASP-Hardened-green.svg)](https://owasp.org)

An enterprise-grade, multi-tenant SaaS CRM & ERP platform engineered with **physical database-level tenant isolation**, OWASP-compliant perimeter hardening, cryptographic RFC 6238 TOTP two-factor authentication, Argon2id password hashing, and an event-driven immutable audit trail.

---

## 1. High-Level System Architecture

The platform utilizes a **Modern Monolithic SPA Architecture with API-First Capabilities**, combining the speed and developer ergonomics of Inertia.js Vue 3 with pure REST endpoints for mobile clients:

```
+---------------------------------------------------------------------------------------+
|                                    Client Layer                                       |
|  +--------------------------------------------+  +---------------------------------+  |
|  |     Web Application (Desktop & Mobile)     |  |   Mobile Native (Ready)         |  |
|  |   Vue.js 3 (Composition API) + TypeScript  |  |    Flutter / React Native App   |  |
|  |   Inertia.js Single Page Application (SPA) |  |    Consumes /api/v1 Endpoints   |  |
|  |   Tailwind CSS + Headless UI + Lucide      |  |    Token Auth (Sanctum Tokens)  |  |
|  +---------------------+----------------------+  +----------------+----------------+  |
+------------------------|------------------------------------------|-------------------+
                         | Inertia Protocol (Cookie Sessions)       | Bearer Token (JSON)
                         v                                          v
+---------------------------------------------------------------------------------------+
|                                Application Gateway                                    |
|   - Rate Limiter (Token Bucket 10 req/s)       - Subdomain & Tenant Resolution Gate   |
|   - CSRF & Nonce Verification                  - OWASP Hardened Security Headers      |
|   - Adaptive Account Lockout Guard             - Centralized Request Audit Logging    |
+---------------------------------------------------------------------------------------+
                                           |
                                           v
+---------------------------------------------------------------------------------------+
|                               Core Backend (PHP 8.2+)                                 |
|  +-------------------+  +--------------------+  +------------------+  +-------------+ |
|  | Security & Auth   |  | Tenant Manager     |  | CRM & Lead Engine|  | Billing     | |
|  | - Argon2id        |  | - Dynamic Switcher |  | - Pipelines      |  | - Tiers     | |
|  | - TOTP 2FA Gate   |  | - Schema Migrator  |  | - Activity Logs  |  | - Seats     | |
|  | - RBAC Guard      |  | - Provisioner      |  | - Kanban Board   |  | - Audit     | |
|  +-------------------+  +--------------------+  +------------------+  +-------------+ |
+------------------------------------------+--------------------------------------------+
                                           |
                                           v
+---------------------------------------------------------------------------------------+
|                                   Persistence Tier                                    |
|  +----------------------------------+     +----------------------------------------+  |
|  |      System Landlord Database    |     |      Isolated Tenant Databases         |  |
|  |      (`saas_landlord`)           |     |      (`tenant_acme`, `tenant_globex`)  |  |
|  |  - Tenants Registry              |     |  - Organization Members & Roles        |  |
|  |  - Subscription Tiers            |     |  - CRM Leads, Pipelines, Deals         |  |
|  |  - Global Tenant Metadata        |     |  - Immutable Audit Logs & Diffs        |  |
|  +----------------------------------+     +----------------------------------------+  |
+---------------------------------------------------------------------------------------+
```

---

## 2. Security & Hardening Framework

| Threat Vector | Attack Path | Implemented Defense Mechanism |
| :--- | :--- | :--- |
| **Credential Attacks** | High-speed dictionary & brute-force attempts | `Argon2id` password hashing (`memory_cost=65536`, `time_cost=4`, `threads=2`) paired with adaptive account lockout after 5 failed attempts for 15 minutes. |
| **MFA Circumvention** | Direct URL navigation post-password | Intermediate authentication state (`auth.mfa_pending`) enforced by `EnsureMfaVerified` middleware; protected routes reject navigation until RFC 6238 TOTP code is verified. |
| **Cross-Tenant Access** | Forging or swapping UUIDs across tenants | Physical database segregation via `TenantManager`. PDO connects exclusively to the resolved tenant's schema (`tenant_acme`, `tenant_globex`). Cross-tenant queries return 404 with zero connection pool leakage. |
| **SQL Injection** | Automated sqlmap or malformed SQL payloads | Native parameter binding with `PDO::ATTR_EMULATE_PREPARES = false`. Tested against union, error-based, and boolean blind injections. |
| **Clickjacking / MIME Sniffing** | Iframe embedding and MIME spoofing | Strict OWASP headers: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Content-Security-Policy`. |
| **Session Hijacking** | Cookie theft on insecure networks | `HttpOnly`, `SameSite=Strict`, session cookies with automatic ID regeneration on all privilege escalations. |

---

## 3. Database Architecture & Multi-Tenancy

### 3.1 Physical Segregation Model
Rather than mixing rows in a single table with a shared `tenant_id` (which is vulnerable to developer query omission bugs), each organization is provisioned with its own **dedicated physical MySQL database**.

### 3.2 Tenant Resolution Pipeline
The `IdentifyTenant` middleware inspects:
1. `X-Tenant` HTTP Header (for Mobile REST APIs and automated CI integration).
2. Subdomain host extraction (e.g. `acme.crm.example.com` or `globex.crm.example.com`).
3. Session tenant context for seamless local web browsing.

---

## 4. Key Functional Modules

### 4.1 Interactive Kanban Pipeline (`/pipeline`)
- Full HTML5 drag-and-drop deal management with **optimistic UI updates**.
- Real-time total pipeline valuation ($), active deal counts, and conversion rate calculations.
- Live filtering by contact name, organization, email, and assigned sales representatives.

### 4.2 Security Audit Trail Explorer (`/audit-logs`)
- Searchable and filterable by entity (`Lead`, `User`, `Subscription`), operator, and action type.
- Built-in **Pre-Change vs. Post-Change JSON State Diff visualizer** showing exact before/after field mutations.

### 4.3 Team & RBAC Management Matrix (`/team`)
- Interactive role-based access control with 4 distinct permission tiers:
  - **Owner:** Full organizational control, subscription billing, tenant governance.
  - **Admin:** Team management, member roles, security audit inspections, lead operations.
  - **Manager:** Lead management, assignment, stage progression, deal deletions.
  - **Member:** Create leads, update assigned deal stages.
- **Seat Limit Enforcement:** Automatically checks subscription capacity (`User::count() < seat_limit`) before allowing invitations.

### 4.4 Subscription & Billing Hub (`/billing`)
- Tiered entitlements:
  - **Starter:** $49/mo (5 seats, 1 pipeline, standard audit).
  - **Professional:** $149/mo (20 seats, unlimited pipelines, full diff audit, TOTP 2FA, REST API).
  - **Enterprise:** $399/mo (100 seats, dedicated instance, custom RBAC, SIEM log export).

---

## 5. Mobile-Ready REST API (`/api/v1/*`)

Authentication uses **Laravel Sanctum Bearer tokens** stored per tenant schema:

| Method | Endpoint | Description | Auth Required |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/token` | Issue Bearer token (verifies password & 2FA) | No |
| `POST` | `/api/v1/auth/revoke` | Revoke current access token | Yes (Bearer) |
| `GET` | `/api/v1/user` | Current authenticated user profile | Yes (Bearer) |
| `GET` | `/api/v1/leads` | Paginated lead list (filter by `status`) | Yes (Bearer) |
| `POST` | `/api/v1/leads` | Create new pipeline lead | Yes (Bearer) |
| `GET` | `/api/v1/leads/{id}` | Inspect lead details | Yes (Bearer) |
| `PATCH`| `/api/v1/leads/{id}` | Update lead details | Yes (Bearer) |
| `DELETE`| `/api/v1/leads/{id}` | Remove lead | Yes (Bearer) |

> **Header Requirement:** All API requests must provide `X-Tenant: {subdomain}` to bind the connection to the correct tenant database.

---

## 6. Automated Security & Attack Simulation Suite

The project includes an automated penetration test suite executing 5 attack scenarios:

```bash
php artisan test --filter="AttackSimulationTest|PipelineAndAuditTest"
```

### Verified Test Cases:
1. `test_auth_bypass_is_blocked_and_security_headers_are_present`: Verifies unauthorized access returns 302/401 and enforces all OWASP security headers.
2. `test_cross_tenant_isolation_prevents_leakage`: Confirms Tenant A cannot read, query, or mutate Tenant B's data across the connection pool.
3. `test_sql_injection_resistance_in_pipeline_filters`: Transmits SQL injection vectors (`' OR 1=1`, `DROP TABLE`, `UNION SELECT`) into filters; asserts 100% parameter escaping.
4. `test_mfa_enforcement_blocks_direct_dashboard_access`: Ensures intermediate `auth.mfa_pending` state rejects bypass attempts to internal routes.
5. `test_brute_force_triggers_account_lockout`: Simulates 5 failed logins; verifies `locked_until` engages and 6th attempt is blocked.
6. `test_lead_creation_records_audit_trail`: Verifies immutable audit logging upon entity creation.
7. `test_kanban_stage_transition_records_pre_and_post_state_diff`: Asserts JSON state diffing captures exact changes.
8. `test_mobile_api_token_issue_and_lead_endpoint_access`: Tests Sanctum Bearer token generation and API consumption.

---

## 7. Seeded Demo Accounts & Credentials

The database seeder automatically provisions two isolated tenant organizations:

### Tenant 1: Acme Corporation
- **Subdomain / Header:** `acme`
- **Database:** `tenant_acme`
- **Owner Account:**
  - **Email:** `owner@acme.com`
  - **Password:** `Password@123`
  - **Role:** `owner`
- **Manager Account:**
  - **Email:** `sarah@acme.com`
  - **Password:** `Password@123`
  - **Role:** `manager`

### Tenant 2: Globex Industries
- **Subdomain / Header:** `globex`
- **Database:** `tenant_globex`
- **Owner Account:**
  - **Email:** `scorpio@globex.com`
  - **Password:** `Password@123`
  - **Role:** `owner`

---

## 8. Local Setup & Running Instructions

### Prerequisites
- PHP 8.2+ with `pdo_mysql`, `openssl`, `mbstring`, `intl`, `bcmath`, `fileinfo`
- MySQL 8.0+ or MariaDB 10.4+ (Running locally or via XAMPP)
- Node.js 18+ & NPM
- Composer 2.x

### Step-by-Step Installation

```bash
# 1. Clone repository
git clone https://github.com/your-org/apexcrm.git
cd apexcrm

# 2. Install PHP and Node dependencies
composer install
npm install

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Run Landlord migrations & seed initial tenant databases
php artisan migrate --database=landlord --force
php artisan db:seed --force

# 5. Build frontend SPA assets
npm run build

# 6. Start local development server
php artisan serve
```

Navigate to `http://localhost:8000` and sign in with `owner@acme.com` / `Password@123`.

---

## 9. Cloud Deployment (Render / Docker)

The repository contains production manifests for seamless zero-downtime deployment:
- `Dockerfile`: Multi-stage PHP 8.2 Alpine build with precompiled Vite assets.
- `render.yaml`: Blueprint configuring web service and managed MySQL database.

---

## 10. License

This enterprise platform is open-sourced under the [MIT License](LICENSE).
