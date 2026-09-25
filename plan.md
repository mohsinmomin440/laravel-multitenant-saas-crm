# Enterprise Multi-Tenant SaaS CRM/ERP Platform

## End-to-End Architectural Blueprint (Full-Stack Web + Mobile-Ready API)

---

## 1. Selected Stack Architecture & Justification

To deliver an enterprise-grade portfolio project that minimizes deployment complexity while maximizing engineering rigor, the platform adopts the **Modern Monolithic SPA Architecture with API-First Capabilities**:

```
+---------------------------------------------------------------------------------------+
|                                    Client Layer                                       |
|  +--------------------------------------------+  +---------------------------------+  |
|  |     Web Application (Desktop & Mobile)     |  |   Mobile Native (Future Scope)  |  |
|  |   Vue.js 3 (Composition API) + TypeScript  |  |    Flutter / React Native App   |  |
|  |   Inertia.js Single Page Application (SPA) |  |    Consumes /api/v1 Endpoints   |  |
|  |   Tailwind CSS + Headless UI + Lucide      |  |    Token Auth (Sanctum Tokens)  |  |
|  +---------------------+----------------------+  +----------------+----------------+  |
+------------------------|------------------------------------------|-------------------+
                         | Inertia Protocol (Cookie Sessions)       | Bearer Token (JSON)
                         v                                          v
+---------------------------------------------------------------------------------------+
|                                Application Gateway                                    |
|   - Rate Limiter (Redis Token Bucket)          - Subdomain & Tenant Resolution Gate   |
|   - CSRF & Double-Submit Nonce Verification    - OWASP Hardened Headers Middleware    |
|   - Adaptive Account Lockout Guard             - Centralized Request Audit Logging    |
+---------------------------------------------------------------------------------------+
                                           |
                                           v
+---------------------------------------------------------------------------------------+
|                               Core Backend (PHP 8.2+)                                 |
|  +-------------------+  +--------------------+  +------------------+  +-------------+ |
|  | Security & Auth   |  | Tenant Manager     |  | CRM & Lead Engine|  | Billing     | |
|  | - Argon2id        |  | - DB Switcher      |  | - Pipelines      |  | - Stripe    | |
|  | - TOTP 2FA Gate   |  | - Dynamic Migrator |  | - Activity Logs  |  | - Invoices   | |
|  | - RBAC Guard      |  | - Provisioner      |  | - Kanban Board   |  | - Webhooks  | |
|  +-------------------+  +--------------------+  +------------------+  +-------------+ |
+------------------------------------------+--------------------------------------------+
                                           |
                                           v
+---------------------------------------------------------------------------------------+
|                                   Persistence Tier                                    |
|  +----------------------------------+     +----------------------------------------+  |
|  |      System Landlord Database    |     |      Isolated Tenant Databases         |  |
|  |  - Tenants Registry              |     |  - Organization Members & Roles        |  |
|  |  - Subscription Tiers            |     |  - CRM Leads, Pipelines, Deals         |  |
|  |  - Global Audit Log Archive      |     |  - Transactions, Orders, Invoices      |  |
|  +----------------------------------+     +----------------------------------------+  |
+---------------------------------------------------------------------------------------+
```

### Why This Stack Was Chosen:
1. **Single Repository Simplicity:** Both the rich Vue.js frontend and PHP backend reside within one unified repository. This eliminates cross-origin resource sharing (CORS) security issues, domain synchronization overhead, and complex multi-server builds.
2. **True SPA Feel without Fragility:** Inertia.js eliminates the need to build a redundant client-side router while retaining the instantaneous, smooth page transitions of a modern Single Page Application (no full browser reloads).
3. **Session Security over LocalStorage:** JWT tokens stored in browser `localStorage` are fundamentally vulnerable to exfiltration via Cross-Site Scripting (XSS). Inertia uses hardened, `HttpOnly`, `SameSite=Strict`, encrypted session cookies.
4. **Mobile-Ready from Day One:** The underlying service layer is decoupled from presentation. Exposing mobile-friendly JSON endpoints (`/api/v1/*`) with token authentication (Laravel Sanctum) requires zero structural changes to business logic.

---

## 2. Comprehensive Security & Hardening Framework

### 2.1 Authentication & Session Security Matrix

| Threat Vector | Attack Path | Implemented Defense Mechanism |
| :--- | :--- | :--- |
| **Credential Attacks** | High-speed dictionary & brute-force attempts | `Argon2id` password hashing (`memory_cost=65536`, `time_cost=4`, `threads=2`) paired with progressive IP-level rate limiting and temporary account lockout. |
| **Authentication Bypass** | Manipulating URL parameters or cookie values | Strict middleware gate checking cryptographic server-side session pointers; all requests resolve against server state rather than client-trusted payloads. |
| **MFA Circumvention** | Navigating directly to internal routes post-password | Multi-factor verification enforces an intermediate authentication state token (`auth.mfa_pending`) with a 300-second TTL. Internal routes reject this token until TOTP verification succeeds. |
| **Session Hijacking** | Cookie interception over untrusted networks | Cookies enforced with `Secure`, `HttpOnly`, and `SameSite=Strict` flags. Dynamic session validation binds sessions to User-Agent strings and network subnets. |
| **Session Fixation** | Forcing pre-established session IDs | Explicit call to `session_regenerate_id(true)` executed immediately upon every authentication and privilege escalation event. |
| **Cross-Tenant Access** | Altering tenant IDs inside API payloads | Dynamic tenant resolver connects PDO strictly to the tenant's isolated physical database. Cross-tenant queries fail at the connection layer. |

### 2.2 Perimeter & Application Layer Defense (WAF & Firewall)

```
[ Incoming Request ]
         |
         v
[ Rate Limiting Filter ] ----> Exceeds 10 req/s? ----> HTTP 429 (Too Many Requests)
         | Passed
         v
[ Security Header Injector ]
  - Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
  - Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline';
  - X-Frame-Options: DENY
  - X-Content-Type-Options: nosniff
  - Referrer-Policy: strict-origin-when-cross-origin
         |
         v
[ CSRF Nonce & Origin Verification ] ----> Mismatch? ----> HTTP 419 (Token Expired / Invalid)
         | Passed
         v
[ SQLi & Sanitization Layer ]
  - PDO::ATTR_EMULATE_PREPARES = false (Database engine strictly handles parameter binding)
  - PHPStan Level 8 Static Analysis checks
         |
         v
[ Route Controller & Business Logic ]
```

---

## 3. Database Schema Design

### 3.1 Landlord Database (System-Wide Control Plane)
```sql
CREATE TABLE tenants (
    id CHAR(36) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    subdomain VARCHAR(63) NOT NULL UNIQUE,
    database_name VARCHAR(100) NOT NULL UNIQUE,
    status ENUM('active', 'suspended', 'trial', 'pending_deletion') NOT NULL DEFAULT 'trial',
    trial_ends_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_subdomain (subdomain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscriptions (
    id CHAR(36) PRIMARY KEY,
    tenant_id CHAR(36) NOT NULL,
    stripe_customer_id VARCHAR(100),
    stripe_subscription_id VARCHAR(100) UNIQUE,
    plan_tier ENUM('starter', 'professional', 'enterprise') NOT NULL DEFAULT 'starter',
    seat_limit INT UNSIGNED NOT NULL DEFAULT 5,
    status VARCHAR(50) NOT NULL,
    renews_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 3.2 Tenant Database (Isolated Per Company)
```sql
CREATE TABLE users (
    id CHAR(36) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('owner', 'admin', 'manager', 'member') NOT NULL DEFAULT 'member',
    totp_secret VARCHAR(255) NULL,
    totp_enabled BOOLEAN NOT NULL DEFAULT FALSE,
    failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until TIMESTAMP NULL,
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crm_leads (
    id CHAR(36) PRIMARY KEY,
    assigned_user_id CHAR(36) NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    company_name VARCHAR(150) NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NULL,
    status ENUM('new', 'contacted', 'qualified', 'proposal', 'negotiation', 'won', 'lost') NOT NULL DEFAULT 'new',
    estimated_deal_value DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id CHAR(36) NULL,
    action_type VARCHAR(100) NOT NULL,
    target_entity VARCHAR(100) NOT NULL,
    target_id CHAR(36) NOT NULL,
    old_state JSON NULL,
    new_state JSON NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_entity (target_entity, target_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 4. Frontend Application Structure & UI Components

### 4.1 Interface Layout & Component Hierarchy
```
+------------------------------------------------------------------------------------+
|  Top Navigation Bar                                                                |
|  [ Tenant Logo ]  [ Search Bar ]             [ Notifications ]  [ User Profile / MFA ] |
+------------------+-----------------------------------------------------------------+
|  Side Navigation |  Main Dashboard Content Area                                    |
|                  |                                                                 |
|  - Dashboard     |  +-------------------+ +-------------------+ +---------------+  |
|  - CRM Pipeline  |  | Total Pipeline    | | Active Leads      | | Conversion %  |  |
|  - Contacts      |  | $284,500          | | 42 Leads          | | 18.4%         |  |
|  - Invoices      |  +-------------------+ +-------------------+ +---------------+  |
|  - Audit Logs    |                                                                 |
|  - Team & Roles  |  +-----------------------------------------------------------+  |
|  - Settings      |  | Interactive Lead Pipeline (Drag-and-Drop Kanban Board)   |  |
|                  |  | [ New ] -> [ Qualified ] -> [ Proposal ] -> [ Won / Lost ] |  |
|  - System Health |  +-----------------------------------------------------------+  |
|                  |                                                                 |
|  [ Storage: 42% ]|  +-----------------------------------------------------------+  |
|  [ Plan: Pro ]   |  | Real-time Audit Trail (Latest Security Events)            |  |
|                  |  +-----------------------------------------------------------+  |
+------------------+-----------------------------------------------------------------+
```

### 4.2 Key Frontend Modules
1. **Interactive Kanban Pipeline:** Dynamic drag-and-drop lead stage transitions with optimistic UI updates and instant database synchronization.
2. **Granular RBAC Management Matrix:** Interactive permission grid for defining custom organizational roles and action privileges.
3. **Security Audit Log Explorer:** Searchable, filterable event viewer with JSON state diffing (pre-change vs. post-change state visualizer).
4. **Subscription & Billing Hub:** Embedded Stripe Customer Portal integration for plan upgrades, invoice downloads, and seat allocation.

---

## 5. Security Testing & Attack Simulation Suite

The codebase incorporates automated penetration tests executed inside the CI/CD pipeline:

```
+-----------------------------------------------------------------------------------+
|                        Automated Security Test Suite                              |
+-----------------------------------------------------------------------------------+
|  1. Auth Bypass Test:                                                             |
|     - Request protected routes with missing, tampered, or expired session cookies |
|     - Expected: Immediate 401 Unauthorized redirect; security log entry emitted.  |
|                                                                                   |
|  2. Cross-Tenant Isolation Test:                                                  |
|     - Authenticate as Tenant A; forge request querying records belonging to       |
|       Tenant B (via modified UUIDs and header injection)                          |
|     - Expected: 404 Record Not Found. Zero data leakage across connection pool.   |
|                                                                                   |
|  3. SQL Injection Resistance:                                                     |
|     - Execute automated sqlmap-style vectors against all search & filter params   |
|     - Expected: 100% parameter escaping via non-emulated PDO prepared statements. |
|                                                                                   |
|  4. MFA Enforcement Test:                                                         |
|     - POST valid password; attempt direct bypass to /dashboard without TOTP token |
|     - Expected: 403 Forbidden; session locked until second factor verified.       |
|                                                                                   |
|  5. Rate Limiting Verification:                                                   |
|     - Transmit 50 concurrent login attempts within 2 seconds                      |
|     - Expected: IP throttling triggers HTTP 429 Too Many Requests after 5 attempts|
+-----------------------------------------------------------------------------------+
```

---

## 6. Implementation Roadmap

```
Phase 1: Foundation & Core Isolation
  - Setup repository structure (Laravel 11 + Inertia.js Vue 3 + Tailwind CSS).
  - Implement Landlord migration scripts and Tenant database provisioning manager.
  - Build dynamic tenant identification middleware (subdomain/domain extraction).

Phase 2: Security & Authentication Hardening
  - Implement Argon2id password hashing and account lockout threshold logic.
  - Develop TOTP two-factor authentication flow with QR code generation.
  - Implement OWASP security response headers and Redis-backed rate limiting.

Phase 3: Core CRM Engine & Business Logic
  - Build Lead, Organization, and Deal models with database migrations.
  - Create pipeline controllers with transaction-wrapped database state updates.
  - Build Vue 3 Kanban interface with drag-and-drop state management.

Phase 4: Audit Trail & RBAC System
  - Build immutable event-driven audit logging pipeline.
  - Implement dynamic role-based access control policies and middleware checks.
  - Create frontend audit exploration dashboard with payload diff inspection.

Phase 5: Automated Testing & Hardening
  - Write Pest test suite covering tenant isolation, authentication edge cases, and CSRF.
  - Run PHPStan static analysis at Level 8.
  - Configure GitHub Actions CI/CD workflows for automated verification on pull request.

Phase 6: Cloud Deployment & Presentation
  - Deploy Landlord and sample Tenant databases to Render.com / Railway.
  - Setup production environment secrets and SSL configuration.
  - Generate comprehensive README with architecture diagrams, API specs, and live demo link.
```
