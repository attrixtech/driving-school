# thrumble.driving-school — Complete Feature Guide

> **Brand:** Thrumble (`thrumble.driving-school`)  
> **Domain:** Driving School, Motor Training Institute & Multi-Branch Driver Academy ERP / SaaS  
> **Edition:** Multi-Tenant, Multi-Branch Light-Mode Operations ERP (Laravel 13 + Tailwind CSS 4 + Alpine.js 3)

---

## 1. Executive Overview

**thrumble.driving-school** is a multi-tenant, multi-branch Driving School Management ERP and SaaS platform tailored for the Indian motor training ecosystem. Built in a compact, high-density light-mode UI, it digitizes end-to-end academy operations — from capturing walk-in/website/Justdial enquiries and enrolling students with automated 18% GST tax invoices, to preventing instructor/vehicle double-bookings on a 7-day master calendar, tracking practical odometer kilometers and theory hours, managing RTO Learner/Permanent License milestones, issuing verifiable completion certificates, and monitoring fleet compliance and branch profitability.

### Ideal Target Business in India
- **Single & Multi-Branch Motor Driving Schools** (LMV manual/automatic cars and MCWG two-wheelers)
- **Regional Motor Training Academies** requiring strict branch-level operations and centralized owner visibility
- **Commercial / Multi-City Driving School Franchises & SaaS Resellers** onboarding multiple independent driving academies on a shared platform

### Core Value Proposition
1. **Zero Double-Bookings:** Server-side triple-conflict detection checks instructor availability overlaps, vehicle booking overlaps/maintenance status, and student schedule overlaps before confirming any lesson.
2. **Indian RTO & GST Compliance Out of the Box:** Tracks Learner License (LL) and Permanent Driving License (DL) lifecycles, CMVR Rule 31 theory curriculum & traffic signs, Form 5-style completion certificates with public verification URLs, and SAC `999293` tax invoices with 18% GST (`9% CGST + 9% SGST`) in INR (`₹`).
3. **Unified Operations & Self-Service:** Connects CRM leads, 1-click admissions, fee installments, fleet fuel/maintenance expense posting, instructor rosters, and a dedicated Student Self-Service Portal under one RBAC-enforced system.

### Quick Codebase Metrics

| Metric | Verified Count / Value |
|---|---|
| **Functional Modules** | **19** operational & platform modules (`4.1`–`4.19`) |
| **Eloquent Models** | **33** models (`app/Models/*.php`) |
| **HTTP Routes** | **78** routes (`routes/web.php`) + `/up` health endpoint |
| **Controllers** | **21** controllers (20 feature controllers + base `Controller`) |
| **Service Classes** | **5** domain services (`AdmissionService`, `BillingService`, `LessonSchedulerService`, `ProgressTrackerService`, `TheoryCurriculumService`) |
| **Database Migrations** | **13** migration files (3 default Laravel + 9 domain + 1 Spatie permission migration) |
| **User Roles & Permissions** | **9** RBAC roles & **35** granular permissions (`web` guard) |
| **Automated Tests** | **11** test files containing **42** test methods (`tests/Feature` & `tests/Unit`) |
| **Primary Stack** | PHP `^8.3`, Laravel `^13.17`, Spatie Permission `^8.5`, Tailwind CSS `^4.0`, Alpine.js `^3.17.5`, Vite `^8.0` |

---

## 2. Technology Stack & Architecture

Verified directly from `composer.json`, `package.json`, `bootstrap/app.php`, `config/`, and `vite.config.js`:

| Layer | Technology / Package | Details |
|---|---|---|
| **Runtime & Framework** | PHP `^8.3`, Laravel Framework `^13.17` | MVC + Service-layer architecture (`app/Services/`) |
| **Authentication & RBAC** | Laravel Session Auth (`web` guard) + `spatie/laravel-permission` `^8.5` | `Gate::before` super-admin bypass in `AppServiceProvider`; middleware aliases `role`, `permission`, `role_or_permission` in `bootstrap/app.php` |
| **Multi-Tenancy & Branch Scoping** | Custom `BelongsToTenant` trait + `TenantBranchMiddleware` | Shared database with automatic `tenant_id` assignment on `creating` and Eloquent global scope `tenant`; session-backed active tenant & branch context |
| **Frontend UI & Interactivity** | Blade templates + Tailwind CSS `^4.0.0` (`@tailwindcss/vite`) + Alpine.js `^3.17.5` | Compact 13px light-mode UI (`resources/css/app.css`), `Inter` Google Font + Bunny `Instrument Sans`, Vite `^8.0.0` + `laravel-vite-plugin` `^3.1` |
| **Database & Queue Config** | SQLite default in `.env.example` & `phpunit.xml` (`:memory:`); MySQL/MariaDB compatible migrations | `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database` in `.env.example`; `decimal` precision on all financial/hour columns; `DB::transaction()` across admissions, billing, scheduling, users, branches |
| **PDF / Printouts** | Native HTML + `@media print` CSS (`window.print()`) | Dedicated print templates for Tax Invoices, Admission Vouchers, and Completion Certificates (no third-party PDF package such as DomPDF/Snappy installed) |
| **Exports** | Native PHP `fputcsv` streaming responses | Dynamic CSV downloads for Students Directory and Financial Invoice Ledger (no Maatwebsite Excel package installed) |
| **Developer & QA Tooling** | `laravel/tinker` `^3.0`, `laravel/pail` `^1.2.5`, `laravel/pint` `^1.27`, `phpunit/phpunit` `^12.5.12`, `mockery/mockery` `^1.6`, `fakerphp/faker` `^1.23` | `composer setup`, `composer dev`, `composer test` scripts |

---

## 3. User Roles & Access Control

RBAC is implemented via **`spatie/laravel-permission`** (`guard_name = 'web'`) in `Database\Seeders\RolePermissionSeeder`, supplemented by `App\Http\Middleware\EnsureRole`, `App\Providers\AppServiceProvider` (`Gate::before` for `super_admin`), and `User::canAccessBranch()`.

### 3.1 Defined Roles (9 Roles)

| Role Slug | Display Name | Primary Portal / Landing Route | Access Scope |
|---|---|---|---|
| `super_admin` | Super Admin | `/dashboard` or `/superadmin/tenants` | Global platform control; bypasses all permissions via `Gate::before`; accesses `/superadmin/tenants*` |
| `business_owner` | Business Owner | `/dashboard` | Full tenant access across all branches (`canAccessBranch` returns `true` for all tenant branches); manages users, branches, settings, reports, finances |
| `school_admin` | School Admin | `/dashboard` | Same 34 tenant permissions as `business_owner` (all except `superadmin.manage`); `isBusinessOwner()` returns `true` |
| `branch_manager` | Branch Manager | `/dashboard` | All day-to-day operational permissions (CRM, admissions, students, schedules, training, instructors, fleet, courses, licensing, certificates, billing, expenses, reports, notifications); **excludes** `users.manage`, `branches.manage`, `settings.manage`, `superadmin.manage` |
| `admission_executive` | Admission Executive | `/dashboard` | Dashboard, leads, admissions, students (`view`/`manage`/`portal`), courses (`view`), licensing (`view`/`manage`), certificates (`view`), billing (`view`/`collect`), notifications (`view`/`send`) |
| `receptionist` | Receptionist | `/dashboard` | Dashboard, leads, admissions, students (`view`), schedules (`view`/`manage`), courses (`view`), billing (`view`/`collect`), notifications (`view`) |
| `instructor` | Instructor | `/dashboard` | Dashboard, students (`view`), schedules (`view`/`complete`), training (`view`/`manage`), fleet (`view`), certificates (`view`) |
| `accountant` | Accountant | `/dashboard` | Dashboard, students (`view`), billing (`view`/`collect`/`expenses`), reports (`view`/`export`) |
| `student` | Student | `/student/portal` | Restricted to `student.portal` (strictly own `Student` record linked by `user_id`) and `training.view` (Theory & Traffic Signs Hub) |

### 3.2 Granular Permissions Matrix (35 Permissions)
`dashboard.view`, `leads.view`, `leads.manage`, `admissions.view`, `admissions.create`, `students.view`, `students.manage`, `students.export`, `student.portal`, `schedules.view`, `schedules.manage`, `schedules.complete`, `training.view`, `training.manage`, `instructors.view`, `instructors.manage`, `fleet.view`, `fleet.manage`, `courses.view`, `courses.manage`, `licensing.view`, `licensing.manage`, `certificates.view`, `certificates.issue`, `billing.view`, `billing.collect`, `billing.expenses`, `reports.view`, `reports.export`, `notifications.view`, `notifications.send`, `users.manage`, `branches.manage`, `settings.manage`, `superadmin.manage`.

> **Backend Enforcement:** Every route in `routes/web.php` is protected by `permission:<name>` or `role:super_admin` middleware. `UserController`, `BranchController`, and `TrainingController::attendTheoryClass()` also perform explicit tenant ownership checks (`abort(403)`).

---

## 4. Detailed Module-by-Module Feature Breakdown

### 4.1 Authentication, Session Context & Persona Switcher
- **Controller:** `AuthController` (`resources/views/auth/login.blade.php`, `layouts/app.blade.php`)
- **Features:**
  - Standard email + password login requiring `is_active = true` (`Auth::attempt(..., ['is_active' => true])`) with "Remember me" support and session regeneration.
  - **Context Hydration (`syncSessionContext`):** Automatically sets `active_tenant_id`, `active_tenant_name`, `active_branch_id`, and `active_branch_name` in session on login (falling back to the tenant's main branch if user has no `branch_id`).
  - **Role-Based Home Routing:** Users without `dashboard.view` who have `student.portal` (e.g., `student`) redirect to `/student/portal`; all other authenticated users redirect to `/dashboard`.
  - **1-Click Demo Quick-Login (`POST /quick-login`):** Login screen cards (Owner, Branch Manager, Driving Instructor, Student) and top-right header dropdown (adds Platform Super Admin) allow instant session switching between seeded personas.

### 4.2 SaaS Platform Super-Admin & Multi-Tenant Management
- **Controller:** `SuperAdminController` | **Model:** `Tenant` | **Route Prefix:** `/superadmin/tenants` (`role:super_admin`)
- **Features:**
  - **Platform-Wide Telemetry Cards:** Total academies, active paid plans, trial accounts, total students across all tenants (`withoutGlobalScopes()`), total managed fleet vehicles, and aggregate gross invoiced revenue.
  - **Search & Filtering:** Search tenants by academy name, email, or phone; filter by `subscription_status`.
  - **Tenant Onboarding (`POST /superadmin/tenants`):** Creates a `Tenant` with auto-generated unique slug (`Str::slug(name)-rand(100,999)`), contact person, email, phone, `subscription_plan` (`Starter`, `Professional`, `Enterprise`, `Multi-Branch Fleet`), `subscription_status`, 1-year `subscription_ends_at`, and configurable resource quotas (`max_branches`, `max_students`, `max_vehicles`).
  - **Subscription Updates (`POST /superadmin/tenants/{tenant}/subscription`):** Updates plan tier, status, and resource caps via modal.
  - **Tenant Isolation:** `BelongsToTenant` trait automatically sets `tenant_id` on model creation and applies a global `WHERE tenant_id = ?` query scope across 29 tenant-scoped models (explicitly bypassed on `User` to avoid auth recursion, and lifted for `super_admin` when no tenant is pinned in session).

### 4.3 Multi-Branch Network & Company Legal Settings
- **Controllers:** `BranchController`, `SettingController` | **Models:** `Branch`, `Company` | **Middleware:** `TenantBranchMiddleware`
- **Features:**
  - **Topbar Branch Switcher (`POST /branch/{branch}/switch`):** Authorized users can switch their active operating branch; `User::canAccessBranch()` verifies ownership (`super_admin` / `business_owner` / assigned `branch_id` / `user_branches` pivot).
  - **Branch Directory & KPIs (`/branches`):** Shows total branches, active locations, total instructors, total vehicles, and per-branch student/instructor/vehicle/admission counts; supports search (name, code, city, address, phone) and active/inactive filter.
  - **Branch Lifecycle Management:**
    - Create branch (`code` auto-uppercased and unique per `tenant_id`; first branch auto-promoted to `is_main_branch`; creator auto-attached via `user_branches`).
    - Edit branch details and sync session name if currently active.
    - Toggle active/inactive status with guard preventing deactivation of the primary headquarters (`is_main_branch`).
    - Promote any branch to primary headquarters (`setMain`), demoting previous main branch inside a transaction.
  - **Company Profile (`/settings/company`):** Manage `legal_name`, `trade_name`, `gstin`, `phone`, `email`, `address`, `city`, `state`, `postal_code` (plus secondary branch creation modal).

### 4.4 Staff, Users & Role Assignment
- **Controller:** `UserController` | **Models:** `User`, `Role`, `Instructor`
- **Features:**
  - **Staff Directory & KPIs (`/users`):** Displays total users, active staff, instructors, and admins/managers; supports search (name, email, phone) and filtering by role, branch (`branch_id` or `user_branches`), and active status.
  - **User Provisioning (`POST /users`):** Creates user with hashed password, assigns Spatie role (`syncRoles`), syncs primary `branch_id` + multi-branch access (`user_branches`), and blocks non-super-admins from assigning `super_admin`.
  - **Auto-Instructor Creation:** Creating or updating a user to `role_slug = 'instructor'` automatically provisions a linked `Instructor` profile (`INS-...` code, default license number, 3-year expiry, hourly rate) if one does not exist, or syncs name/email/phone/branch if it already exists.
  - **Account Controls:** Edit profile/role/branches, toggle active/disabled status (with self-disable protection), and reset password (`confirmed`, min 6 chars) with `ActivityLog` audit entries.

### 4.5 Operations Dashboard & Expiry Alert Engine
- **Controller:** `DashboardController` | **Route:** `GET /dashboard`
- **Features:**
  - **6 Operational & Financial KPI Cards:** Total Students (Active/Completed split), Today's Admissions, Today's Lessons (Completed/Missed split), Vehicles Active vs Total, Month Collection (plus Today's collection), and Fee Pending (plus Estimated Net Profit).
  - **Proactive 20-Day Expiry Alerts:**
    - Vehicle **PUC** (`pollution_expiry_date <= +20 days`) warning alerts.
    - Vehicle **Insurance** (`insurance_expiry_date <= +20 days`) danger alerts.
    - Student **Learner License** (`ll_expiry_date <= +20 days` for non-completed students) warning alerts with direct link to student profile.
  - **Actionable Panels:** Today's Training Schedule table with inline "Record Attendance" CTA for scheduled sessions, Recent Admissions table with balance badges, and Recent CRM Enquiries cards with 1-click `+ Convert to Admission` links.

### 4.6 CRM, Enquiries & Call Follow-up Logs
- **Controller:** `LeadController` | **Models:** `Lead`, `LeadFollowup` | **Routes:** `/crm/leads*`
- **Features:**
  - **Lead Capture (`POST /crm/leads`):** Generates `LEAD-YYYY-XXXXX` reference; captures `full_name`, `phone`, `email`, `city`, `course_id`, `source` (`walkin`, `website`, `phone`, `referral`, `social_media`, `justdial`, `other`), `status` (`new`, `contacted`, `interested`, `trial_booked`, `admitted`, `lost`), `follow_up_date`, and `notes`.
  - **CRM Telemetry & Filters:** Tracks Total Inquiries, Follow-ups Due Today, Overdue Follow-ups (`follow_up_date < today` and not `admitted`/`lost`), Total Call Logs, and Converted Admissions. Filterable by search term, status pills, `Due Today`, and `Overdue`.
  - **Omnichannel Call Logs & Follow-up Thread (`POST /crm/leads/{lead}/followup` & `GET /crm/leads/{lead}/logs`):**
    - Records `communication_channel` (`call`, `whatsapp`, `email`, `in_person`, `sms`), `outcome` (`connected`, `no_answer`, `callback_requested`, `not_interested`, `enrolled`), `notes`, and `next_followup_date`.
    - Automatically updates lead status (`enrolled` → `admitted`, `not_interested` → `lost`, others → `contacted`) and updates `follow_up_date`.
    - UI features inline expandable accordion rows, a full Call Logs modal (fetched/hydrated), and `tel:` click-to-call / `wa.me` WhatsApp quick links.
  - **1-Click Lead Conversion:** Links directly to `/admissions/create?lead_id={id}`, pre-filling name, phone, email, city, and interested course, and marks the lead `admitted` upon submission.

### 4.7 Student Admissions & Printable Vouchers
- **Controller:** `AdmissionController` | **Service:** `AdmissionService` | **Models:** `Admission`, `Student`, `Invoice`, `Payment`, `StudentProgress`
- **Features:**
  - **Live Alpine.js Fee Calculator (`/admissions/create`):** Dynamically filters packages by selected course, switches base fee between course `default_fee` and package `package_fee`, subtracts `discount_amount`, calculates `18% GST` (`9% CGST + 9% SGST`), and displays real-time `Total Payable` and `Balance Due` after initial payment.
  - **Transactional Admission Creation (`AdmissionService::createAdmission`):**
    1. Creates `Student` (`STU-YYYY-XXXXX`) or attaches existing student; sets `dl_status` to `ll_issued` if LL number provided.
    2. Creates `Admission` (`ADM-YYYY-XXXXX`) with `expected_completion_date` derived from package/course `duration_days`.
    3. Generates GST `Invoice` (`INV-YYYY-XXXXX`, 7-day due date, 18% tax).
    4. If `initial_payment_amount > 0`, generates `Payment` receipt (`RCP-YYYY-XXXXX`) and updates invoice/admission `paid_amount`, `balance_amount`, and status (`paid` or `partially_paid`).
    5. Initializes `StudentProgress` with required practical and theory hours from package or course.
    6. Records audit trail in `ActivityLog` and marks converted `Lead` as `admitted`.
  - **Printable Admission Voucher (`GET /admissions/{admission}/print`):** Print-formatted voucher showing school GSTIN, student demographics, course/package breakdown, fee summary, Terms & Declarations (12-hour cancellation notice, 6-month validity), and Student/Authorized Signatory blocks.

### 4.8 Student Directory, Document Vault & Self-Service Portal
- **Controller:** `StudentController` | **Models:** `Student`, `StudentDocument`
- **Features:**
  - **Student Directory (`/students`):** Paginated list with search (`first_name`, `last_name`, `student_code`, `phone`, `learner_license_number`), status filter (`enrolled`, `in_training`, `training_completed`, `completed`), inline progress bar, and CSV export.
  - **360° Student Dossier (`/students/{student}`):** Five-tab Alpine.js view covering:
    1. *Practical Lessons & Attendance Log* (date/slot, topic, instructor, vehicle, km driven, rating, notes).
    2. *Documents Vault* (`POST /students/{student}/documents` accepting `pdf,jpg,jpeg,png` up to 5MB stored on `public` disk under `student_documents/{id}`; types: `aadhaar`, `ll_copy`, `medical_certificate`, `passport`, `voter_id`, `photo`; staff verification via `POST /students/documents/{document}/verify`).
    3. *Licensing & RTO* (LL details, expiry highlighting, 7-stage DL milestone modal).
    4. *Invoices & Payments* (admission-wise balances and quick `+ Collect Fee` shortcut).
    5. *Mock Tests* (attempt history & pass/fail badges).
  - **Student Self-Service Portal (`/student/portal`):**
    - Students with `student` role are locked strictly to their own `user_id`-linked `Student` record (`abort(404)` if unlinked).
    - Staff with `students.view` get a **Staff Switcher** dropdown and Prev/Next student navigation buttons (`?student_id=`).
    - Displays course header, progress meters, next confirmed driving lesson (date/time, instructor phone, vehicle), practical driving history, GST invoice links, RTO driving test prep tips (3-point turn, gradient hill start, `'8'` & `'H'` track), and traffic signs quick reference.

### 4.9 Courses, Vehicle Categories & Training Packages
- **Controller:** `CourseController` | **Models:** `VehicleCategory`, `Course`, `CoursePackage` | **Route:** `/courses`
- **Features:**
  - **Vehicle Categories:** Seeded with `LMV` (Four Wheeler), `MCWG` (Two Wheeler), and `LMV-A` (Automatic Four Wheeler).
  - **Course Management (`POST /courses`):** Auto-generates `CRS-XXXXXX` code; configures `vehicle_category_id`, `transmission_type` (`manual`, `automatic`, `both`), `duration_days`, `total_practical_hours`, `total_theory_hours`, `default_fee`, and `has_simulator` flag.
  - **Commercial Packages (`POST /courses/{course}/packages`):** Auto-generates `PKG-XXXXXX` code; configures `duration_days`, `practical_sessions_count`, `theory_sessions_count`, `package_fee`, and service flags (`includes_ll_assistance`, `includes_dl_test_assistance`, `includes_doorstep_pickup`).

### 4.10 Instructor Management & Availability
- **Controller:** `InstructorController` | **Models:** `Instructor`, `InstructorAvailability` | **Route:** `/instructors`
- **Features:**
  - **Instructor Registry:** Lists code (`INST-...`), experience years, contact info, branch, commercial license number with 30-day expiry warning badge, certified `vehicle_types` badges, completed session count, star rating, and status (`active`, `on_leave`, `inactive`).
  - **Create Instructor (`POST /instructors`):** Registers trainer with license expiry, vehicle classes array, `monthly_salary`, `hourly_rate`, and automatically generates default weekly availability slots (Monday–Saturday, `07:00:00` to `18:00:00`).

### 4.11 Fleet Registry, Statutory Documents, Fuel & Maintenance
- **Controller:** `VehicleController` | **Models:** `Vehicle`, `VehicleDocument`, `VehicleFuelLog`, `VehicleMaintenance`
- **Features:**
  - **Vehicle Registry (`/vehicles`):** Tracks `registration_number`, `make`, `model`, `year`, `color`, `vehicle_category_id`, `transmission` (`manual`, `automatic`), `fuel_type` (`petrol`, `diesel`, `cng`, `electric`, `hybrid`), `dual_control_fitted` (`yes`/`no`), `odometer_reading`, `status` (`active`, `in_maintenance`, `breakdown`, `retired`), and statutory expiry dates (`insurance`, `fitness`, `pollution`, `permit`, `road_tax`) with 20-day visual expiry warnings.
  - **Fuel Logging (`/fleet/fuel-maintenance` & `POST /fleet/fuel`):** Records date, liters, `cost_per_liter`, auto-calculated `total_cost`, `odometer_reading`, `station_name`, and `receipt_number`. Automatically updates vehicle odometer if higher and **automatically creates an `Expense` record** under category `fuel`.
  - **Maintenance Logging (`POST /fleet/maintenance`):** Records `service_type`, `service_date`, `cost`, `odometer_reading`, `workshop_name`, `invoice_number`, `next_service_due_date`, and `description`; **automatically creates an `Expense` record** under category `maintenance`.

### 4.12 Smart Training Scheduler, Conflict Engine & 7-Day Master Calendar
- **Controller:** `LessonSchedulerController` | **Service:** `LessonSchedulerService` | **Models:** `LessonSchedule`, `LessonAttendance`
- **Features:**
  - **Triple-Conflict Detection Engine (`detectConflicts`):** Runs before creating any lesson (`ValidationException` on `schedule_conflict` if any fail):
    1. **Instructor Conflict:** Checks overlapping `start_time < endTime AND end_time > startTime` for the same `instructor_id` on `scheduled_date` where status is `scheduled` or `in_progress`.
    2. **Vehicle Conflict:** Blocks vehicles marked `in_maintenance`, `breakdown`, or `retired`, and checks overlapping bookings for the same `vehicle_id`.
    3. **Student Conflict:** Blocks overlapping bookings for the same `student_id`.
  - **Lesson Booking (`/schedules/create` & `POST /schedules`):** Supports lesson types `practical`, `theory`, `simulator`, `assessment`, `mock_test`; auto-computes `duration_minutes`.
  - **Daily Schedule List (`/schedules`):** Date- and status-filtered daily roster with quick completion trigger.
  - **7-Day Master Calendar (`/schedules/calendar`):** Monday-to-Sunday weekly grid with Prev/Current/Next week navigation, Jump-to-Week date picker, filters (Branch including `All Branches`, Instructor, Status), and weekly telemetry (Week Sessions, Completed, Scheduled, Total Training Hours).
  - **Lesson Completion & Odometer Check-In (`/schedules/{schedule}/complete`):** Records attendance (`present`, `absent`, `late`), actual start/end time, start & end odometer (live Alpine.js `kmDriven` preview), updates vehicle `odometer_reading`, stores 1–5 star rating, student feedback, and instructor notes, and triggers `StudentProgress::recalculate()`.

### 4.13 Training Progress, Theory Curriculum Hub & RTO Mock Tests
- **Controller:** `TrainingController` | **Services:** `ProgressTrackerService`, `TheoryCurriculumService` | **Models:** `StudentProgress`, `MockTest`, `TheoryClass`, `TheoryAttendance`
- **Features:**
  - **Progress Matrix & Calculation Engine (`/training/progress` & `StudentProgress::recalculate()`):**
    - Aggregates completed `practical` schedule hours, completed `theory` schedule hours + `present` `TheoryAttendance` records (1.0 hr each), and passed `MockTest` count.
    - **Weighted Formula:** `overall_progress_percentage = round((min(1, prac / reqPrac) * 70) + (min(1, theo / reqTheo) * 30), 2)` (70% Practical, 30% Theory).
    - **DL Readiness Rule:** Sets `eligible_for_dl_test = true` when `completed_practical_hours >= required_practical_hours` AND `mock_tests_passed_count >= 1`. Marks `course_completed = true` when percentage reaches `100`.
  - **RTO Mock Tests (`/training/mocktests` & `POST /training/mocktests`):** Records attempts across 4 categories (`road_signs`, `traffic_regulations`, `vehicle_controls`, `comprehensive_rto`), auto-computes `score_percentage`, evaluates `is_passed` (`correct_answers >= passing_score`), and recalculates `StudentProgress`.
  - **Traffic Signs & Theory Learning Hub (`/training/theory`):** Four-tab interactive hub:
    1. *Traffic Signs Directory:* **29** cataloged signs/markings/signals across 5 categories (`mandatory` 10, `cautionary` 8, `informatory` 4, `markings` 4, `hand_signals` 3) with shape, color, MV Act penalty details, driving tips, category filter, and keyword search.
    2. *RTO Theory Curriculum:* **7** CMVR Rule 31 theory modules (Cockpit Drill & DSSSM, Clutch Dynamics & Stopping Distances, Signs & Markings, MSPSL & Roundabouts, Precision Parking & Hill Start, Night & Monsoon Driving, MV Act & Section 134A Good Samaritan / Golden Hour).
    3. *Interactive Practice Quiz:* Client-side Alpine.js self-check quiz (5 multiple-choice questions from `TheoryCurriculumService::getPracticeQuiz()`).
    4. *Classroom Batches & Attendance:* Schedule live/online theory classes (`POST /training/theory/classes` with `max_seats`, `room_or_link`) and mark student `present`/`absent` attendance (`POST /training/theory/classes/{class}/attend`).

### 4.14 RTO Licensing Lifecycle Tracking
- **Controller:** `LicensingController` | **Route:** `/licensing/records` & `POST /students/{student}/license`
- **Features:**
  - Dedicated tracker listing Learner License number, issue/expiry dates (with 20-day `Expiring Soon!` flag), RTO test appointment date, RTO office (e.g., `UP-80 Agra RTO`), and Permanent DL number.
  - Supports 7-stage `dl_status` lifecycle: `not_applied` → `ll_applied` → `ll_issued` → `dl_applied` → `dl_test_scheduled` → `dl_passed` → `dl_issued`.
  - Quick status filter pills (`All Students`, `LL Issued`, `DL Test Scheduled`, `Permanent DL Issued`).

### 4.15 Completion Certificates & Public Online Verification
- **Controller:** `CertificateController` | **Model:** `Certificate`
- **Features:**
  - **Issuance (`/certificates` & `POST /certificates/issue`):** Lists students marked `eligible_for_dl_test = true`; generates certificate (`CERT-YYYY-XXXXXX`) with 32-character `verification_code`, `practical_hours_completed`, `theory_hours_completed`, `final_grade` (50–100%), and updates student status to `training_completed`.
  - **Printable Certificate View (`GET /certificates/{certificate}`):** Formal serif certificate layout displaying academy header, student name, course & vehicle category code, completed hours, grade, Chief Driving Instructor & Academy Principal signatures, verification code block, and print button.
  - **Public Verification Endpoint (`GET /certificates/verify/{code}`):** Unauthenticated route (`Certificate::withoutGlobalScopes()`) allowing RTO officials or employers to verify student name, certificate number, course, issuing academy, branch, issue date, hours, and grade.

### 4.16 Finance, 18% GST Invoicing, Installments & Expenses
- **Controller:** `BillingController` | **Service:** `BillingService` | **Models:** `Invoice`, `Payment`, `Expense`
- **Features:**
  - **GST Invoices (`/billing/invoices` & `/billing/invoices/{invoice}`):** Filterable by `unpaid`, `partially_paid`, `paid`. Printable Tax Invoice displays company `GSTIN`, SAC Code `999293`, taxable subtotal, concession/discount, split `CGST @ 9.0%` + `SGST @ 9.0%`, total, paid amount, balance due, declaration, and signature blocks.
  - **Installment Fee Collections (`/billing/payments` & `POST /billing/payments`):** Generates `RCP-YYYY-XXXXXX` receipts across 6 payment modes (`cash`, `upi`, `razorpay`, `card`, `bank_transfer`, `cheque`), records `transaction_reference`, and atomically updates linked `Invoice` and `Admission` balances and statuses.
  - **Operating Expenses (`/billing/expenses` & `POST /billing/expenses`):** Tracks branch overheads across categories (`fuel`, `maintenance`, `rent`, `electricity`, `salary`, `rto_fee`, `marketing`, `office_supplies`, `other`), optionally linked to a `Vehicle`, with payment mode, vendor (`paid_to`), and reference number.

### 4.17 Reports, Business Intelligence & CSV Exports
- **Controller:** `ReportController`, `StudentController::exportCsv` | **Routes:** `/reports`, `/reports/export/financial-csv`, `/students/export/csv`
- **Features:**
  - **Financial Health Overview:** Month Fee Collections vs Total Collected, Month Operating Expenses vs Total Expenses, Estimated Net Profit (`month_collection - month_expenses`), and Outstanding Receivables vs Total Invoiced.
  - **Operational Breakdowns:** Course-wise Revenue & Admissions count, Overhead Expenses by Category, Instructor Productivity & Ratings (`completed_sessions` + star rating), and Fleet Utilization & Running Costs (`lesson_schedules_count`, `total_fuel_cost`, `total_maintenance_cost`).
  - **Streaming CSV Exports:** Student directory CSV (`/students/export/csv`) and Financial invoice ledger CSV (`/reports/export/financial-csv`). *(See Section 9 Implementation Notes regarding column names in the financial CSV export.)*

### 4.18 Communications & Notification Gateway Hub
- **Controller:** `NotificationController` | **Model:** `Notification` | **Route:** `/notifications`
- **Features:**
  - **Channel Telemetry & Filtering:** Counts and filters transmissions across `whatsapp`, `sms`, `email`, and `system`.
  - **Simulated Alert Dispatcher (`POST /notifications/send`):** Supports 4 pre-built templates (`lesson_reminder`, `fee_reminder`, `ll_expiry`, `form5_ready`) plus `custom` messages; logs transmissions to the `notifications` table and `ActivityLog`, and supports `POST /notifications/{notification}/read` to mark read.

### 4.19 Public Website & Online Enquiry Portal
- **Controller:** `PublicPortalController` | **Routes:** `GET /portal`, `POST /portal/enquiry`
- **Features:**
  - Public-facing academy landing page showcasing the company brand, active driving courses with fees, practical/theory hours, and dual-control highlights.
  - Online Callback & Admission Request form allowing prospects to select a branch, enter contact details, choose an interested course, and submit preferred timings — automatically creating a `WEB-YYYY-XXXXX` lead in CRM with `source = 'website'` and `follow_up_date = today`.

---

## 5. Dashboards, Analytics, Reports & Exports

- **Operations Dashboard (`/dashboard`):** 6 real-time KPI cards, 20-day expiry alert banners (PUC, Insurance, Learner License), Today's Training Schedule table, Recent Admissions table, and Recent CRM Enquiries widget.
- **BI & Reports Console (`/reports`):** Financial P&L summary cards (`month_collection`, `month_expenses`, `estimated_profit`, `total_outstanding`), Course-wise Revenue breakdown, Expense Category breakdown, Instructor Productivity & Ratings table, and Fleet Utilization & Running Cost table. *(Note: All analytics are rendered via clean Tailwind KPI cards and tables; no JS charting library is bundled.)*
- **Printable HTML Documents (`@media print`):**
  1. Official Student Admission Voucher (`/admissions/{admission}/print`)
  2. GST Tax Invoice (`/billing/invoices/{invoice}`)
  3. Driver Training Completion Certificate (`/certificates/{certificate}`)
- **Downloadable CSV Exports:**
  1. Students Directory CSV (`/students/export/csv`) — Student Code, Name, Phone, Email, Branch, Course, Status, Progress %, LL Number, LL Expiry Date.
  2. Financial Invoices Ledger CSV (`/reports/export/financial-csv`) — Invoice Number, Date, Student, Branch, Subtotal, CGST/SGST, Total, Paid, Due, Status.

---

## 6. Indian Business & Compliance Features

Verified directly in migrations, seeders, services, and Blade views:
- **Indian Currency Formatting:** `INR` / `₹` symbol configured on `Company` and `Tenant`, formatted across all billing, expense, course, and reporting views (`en-IN` formatting on admission calculator).
- **GST & Tax Compliance:** Automated **18% GST** calculation (`9% CGST + 9% SGST`), **SAC Code `999293`** (Driving tuition), company `GSTIN` (`09AABCT1234F1Z8` in demo seed) and state code display on Tax Invoices.
- **RTO & Motor Vehicles Act Alignment:**
  - Vehicle categories mapped to Indian RTO license classes: **LMV** (Four Wheeler), **MCWG** (Two Wheeler), **LMV-A** (Automatic Car).
  - **Learner License (LL)** & **Permanent Driving License (DL)** tracking with 7 RTO milestones, `dl_rto_office` (e.g., `UP-80 Agra RTO`), and 20-day LL expiry alerts.
  - **CMVR Rule 31** aligned 7-module theory curriculum, **Section 134A Good Samaritan Law**, Golden Hour protocols, `mParivahan`/`DigiLocker` document notes, and Indian MV Act penalty citations in `TheoryCurriculumService`.
  - **Form 5-style Certificate** (`FORM5-2026-THRUMBLE-0001` in seed data) with public online verification URL.
- **KYC & Fleet Statutory Documents:**
  - Student document types: **Aadhaar**, **PAN** (migration comment), **Passport**, **Voter ID**, **Learner License Copy**, **Medical Fitness Certificate (Form 1A)**, Photograph.
  - Fleet statutory validity tracking: **PUC (Pollution Under Control)**, **Insurance**, **Fitness Certificate**, **Permit**, and **Road Tax** with 20-day expiry alerts.
- **Indian Payment Modes & Local Context:** Supports `cash`, `upi` (GPay/PhonePe/Paytm), `razorpay`, `card`, `bank_transfer` (NEFT), and `cheque`; seeded with Indian addresses/utilities (e.g., Agra, UP; Torrent Power; Indian Oil; Justdial lead source; TRAI DLT-labeled SMS and WhatsApp Business gateway hub).

---

## 7. Data Model & Core Entities

All 33 Eloquent models (`app/Models/`) and their underlying tables:

| Domain | Models & Tables | Key Relationships & Traits |
|---|---|---|
| **SaaS & Organization** | `Tenant`, `Company`, `Branch` | `Tenant` `hasOne(Company)`, `hasMany(Branch, User, Student, Instructor, Vehicle, Course, Admission, Invoice, Payment)`. `Branch` uses `BelongsToTenant`, `SoftDeletes`, `belongsToMany(User, 'user_branches')`. |
| **Auth, RBAC & Audit** | `User`, `Role`, `Permission`, `ActivityLog`, `Notification` | `User` uses `HasRoles`, `BelongsToTenant`, `belongsTo(Branch)`, `belongsToMany(Branch, 'user_branches')`, `hasOne(Student)`, `hasOne(Instructor)`. `ActivityLog::record()` logs module, action, description, JSON properties, IP. |
| **CRM & Admissions** | `Lead`, `LeadFollowup`, `Student`, `StudentDocument`, `Admission` | `Lead` `hasMany(LeadFollowup)`. `Student` `hasMany(Admission, StudentDocument, LessonSchedule, PracticalAssessment, MockTest, Invoice, Payment, Certificate)`, `hasOne(StudentProgress)`, `hasOne(Admission)->latestOfMany()`. |
| **Courses & Fleet** | `VehicleCategory`, `Course`, `CoursePackage`, `Instructor`, `InstructorAvailability`, `Vehicle`, `VehicleDocument`, `VehicleFuelLog`, `VehicleMaintenance` | `Course` `belongsTo(VehicleCategory)`, `hasMany(CoursePackage, Admission)`. `Instructor` `hasMany(InstructorAvailability, LessonSchedule, PracticalAssessment)`. `Vehicle` `hasMany(VehicleDocument, VehicleFuelLog, VehicleMaintenance, LessonSchedule)`. |
| **Scheduling & Training** | `LessonSchedule`, `LessonAttendance`, `PracticalAssessment`, `TheoryClass`, `TheoryAttendance`, `MockTest`, `StudentProgress` | `LessonSchedule` `hasOne(LessonAttendance)`, `hasOne(PracticalAssessment)`. `TheoryClass` `hasMany(TheoryAttendance)`. `StudentProgress` recalculates weighted 70/30 progress and DL readiness. |
| **Finance & Certification** | `Invoice`, `Payment`, `Expense`, `Certificate` | `Invoice` `hasMany(Payment)`, `belongsTo(Admission, Student, Branch)`. `Expense` optionally `belongsTo(Vehicle)`. `Certificate` links `Student`, `Admission`, `Branch`, and `issuedBy` (`User`). |

---

## 8. APIs, Automation & Integrations

- **JSON / AJAX Endpoints:**
  - `GET /crm/leads/{lead}/logs` (`crm.leads.logs`) — Returns JSON payload `{ lead, followups }` with loaded `user`, `course`, `assignedUser`, and `branch` relations for the CRM Call Logs modal.
  - `bootstrap/app.php` configures JSON exception rendering for `api/*` or `ExpectsJson` requests, though **no `routes/api.php` file or Sanctum token API routes are currently defined**.
- **Webhooks & External Gateways:**
  - **No live external API integrations or webhook receivers** are wired in code.
  - `NotificationController` records **simulated** WhatsApp Business, TRAI DLT SMS, SMTP Email, and in-app notifications in the `notifications` table.
  - `razorpay` is available as a `payment_mode` enum value for manual/recorded payment entries, without Razorpay SDK checkout/webhook verification.
  - Click-to-call (`tel:`) and click-to-WhatsApp (`https://wa.me/`) links are rendered in the CRM Leads UI.
- **Console & Scheduled Tasks:** `routes/console.php` contains only the default `inspire` Artisan command; no scheduled cron jobs or queued `App\Jobs` / `App\Notifications` classes are defined.
- **Multi-Tenant & Multi-Branch Support:** Fully implemented at the database, middleware (`TenantBranchMiddleware`), model (`BelongsToTenant`), and UI topbar switcher levels.

---

## 9. Deployment & Hosting Readiness + Implementation Notes

### 9.1 Deployment & Thrumble Managed Hosting Compatibility
- **Standard Laravel 13 Footprint:** Requires only PHP `^8.3`, standard PDO (`sqlite` or `mysql`), and Node/Vite asset build (`npm run build`). Zero heavy system binaries (no Chromium/Puppeteer, wkhtmltopdf, Imagick, or Redis required; `.env.example` defaults to `sqlite` + `database` session/cache/queue drivers).
- **One-Command Setup (`composer.json`):** `composer setup` handles `.env` creation, `key:generate`, `migrate --force`, and `npm run build`.
- **Rich Demo Seeders:** `DatabaseSeeder` + `RolePermissionSeeder` + `CalendarScheduleSeeder` populate 1 tenant (`thrumble.driving-school`), 2 Agra branches (`SANJAY-01`, `KAMLA-02`), 6 demo persona logins (password `password123`), 3 vehicle categories, courses/packages, 3 instructors, 4 vehicles with statutory expiry triggers, 3 CRM leads with call logs, 8 students, 3 weeks of calendar schedules, 4 theory batches, mock tests, 1 certificate (`FORM5-2026-THRUMBLE-0001`), and operating expenses.

### 9.2 Honest Implementation Notes & Observed Codebase Gaps
To ensure complete technical accuracy for buyers and engineering teams, the following gaps/quirks were observed during code inspection:
1. **No REST API / Sanctum Package:** Although `README.md` mentions Sanctum, `laravel/sanctum` is not listed in `composer.json` and `routes/api.php` does not exist.
2. **Simulated Notification Gateway & Manual Payment Modes:** `NotificationController` persists notification logs to the database rather than calling live WhatsApp/SMS/SMTP APIs; `razorpay` is a payment mode label only.
3. **HTML Print-to-PDF & Certificate QR Placeholder:** Invoices, admission vouchers, and certificates use browser `@media print` HTML templates rather than server-side PDF generation; `certificates/show.blade.php` renders a dashed text box showing the first 16 characters of `verification_code` rather than a graphical QR code SVG/image.
4. **Property Mismatches in Two Templates / Exports (Minor Bugs):**
   - `ReportController::exportFinancialCsv()` accesses `$inv->cgst_amount`, `$inv->sgst_amount`, `$inv->due_amount`, and `$inv->payment_status`, whereas the `invoices` table stores `tax_amount`, `balance_amount`, and `status` (so those CSV columns will export blank unless accessors are added).
   - `resources/views/students/portal.blade.php` references `$student->progress->practical_hours_completed`, `practical_hours_required`, `theory_classes_attended`, `theory_classes_required`, `dl_test_ready`, `$upcoming->instructor->full_name`, `$upcoming->vehicle->make_model`, `$lesson->attendance->km_covered`, and `$inv->payment_status` / `$inv->due_amount`, whereas the underlying model attributes are `completed_practical_hours`, `required_practical_hours`, `completed_theory_hours`, `required_theory_hours`, `eligible_for_dl_test`, `name`, `make`/`model`, `kilometers_driven`, `status`, and `balance_amount`.
5. **Unwired `PracticalAssessment` Model & `PublicPortalController` Tenancy:** `practical_assessments` migration and `PracticalAssessment` model exist, but no controller/routes/views expose detailed 8-parameter practical assessment forms (lesson completion currently collects a 1–5 star rating and instructor notes). `PublicPortalController` queries `Tenant::first()`, serving the primary tenant on `/portal`.
6. **Super-Admin Subscription Status Enum Mismatch:** `tenants.subscription_status` migration defines `['trial', 'active', 'past_due', 'cancelled']`, while `SuperAdminController` validates `active,trial,expired,suspended` (works in SQLite, would need migration alignment on strict MySQL).
7. **Practice Quiz Question Count:** `TheoryCurriculumService::getPracticeQuiz()` docblock mentions 10 questions, while the array implements 5 interactive questions (`1`–`5`).
8. **Branch Scoping Note:** `LeadController` (line 53 `total_call_logs`), `TrainingController::progress()`, `TrainingController::mocktests()`, and `NotificationController` query by `tenant_id` without filtering by `session('active_branch_id')`.
