# OD Construction — Project Scope & User Workflows

> Internal construction-operations suite. Manages the **physical execution** of
> construction projects — sites, stages, schedules, daily logs, media evidence,
> and operational approvals — while all money movement and financial accounting
> are delegated to a separate ERP system.

## Roles

| Role | Who they are | What they care about |
|---|---|---|
| **Administrator** | System admin | Users, access, project setup |
| **HOD** | Head of Department | Approving site requests & demands |
| **Project Manager** | PM / portfolio owner | Projects, budgets, overall progress |
| **Site Manager** | Runs one or more sites | Stage progress, daily ops, requests |
| **Site Supervisor** | Field supervisor | Daily logs, site media, on-ground status |
| **Site Staff** | Field crew | View-only mostly, assigned sites |

---

## The Flow — Start to Finish

### Phase 1 — Setup (Administrator / Project Manager)

1. **Admin creates user accounts** (`/users`)
   - Name, email, phone, title, department, role, avatar.
   - Assign projects & sites the user can see.
   - System auto-generates `ERP-USR-###` codes.
   - Protected accounts (e.g. HOD) can't be deleted or downgraded.

2. **PM creates a project** (`/projects/create`)
   - Fills tender details: client, city, department, start date, budget,
     deposit type, guarantees, stamp duty.
   - Adds one or more **sites** in the same form — each gets an auto
     `SITE-{CITY}-###` code.

3. **Every site automatically gets 4 stages**
   `2D Design → 3D Design → BOQ → Construction` — no manual setup needed.

### Phase 2 — Execution (Site Manager / Site Supervisor)

4. **Site Manager updates stage progress** (from `/stages`, project page, or site page)
   - Picks site + stage → sets status (`not_started` → `in_progress` →
     `under_review` → `approved` → `completed`) + progress %.
   - Every change writes an audit row to `stage_histories`.
   - When **Construction** starts, a "Construction" row is auto-created on
     `/timelines` tracking actual dates — no re-typing.
   - `sites.progress` and `projects.progress` roll up automatically.

5. **Site Manager defines phase timelines** (`/timelines`)
   - Adds phases per site (e.g. "Superstructure Frame").
   - Enters **approved** start/end (the contractual baseline) once agreed.
   - Fills **actual** dates, **forecast** end, progress %, variance reason as
     work happens.
   - System derives: variance days (+/-), status badge (on-track / delayed /
     completed), and the approved-vs-actual comparison bar.

6. **Site Supervisor submits daily progress** (`/daily-logs/create`)
   - Picks site, report date, title, supervisor name, worker count,
     work summary.
   - Attaches photos/videos/PDFs — client-side validates type & size
     (images ≤5MB, videos ≤25MB, PDFs ≤10MB), converts to base64.
   - Server compresses images (Intervention), stores payload in
     `media_attachments` linked to the log.

7. **Site Manager raises a site request** (`/requests/create`)
   - Category (Equipment / Safety / Materials…), title, priority,
     description, optional photo/video evidence.
   - Gets auto `REQ-###` code, status = `pending`, appears in HOD queue
     and the sidebar notification badge.

8. **Site Manager / PM raises a demand** (`/demands/create`)
   - Picks site (project derived automatically), demand date, amount.
   - Adds line items: head, vendor, rate, quantity — amounts computed
     server-side (`rate × qty`).
   - Gets `DEM-###` code; HOD approval stamps `approved_by`/`approved_at`.

9. **Authorized user records a utilization** (`/utilizations/create`)
   - Picks an approved/closed demand → live preview card shows requested /
     approved / already-utilized / **remaining** balance + line items.
   - Adds utilization line items; total becomes the drawdown amount.
   - Gets `UTL-###` code; status workflow (pending → approved → closed).

### Phase 3 — Review & Approval (HOD)

10. **HOD reviews the queue**
    - Dashboard "Needs Attention" strip + notification bell surface
      pending requests, delayed phases, unapproved demands.
    - `/requests` → opens request → **Approve** or **Reject** with
      mandatory remarks → status locked, audit preserved.
    - `/demands` → approves demand → `approved_amount` recorded.
    - Utilizations against approved demands complete the evidence chain.

### Phase 4 — Oversight (Project Manager / Administrator)

11. **PM monitors everything**
    - `/projects` → project → per-site progress + "Update Progress" modal.
    - `/sites/{id}` → stage stepper, phase timelines, daily logs, media.
    - `/timelines` → schedule variance report (delayed phases flagged).
    - `/media` → full gallery, preview lightbox, download, delete.
    - `/reports` → filtered operational analytics + print view.
    - `/stages` → full stage matrix + transition history audit.

---

## Out of Scope — ERP Boundary

Financial truth lives in the **Central ERP** (sidebar footer: *"Central ERP:
Deferred"*). This system produces operational records; it does not move money.

| Concern | Status |
|---|---|
| Payments, accounting, GL | Not handled — demands/utilizations are requests and evidence, not transactions |
| Budget enforcement / fund release | `approved_amount`, `wallet_amount` are reference fields only |
| Invoicing, payroll, procurement purchasing | Not handled |
| ERP user-master sync | `erp_user_id` stored as a label only; no integration |
| Central financial approval | Local approve/reject is operational sign-off only |

## Integration Seam

`demands` + `utilizations` (with `DEM-*` / `UTL-*` codes, amounts, and line
items) are the natural export surface for the financial ERP — authorized demand
records and utilization evidence. No API/export integration exists yet.

## Tech Stack

Laravel 12 · PHP 8.2 · MySQL · Bootstrap 5.3 · Blade components · vanilla JS
(`app.js`, `charts.js`, `media-uploader.js`) · Chart.js 4 · Intervention Image
(base64 media pipeline) · Pest (feature tests)
