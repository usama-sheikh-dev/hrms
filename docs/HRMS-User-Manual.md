# NAVTTC HRMS — Complete User Manual  
## (Screenshot Handoff Edition)

| Field | Value |
|--------|--------|
| **Product** | NAVTTC Online Human Resource Management System (HRMS) |
| **Audience** | End users, trainers, and document editors who will paste screenshots |
| **Roles covered** | Admin · Director · AD-I · AD-II · Employee (ESS) |
| **Document version** | 1.0 |
| **Date** | August 2026 |
| **Screenshot folder** | `docs/screenshots/` (place image files here using the IDs below) |

---

# PART A — Instructions for the person adding screenshots

Read this part **before** pasting any images. Follow it so every screenshot lands in the correct place.

## A1. How to capture screenshots

1. Use **Admin** login for most screens (unless the ID says ESS / AD-I / AD-II).  
2. Use a **demo employee** with fake/safe data (no real CNIC, phone, or personal email in the final doc if possible).  
3. Capture the **full browser content area** (sidebar + main page) unless the note says “email only” or “modal only”.  
4. Prefer **PNG** or **JPG**. Recommended width: **1280–1920 px**.  
5. Do **not** crop away the page title or primary buttons (Save, Export, Apply, Reset).  
6. Hide browser bookmarks bar if possible; keep the address bar optional.  
7. For emails: open the message in the mail client or HTML preview and capture the **full email card**.  
8. Blur or mask: real CNIC, mobile, home address, real passwords. Leave demo data visible.

## A2. File naming (mandatory)

Save each image as:

```text
docs/screenshots/SS-XXX-short-name.png
```

Examples:

- `SS-001-login-page.png`  
- `SS-014-employee-list.png`  
- `SS-028-transfer-email.png`  

Use the **exact SS-XXX ID** from the tables and placeholders in this document.

## A3. How to paste into Word / Google Docs / PDF

1. Open this manual in Word (or copy sections into your template).  
2. Find the box that starts with **`>>> SCREENSHOT SS-XXX`**.  
3. Delete the gray instruction text inside the box.  
4. Insert the image file named `SS-XXX-….png`.  
5. Set image width to about **15–16 cm** (full page width with margins).  
6. Keep the **caption** line under the image (already written for you).  
7. Tick the row in **Appendix C — Screenshot checklist** when done.

## A4. Placeholder box format (what you will see)

Every screenshot slot looks like this:

```text
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-XXX                                       │
│ File name : SS-XXX-suggested-name.png                       │
│ Where     : Menu path / URL                                 │
│ Capture   : What must be visible in the image               │
│ Tips      : Optional guidance                               │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure X.X — …                                   │
└─────────────────────────────────────────────────────────────┘
```

## A5. Suggested roles for capture sessions

| Session | Login as | Capture IDs |
|---------|----------|-------------|
| Auth & profile | Any | SS-001 → SS-006 |
| Admin main modules | Admin | SS-007 → SS-070 |
| ESS | Employee | SS-071 → SS-075 |
| Emails | After performing each action | SS-076 → SS-086 |
| Role menus (optional) | AD-I / AD-II / ESS | SS-087 → SS-089 |

---

# PART B — User Manual (content + screenshot slots)

## Table of contents

1. [Introduction](#1-introduction)  
2. [Getting started](#2-getting-started)  
3. [Roles and menus](#3-roles-and-menus)  
4. [Dashboard](#4-dashboard)  
5. [Organization](#5-organization)  
6. [Employees](#6-employees)  
7. [Employee More actions](#7-employee-more-actions)  
8. [Attendance](#8-attendance)  
9. [Leave Management](#9-leave-management)  
10. [Job postings](#10-job-postings)  
11. [Knowledge Hub](#11-knowledge-hub)  
12. [Sanctioned Strength](#12-sanctioned-strength)  
13. [Reports](#13-reports)  
14. [Settings](#14-settings)  
15. [Employee Self-Service (ESS)](#15-employee-self-service-ess)  
16. [Email notifications](#16-email-notifications)  
17. [Profile and logout](#17-profile-and-logout)  
18. [Troubleshooting](#18-troubleshooting)  

**Appendices**  
- [Appendix A — URL list](#appendix-a--url-list)  
- [Appendix B — Master screenshot index](#appendix-b--master-screenshot-index)  
- [Appendix C — Screenshot checklist](#appendix-c--screenshot-checklist)  

---

## 1. Introduction

HRMS (Human Resources Management System) is used by NAVTTC to manage:

- Employee records and organogram placement  
- Posting, transfer, deputation, extension, and service history  
- Attendance and leave  
- House requisition and medical reimbursement  
- Reports and sanctioned strength  
- Knowledge articles and job postings  

**Login URL (example):** `http://127.0.0.1:8000/admin/login`  
**Brand:** HRMS — National TVET Integrated Database Management System  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-000                                       │
│ File name : SS-000-hrms-welcome-or-dashboard-overview.png   │
│ Where     : After login → Dashboard                         │
│ Capture   : Full dashboard first view (sidebar + KPIs)      │
│ Tips      : Use as cover / intro figure for the document    │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 1.1 — HRMS Dashboard overview             │
└─────────────────────────────────────────────────────────────┘
```

---

## 2. Getting started

### 2.1 Login

1. Open the HRMS login page.  
2. Enter **username** and **password**.  
3. Click **Login**.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-001                                       │
│ File name : SS-001-login-page.png                           │
│ Where     : /admin/login                                    │
│ Capture   : Full login page (logo, fields, Login button)    │
│ Tips      : Do not show a real password; leave field empty  │
│             or use dots only                                │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 2.1 — HRMS login page                     │
└─────────────────────────────────────────────────────────────┘
```

### 2.2 Forgot password

1. On login, click **Forgot password**.  
2. Enter registered email and submit.  
3. Open the reset email and click the link.  
4. Set a new password.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-002                                       │
│ File name : SS-002-forgot-password-page.png                 │
│ Where     : Forgot password screen                          │
│ Capture   : Email field + submit button                     │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 2.2 — Forgot password request             │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-003                                       │
│ File name : SS-003-password-reset-email.png                 │
│ Where     : Inbox / email HTML preview                      │
│ Capture   : Full branded password-reset email               │
│ Tips      : Mask real email address if needed               │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 2.3 — Password reset email                │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-004                                       │
│ File name : SS-004-reset-password-form.png                  │
│ Where     : Link from reset email                           │
│ Capture   : New password + confirm password form            │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 2.4 — Set new password form               │
└─────────────────────────────────────────────────────────────┘
```

### 2.3 Change password (logged in)

1. Open profile menu (sidebar footer).  
2. Choose **Change Password**.  
3. Enter current and new password → Save.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-005                                       │
│ File name : SS-005-change-password-page.png                 │
│ Where     : Profile menu → Change Password                  │
│ Capture   : Full Change Password page                       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 2.5 — Change Password                     │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-006                                       │
│ File name : SS-006-profile-menu.png                         │
│ Where     : Sidebar footer profile dropdown                 │
│ Capture   : Menu showing Profile, Change Password, Logout   │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 2.6 — Profile account menu                │
└─────────────────────────────────────────────────────────────┘
```

---

## 3. Roles and menus

Access depends on role. Menus change automatically after login.

| Role | What you typically see |
|------|-------------------------|
| **Admin** | Full system: Employees, Attendance, Leave, Org, Reports, Settings, Jobs, Knowledge Hub |
| **Director** | Ops view; reports/export; Settings; limited file download |
| **AD-I** | Limited employees by employment type; **no** Attendance/Leave in sidebar; Hospital form OK |
| **AD-II** | Short Term / Contract PSDP staff; Attendance & Leave (no approve); House & Medical |
| **Employee (ESS)** | Dashboard, My Leave, My Attendance, Knowledge Hub only |

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-007                                       │
│ File name : SS-007-admin-sidebar-menu.png                   │
│ Where     : Admin login → any page                          │
│ Capture   : Full left sidebar expanded (all groups visible) │
│ Tips      : Expand Organization and Settings if collapsed   │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 3.1 — Admin sidebar navigation            │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-087                                       │
│ File name : SS-087-ad-i-sidebar.png                         │
│ Where     : Login as AD-I                                   │
│ Capture   : Sidebar showing AD-I limited menus              │
│ Tips      : Confirm Attendance/Leave are NOT listed         │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 3.2 — AD-I sidebar (limited menus)        │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-088                                       │
│ File name : SS-088-ad-ii-sidebar.png                        │
│ Where     : Login as AD-II                                  │
│ Capture   : Sidebar with Attendance/Leave if available      │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 3.3 — AD-II sidebar                       │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-089                                       │
│ File name : SS-089-ess-sidebar.png                          │
│ Where     : Login as Employee (ESS)                         │
│ Capture   : Self-service sidebar only                       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 3.4 — ESS employee sidebar                │
└─────────────────────────────────────────────────────────────┘
```

---

## 4. Dashboard

**Path:** Overview → **Dashboard**

Use filters to refresh KPIs and charts.

### Steps

1. Open Dashboard.  
2. Open the filter panel.  
3. Set date range (calendar and/or quick preset).  
4. Set other filters (they should not clear each other).  
5. Click **Apply**. Use **Reset** to clear.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-008                                       │
│ File name : SS-008-dashboard-main.png                       │
│ Where     : /admin/dashboard                                │
│ Capture   : Full dashboard with KPI cards and charts        │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 4.1 — Main Dashboard                      │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-009                                       │
│ File name : SS-009-dashboard-filter-panel.png               │
│ Where     : Dashboard → open filters                        │
│ Capture   : Filter panel open (dates + dropdowns visible)   │
│ Tips      : Show both calendar and a preset if possible     │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 4.2 — Dashboard filters                   │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-010                                       │
│ File name : SS-010-dashboard-filters-applied.png            │
│ Where     : Dashboard after Apply                           │
│ Capture   : Updated KPIs after filters applied              │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 4.3 — Dashboard after applying filters   │
└─────────────────────────────────────────────────────────────┘
```

---

## 5. Organization

**Path:** Overview → **Organization** (Admin)

Hierarchy levels in the menu:

- Head  
- Wings  
- Directors  
- Deputy Directors  
- Assistant Directors  

### Common tasks

1. Open a level (example: Wings).  
2. Click Create → enter name, code, parent, capacity.  
3. Save → View or Edit the unit.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-011                                       │
│ File name : SS-011-org-wings-list.png                       │
│ Where     : Organization → Wings                            │
│ Capture   : Wings list table + Create button                │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 5.1 — Wings list                          │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-012                                       │
│ File name : SS-012-org-unit-create-or-edit.png              │
│ Where     : Wings → Create or Edit                          │
│ Capture   : Org unit form (name, code, parent, capacity)    │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 5.2 — Create / Edit organization unit     │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-013                                       │
│ File name : SS-013-org-unit-view.png                        │
│ Where     : Org unit → View                                 │
│ Capture   : View page (breadcrumb shows “View”)             │
│ Tips      : Current UI may not show Staff/Stats cards       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 5.3 — View organization unit              │
└─────────────────────────────────────────────────────────────┘
```

---

## 6. Employees

**Path:** Workforce → **Employee**

### 6.1 Employee list

Search and filter employees; open View or Edit.

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-014                                       │
│ File name : SS-014-employee-list.png                        │
│ Where     : /admin/employee                                 │
│ Capture   : List + filters + Create button                  │
│ Tips      : Include employment type filter if visible       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.1 — Employee list                       │
└─────────────────────────────────────────────────────────────┘
```

### 6.2 Create employee

1. Click Create / New Employee.  
2. Fill Personal Information.  
3. Fill Family Tree section (if required).  
4. Set employment type, designation, organogram placement.  
5. Save (seat capacity is checked).  
6. Employee receives **Employee Created** email.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-015                                       │
│ File name : SS-015-employee-create-personal.png             │
│ Where     : Employee → Create                               │
│ Capture   : Personal Information section filled with demo   │
│ Tips      : Mask CNIC / phone if using real data            │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.2 — Create employee (Personal Info)    │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-016                                       │
│ File name : SS-016-employee-create-family-tree.png          │
│ Where     : Create/Edit → Family Tree section               │
│ Capture   : Family members rows/fields                      │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.3 — Family Tree on employee form       │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-017                                       │
│ File name : SS-017-employee-create-placement.png            │
│ Where     : Create employee → placement / hierarchy         │
│ Capture   : Office type, Wing, Director, DD, AD, designation│
│ Tips      : Show cascade dropdowns with selected values     │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.4 — Employee organogram placement      │
└─────────────────────────────────────────────────────────────┘
```

### 6.3 View and Edit

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-018                                       │
│ File name : SS-018-employee-view.png                        │
│ Where     : Employee → View                                 │
│ Capture   : Profile summary / detail sections               │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.5 — Employee view profile              │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-019                                       │
│ File name : SS-019-employee-edit.png                        │
│ Where     : Employee → Edit                                 │
│ Capture   : Edit form with module sections visible          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.6 — Employee edit                       │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-020                                       │
│ File name : SS-020-employee-more-menu.png                   │
│ Where     : Employee list/view → More                       │
│ Capture   : Full More actions menu / cards                  │
│ Tips      : All action cards should be readable             │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.7 — Employee More actions              │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-021                                       │
│ File name : SS-021-employee-disable-or-reactivate.png       │
│ Where     : Employee list/edit status action                │
│ Capture   : Disable or Reactivate confirmation / result     │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 6.8 — Disable / Reactivate employee      │
└─────────────────────────────────────────────────────────────┘
```

---

## 7. Employee More actions

Open **More** from the employee record. Save each action to trigger the related email (see §16).

### 7.1 Posting Details

**Path:** More → Posting Details  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-022                                       │
│ File name : SS-022-posting-form.png                         │
│ Where     : More → Posting                                  │
│ Capture   : Full posting form with office/designation/dates │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.1 — Posting Details form               │
└─────────────────────────────────────────────────────────────┘
```

### 7.2 Service Records

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-023                                       │
│ File name : SS-023-service-records-form.png                 │
│ Where     : More → Service Records                          │
│ Capture   : Service records form / history                  │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.2 — Service Records                    │
└─────────────────────────────────────────────────────────────┘
```

### 7.3 Extension

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-024                                       │
│ File name : SS-024-extension-form.png                       │
│ Where     : More → Extension                                │
│ Capture   : Extension type + period fields                  │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.3 — Extension form                     │
└─────────────────────────────────────────────────────────────┘
```

### 7.4 Transfer

1. More → Transfer.  
2. Fill **From** placement and **To** placement (must differ).  
3. Enter order details, effective date, status, reason, remarks.  
4. Save.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-025                                       │
│ File name : SS-025-transfer-form.png                        │
│ Where     : More → Transfer                                 │
│ Capture   : From + To placement panels in one shot if       │
│             possible (scroll-stitch OK)                     │
│ Tips      : Show Wing/Director/DD/AD and designations       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.4 — Transfer form (From / To)          │
└─────────────────────────────────────────────────────────────┘
```

### 7.5 Deputation

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-026                                       │
│ File name : SS-026-deputation-form.png                      │
│ Where     : More → Deputation                               │
│ Capture   : Parent office, dates, pay scale fields          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.5 — Deputation form                    │
└─────────────────────────────────────────────────────────────┘
```

### 7.6 Disciplinary Proceedings

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-027                                       │
│ File name : SS-027-disciplinary-form.png                    │
│ Where     : More → Disciplinary Proceedings                 │
│ Capture   : Penalty type, penalty, date, authority          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.6 — Disciplinary Proceedings form      │
└─────────────────────────────────────────────────────────────┘
```

### 7.7 Education

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-028                                       │
│ File name : SS-028-education-form.png                       │
│ Where     : More → Education                                │
│ Capture   : Education / qualification entries               │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.7 — Education records                  │
└─────────────────────────────────────────────────────────────┘
```

### 7.8 Training

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-029                                       │
│ File name : SS-029-training-form.png                        │
│ Where     : More → Training                                 │
│ Capture   : Training form (local/foreign)                   │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.8 — Training records                   │
└─────────────────────────────────────────────────────────────┘
```

### 7.9 Documents

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-030                                       │
│ File name : SS-030-documents-form.png                       │
│ Where     : More → Documents                                │
│ Capture   : Document upload / list                          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.9 — Employee documents                 │
└─────────────────────────────────────────────────────────────┘
```

### 7.10 House Requisition

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-031                                       │
│ File name : SS-031-house-requisition-form.png               │
│ Where     : More → House Requisition                        │
│ Capture   : Accommodation type and related fields           │
│ Tips      : Use Admin or AD-II login                        │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.10 — House Requisition form            │
└─────────────────────────────────────────────────────────────┘
```

### 7.11 Medical Reimbursement

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-032                                       │
│ File name : SS-032-medical-reimbursement-form.png           │
│ Where     : More → Medical Reimbursement                    │
│ Capture   : Amount, nature of treatment, sanction date      │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.11 — Medical Reimbursement form        │
└─────────────────────────────────────────────────────────────┘
```

### 7.12 Hospital Registration Form

1. More → Hospital Registration Form.  
2. Generate — form auto-fills from employee + family + file number.  
3. Print or Download PDF.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-033                                       │
│ File name : SS-033-hospital-registration-preview.png        │
│ Where     : More → Hospital Registration Form               │
│ Capture   : Generated form preview with Print/Download      │
│ Tips      : Admin / AD-I / AD-II only                       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.12 — Hospital Registration Form        │
└─────────────────────────────────────────────────────────────┘
```

### 7.13 Death Case

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-034                                       │
│ File name : SS-034-death-case-form.png                      │
│ Where     : More → Death Case                               │
│ Capture   : Death case form fields                          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 7.13 — Death Case form                   │
└─────────────────────────────────────────────────────────────┘
```

---

## 8. Attendance

**Path:** Workforce → **Attendance** (not for AD-I)

### 8.1 Daily and Monthly

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-035                                       │
│ File name : SS-035-attendance-daily.png                     │
│ Where     : Attendance → Daily tab                          │
│ Capture   : Date/status filters, Search, Reset, table       │
│ Tips      : Show Search + Reset on same row (desktop)       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 8.1 — Daily Attendance                   │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-036                                       │
│ File name : SS-036-attendance-monthly.png                   │
│ Where     : Attendance → Monthly tab                        │
│ Capture   : Monthly filters + grid/table                    │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 8.2 — Monthly Attendance                 │
└─────────────────────────────────────────────────────────────┘
```

### 8.2 Create / Edit attendance

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-037                                       │
│ File name : SS-037-attendance-create-edit.png               │
│ Where     : Attendance → Create or Edit                     │
│ Capture   : Employee, date, In/Out, status fields           │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 8.3 — Create / Edit attendance           │
└─────────────────────────────────────────────────────────────┘
```

### 8.3 Import attendance

1. Download template (if available).  
2. Fill Name, Title, Wing, Date, In, Out, Status.  
3. Upload — import runs in **background**.  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-038                                       │
│ File name : SS-038-attendance-import.png                    │
│ Where     : Attendance → Import                             │
│ Capture   : Import dialog / instructions + upload control   │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 8.4 — Attendance import                  │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-039                                       │
│ File name : SS-039-attendance-import-status.png             │
│ Where     : After starting import                           │
│ Capture   : Status / success notification if shown          │
│ Tips      : Optional if no status UI — note “queued”        │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 8.5 — Attendance import status           │
└─────────────────────────────────────────────────────────────┘
```

### 8.4 Export attendance

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-040                                       │
│ File name : SS-040-attendance-export.png                    │
│ Where     : Attendance list → Export Excel                  │
│ Capture   : Export button + filters used                    │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 8.6 — Attendance export                   │
└─────────────────────────────────────────────────────────────┘
```

---

## 9. Leave Management

**Path:** Workforce → **Leave Management**

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-041                                       │
│ File name : SS-041-leave-list.png                           │
│ Where     : /admin/leave-management                         │
│ Capture   : Leave list with filters                         │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 9.1 — Leave Management list              │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-042                                       │
│ File name : SS-042-leave-create.png                         │
│ Where     : Leave → Create                                  │
│ Capture   : Employee, leave nature, dates, remarks          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 9.2 — Create leave request               │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-043                                       │
│ File name : SS-043-leave-approve-reject.png                 │
│ Where     : Open pending leave                              │
│ Capture   : Approve / Reject actions visible                │
│ Tips      : Admin/approver role                             │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 9.3 — Approve or Reject leave            │
└─────────────────────────────────────────────────────────────┘
```

**Leave natures (examples):** Casual, Sick, Annual, Emergency, LFP, LHP, EOL, Maternity, Paternity, Ex-Pakistan, Disability, and related subtypes.

---

## 10. Job postings

**Path:** Talent & Learning → **Job postings**

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-044                                       │
│ File name : SS-044-jobs-list.png                            │
│ Where     : /admin/jobs                                     │
│ Capture   : Job postings list                               │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 10.1 — Job postings list                 │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-045                                       │
│ File name : SS-045-job-create-edit.png                      │
│ Where     : Jobs → Create or Edit                           │
│ Capture   : Job form (title, description, dates)            │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 10.2 — Create / Edit job posting         │
└─────────────────────────────────────────────────────────────┘
```

---

## 11. Knowledge Hub

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-046                                       │
│ File name : SS-046-knowledge-hub-admin-list.png             │
│ Where     : Knowledge Hub (admin CRUD)                      │
│ Capture   : Articles list + Create                          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 11.1 — Knowledge Hub (admin)             │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-047                                       │
│ File name : SS-047-knowledge-article-view.png               │
│ Where     : Open an article                                 │
│ Capture   : Article title and body                          │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 11.2 — Knowledge article                 │
└─────────────────────────────────────────────────────────────┘
```

---

## 12. Sanctioned Strength

**Path:** Insights & Tools → **Sanctioned Strength**

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-048                                       │
│ File name : SS-048-sanctioned-strength.png                  │
│ Where     : /admin/sanctioned-strength                      │
│ Capture   : Filters + sanctioned vs filled view             │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 12.1 — Sanctioned Strength               │
└─────────────────────────────────────────────────────────────┘
```

---

## 13. Reports

**Path:** Insights & Tools → **Reports**

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-049                                       │
│ File name : SS-049-reports-hub.png                          │
│ Where     : /admin/reports                                  │
│ Capture   : Hub cards (Employee / Attendance / Leave)       │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 13.1 — Reports hub                       │
└─────────────────────────────────────────────────────────────┘
```

### 13.1 Employee Reports

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-050                                       │
│ File name : SS-050-employee-reports-filters.png             │
│ Where     : Reports → Employee Reports                      │
│ Capture   : Filters + results table                         │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 13.2 — Employee Reports                  │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-051                                       │
│ File name : SS-051-employee-reports-export.png              │
│ Where     : Employee Reports → Export                       │
│ Capture   : Export Excel button / download prompt           │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 13.3 — Employee Reports export           │
└─────────────────────────────────────────────────────────────┘
```

### 13.2 Attendance Reports

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-052                                       │
│ File name : SS-052-attendance-reports.png                   │
│ Where     : Reports → Attendance Reports                    │
│ Capture   : Daily/Monthly filters + results                 │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 13.4 — Attendance Reports                │
└─────────────────────────────────────────────────────────────┘
```

### 13.3 Leave Reports

**Note:** Date From / Date To start **blank** by default.

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-053                                       │
│ File name : SS-053-leave-reports.png                        │
│ Where     : Reports → Leave Reports                         │
│ Capture   : Blank dates + type/status filters + table       │
│ Tips      : Also capture after Reset if useful              │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 13.5 — Leave Reports                     │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-054                                       │
│ File name : SS-054-leave-reports-export.png                 │
│ Where     : Leave Reports → Export Excel                    │
│ Capture   : Export control                                  │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 13.6 — Leave Reports export              │
└─────────────────────────────────────────────────────────────┘
```

---

## 14. Settings

**Path:** Insights & Tools → **Settings** (Admin / Director)

Includes: PSDP Project List · Short Term Project List · Designations · Accommodation Types · Quotas · Budget Settings  

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-055                                       │
│ File name : SS-055-settings-submenu.png                     │
│ Where     : Sidebar → Settings expanded                     │
│ Capture   : All settings submenu items                      │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 14.1 — Settings menu                     │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-056                                       │
│ File name : SS-056-designations-list.png                    │
│ Where     : Settings → Designations                         │
│ Capture   : Designations list                               │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 14.2 — Designations                      │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-057                                       │
│ File name : SS-057-psdp-projects.png                        │
│ Where     : Settings → PSDP Project List                    │
│ Capture   : PSDP projects list                              │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 14.3 — PSDP Project List                 │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-058                                       │
│ File name : SS-058-short-term-projects.png                  │
│ Where     : Settings → Short Term Project List              │
│ Capture   : Short term projects list                        │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 14.4 — Short Term Project List           │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-059                                       │
│ File name : SS-059-accommodation-types.png                  │
│ Where     : Settings → Accommodation Types                  │
│ Capture   : Accommodation types list                        │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 14.5 — Accommodation Types               │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-060                                       │
│ File name : SS-060-quotas.png                               │
│ Where     : Settings → Quotas                               │
│ Capture   : Quotas list                                     │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 14.6 — Quotas                            │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-061                                       │
│ File name : SS-061-budget-settings.png                      │
│ Where     : Settings → Budget Settings                      │
│ Capture   : Budget settings page                            │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 14.7 — Budget Settings                   │
└─────────────────────────────────────────────────────────────┘
```

---

## 15. Employee Self-Service (ESS)

Login as an employee linked to an HRMS employee record.

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-071                                       │
│ File name : SS-071-ess-dashboard.png                        │
│ Where     : ESS → Dashboard                                 │
│ Capture   : ESS dashboard                                   │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 15.1 — ESS Dashboard                     │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-072                                       │
│ File name : SS-072-ess-my-leave.png                         │
│ Where     : ESS → Leave                                     │
│ Capture   : My leave list / apply form                      │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 15.2 — ESS My Leave                      │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-073                                       │
│ File name : SS-073-ess-my-attendance.png                    │
│ Where     : ESS → Attendance                                │
│ Capture   : Daily/Monthly own attendance                    │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 15.3 — ESS My Attendance                 │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-074                                       │
│ File name : SS-074-ess-knowledge-hub.png                    │
│ Where     : ESS → Knowledge Hub                             │
│ Capture   : Read-only articles list                         │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 15.4 — ESS Knowledge Hub                 │
└─────────────────────────────────────────────────────────────┘
```

---

## 16. Email notifications

Emails are sent when these actions are saved (queue worker must be running: `php artisan queue:work`).

| # | Action | When sent |
|---|--------|-----------|
| 1 | Employee Created | New employee saved |
| 2 | Posting | Posting saved |
| 3 | Deputation | Deputation saved |
| 4 | Transfer | Transfer saved |
| 5 | Extension | Extension saved |
| 6 | Disciplinary Action | Disciplinary saved |
| 7 | Service Records | Service records updated |
| 8 | House Requisition | House requisition saved |
| 9 | Medical Reimbursement | Medical claim saved |
| 10 | Disabled / Reactivated | Status changed |
| 11 | Password Reset | Forgot password requested |

**Off (no email today):** Employment type change, Documents, Education, Training, Profile updated, Death case.

### Email screenshot slots

Capture each email **after** performing the matching action. Prefer the branded HTML email body.

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-076                                       │
│ File name : SS-076-email-employee-created.png               │
│ Where     : Inbox after Create Employee                     │
│ Capture   : Full email (file no, email, username/password)  │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.1 — Email: Employee Created           │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-077                                       │
│ File name : SS-077-email-posting.png                        │
│ Where     : Inbox after Posting save                        │
│ Capture   : Posting notification email                      │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.2 — Email: Posting                    │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-078                                       │
│ File name : SS-078-email-deputation.png                     │
│ Where     : Inbox after Deputation save                     │
│ Capture   : Deputation email                                │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.3 — Email: Deputation                 │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-079                                       │
│ File name : SS-079-email-transfer.png                       │
│ Where     : Inbox after Transfer save                       │
│ Capture   : Transfer email with From/To labeled fields      │
│ Tips      : Must show Wing, Director, AD, etc. (not /)      │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.4 — Email: Transfer                   │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-080                                       │
│ File name : SS-080-email-extension.png                      │
│ Where     : Inbox after Extension save                      │
│ Capture   : Extension email                                 │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.5 — Email: Extension                  │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-081                                       │
│ File name : SS-081-email-disciplinary.png                   │
│ Where     : Inbox after Disciplinary save                   │
│ Capture   : Disciplinary email                              │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.6 — Email: Disciplinary Action        │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-082                                       │
│ File name : SS-082-email-service-records.png                │
│ Where     : Inbox after Service Records save                │
│ Capture   : Service records email                           │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.7 — Email: Service Records            │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-083                                       │
│ File name : SS-083-email-house-requisition.png              │
│ Where     : Inbox after House Requisition save              │
│ Capture   : House requisition email                         │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.8 — Email: House Requisition          │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-084                                       │
│ File name : SS-084-email-medical-reimbursement.png          │
│ Where     : Inbox after Medical Reimbursement save          │
│ Capture   : Medical reimbursement email                     │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.9 — Email: Medical Reimbursement      │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-085                                       │
│ File name : SS-085-email-status-changed.png                 │
│ Where     : Inbox after Disable / Reactivate                │
│ Capture   : Status changed email                            │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.10 — Email: Disabled / Reactivated    │
└─────────────────────────────────────────────────────────────┘
```

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-086                                       │
│ File name : SS-086-email-password-reset.png                 │
│ Where     : Inbox after Forgot Password                     │
│ Capture   : Password reset email (same as SS-003 OK to      │
│             reuse if identical)                             │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 16.11 — Email: Password Reset            │
└─────────────────────────────────────────────────────────────┘
```

---

## 17. Profile and logout

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-062                                       │
│ File name : SS-062-profile-page.png                         │
│ Where     : Profile menu → Profile                          │
│ Capture   : Profile page                                    │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 17.1 — User Profile                      │
└─────────────────────────────────────────────────────────────┘
```

Use **Logout** from the profile menu to end the session.

---

## 18. Troubleshooting

| Problem | What to check |
|---------|----------------|
| Menu missing | Role permissions (AD-I has no Attendance/Leave) |
| Export/import stuck | Queue worker running (`php artisan queue:work`) |
| Large export fails | Narrow date/status filters (128M web limit) |
| Dropdown empty | Re-select parent field; wait for loading to finish |
| Seat capacity error | Free a seat or choose another unit |
| Email not received | Spam folder; employee email; notifications + queue |
| Leave report dates empty | By design — set From/To only when needed |

```
┌─────────────────────────────────────────────────────────────┐
│ >>> SCREENSHOT SS-063                                       │
│ File name : SS-063-seat-capacity-validation.png             │
│ Where     : Create/Edit employee when unit is full          │
│ Capture   : Validation / error message about capacity       │
│ Tips      : Optional but useful for trainers                │
│                                                             │
│        [ PASTE IMAGE HERE ]                                 │
│                                                             │
│ Caption   : Figure 18.1 — Seat capacity validation message  │
└─────────────────────────────────────────────────────────────┘
```

---

# Appendix A — URL list

| Area | Path |
|------|------|
| Login | `/admin/login` |
| Dashboard | `/admin/dashboard` |
| Employees | `/admin/employee` |
| Attendance | `/admin/attendances` |
| Leave Management | `/admin/leave-management` |
| Reports hub | `/admin/reports` |
| Employee Reports | `/admin/reports/employee-analytics` |
| Attendance Reports | `/admin/reports/attendance` |
| Leave Reports | `/admin/reports/leave` |
| Sanctioned Strength | `/admin/sanctioned-strength` |
| My Leave (ESS) | `/admin/leave-requests` |
| My Attendance (ESS) | `/admin/attendance` |
| Knowledge Hub (read) | `/admin/knowledge` |
| Change Password | `/admin/change-password` |

---

# Appendix B — Master screenshot index

| ID | Suggested file name | Section | Required? |
|----|---------------------|---------|-----------|
| SS-000 | SS-000-hrms-welcome-or-dashboard-overview.png | Intro / cover | Recommended |
| SS-001 | SS-001-login-page.png | Login | **Yes** |
| SS-002 | SS-002-forgot-password-page.png | Forgot password | **Yes** |
| SS-003 | SS-003-password-reset-email.png | Reset email | **Yes** |
| SS-004 | SS-004-reset-password-form.png | Reset form | **Yes** |
| SS-005 | SS-005-change-password-page.png | Change password | **Yes** |
| SS-006 | SS-006-profile-menu.png | Profile menu | **Yes** |
| SS-007 | SS-007-admin-sidebar-menu.png | Admin menu | **Yes** |
| SS-008 | SS-008-dashboard-main.png | Dashboard | **Yes** |
| SS-009 | SS-009-dashboard-filter-panel.png | Dashboard filters | **Yes** |
| SS-010 | SS-010-dashboard-filters-applied.png | Dashboard applied | Recommended |
| SS-011 | SS-011-org-wings-list.png | Org list | **Yes** |
| SS-012 | SS-012-org-unit-create-or-edit.png | Org form | **Yes** |
| SS-013 | SS-013-org-unit-view.png | Org view | **Yes** |
| SS-014 | SS-014-employee-list.png | Employees | **Yes** |
| SS-015 | SS-015-employee-create-personal.png | Create personal | **Yes** |
| SS-016 | SS-016-employee-create-family-tree.png | Family tree | **Yes** |
| SS-017 | SS-017-employee-create-placement.png | Placement | **Yes** |
| SS-018 | SS-018-employee-view.png | View | **Yes** |
| SS-019 | SS-019-employee-edit.png | Edit | **Yes** |
| SS-020 | SS-020-employee-more-menu.png | More menu | **Yes** |
| SS-021 | SS-021-employee-disable-or-reactivate.png | Status | Recommended |
| SS-022 | SS-022-posting-form.png | Posting | **Yes** |
| SS-023 | SS-023-service-records-form.png | Service records | **Yes** |
| SS-024 | SS-024-extension-form.png | Extension | **Yes** |
| SS-025 | SS-025-transfer-form.png | Transfer | **Yes** |
| SS-026 | SS-026-deputation-form.png | Deputation | **Yes** |
| SS-027 | SS-027-disciplinary-form.png | Disciplinary | **Yes** |
| SS-028 | SS-028-education-form.png | Education | Recommended |
| SS-029 | SS-029-training-form.png | Training | Recommended |
| SS-030 | SS-030-documents-form.png | Documents | Recommended |
| SS-031 | SS-031-house-requisition-form.png | House | **Yes** |
| SS-032 | SS-032-medical-reimbursement-form.png | Medical | **Yes** |
| SS-033 | SS-033-hospital-registration-preview.png | Hospital form | **Yes** |
| SS-034 | SS-034-death-case-form.png | Death case | Recommended |
| SS-035 | SS-035-attendance-daily.png | Attendance daily | **Yes** |
| SS-036 | SS-036-attendance-monthly.png | Attendance monthly | **Yes** |
| SS-037 | SS-037-attendance-create-edit.png | Attendance form | **Yes** |
| SS-038 | SS-038-attendance-import.png | Import | **Yes** |
| SS-039 | SS-039-attendance-import-status.png | Import status | Optional |
| SS-040 | SS-040-attendance-export.png | Export | **Yes** |
| SS-041 | SS-041-leave-list.png | Leave list | **Yes** |
| SS-042 | SS-042-leave-create.png | Leave create | **Yes** |
| SS-043 | SS-043-leave-approve-reject.png | Leave approve | **Yes** |
| SS-044 | SS-044-jobs-list.png | Jobs | Recommended |
| SS-045 | SS-045-job-create-edit.png | Job form | Recommended |
| SS-046 | SS-046-knowledge-hub-admin-list.png | Knowledge admin | Recommended |
| SS-047 | SS-047-knowledge-article-view.png | Article | Recommended |
| SS-048 | SS-048-sanctioned-strength.png | Sanctioned strength | **Yes** |
| SS-049 | SS-049-reports-hub.png | Reports hub | **Yes** |
| SS-050 | SS-050-employee-reports-filters.png | Employee reports | **Yes** |
| SS-051 | SS-051-employee-reports-export.png | Employee export | **Yes** |
| SS-052 | SS-052-attendance-reports.png | Attendance reports | **Yes** |
| SS-053 | SS-053-leave-reports.png | Leave reports | **Yes** |
| SS-054 | SS-054-leave-reports-export.png | Leave export | **Yes** |
| SS-055 | SS-055-settings-submenu.png | Settings menu | **Yes** |
| SS-056 | SS-056-designations-list.png | Designations | **Yes** |
| SS-057 | SS-057-psdp-projects.png | PSDP | Recommended |
| SS-058 | SS-058-short-term-projects.png | Short term | Recommended |
| SS-059 | SS-059-accommodation-types.png | Accommodation | Recommended |
| SS-060 | SS-060-quotas.png | Quotas | Recommended |
| SS-061 | SS-061-budget-settings.png | Budget | Recommended |
| SS-062 | SS-062-profile-page.png | Profile | Recommended |
| SS-063 | SS-063-seat-capacity-validation.png | Capacity error | Optional |
| SS-071 | SS-071-ess-dashboard.png | ESS dashboard | **Yes** |
| SS-072 | SS-072-ess-my-leave.png | ESS leave | **Yes** |
| SS-073 | SS-073-ess-my-attendance.png | ESS attendance | **Yes** |
| SS-074 | SS-074-ess-knowledge-hub.png | ESS knowledge | Recommended |
| SS-076 | SS-076-email-employee-created.png | Email | **Yes** |
| SS-077 | SS-077-email-posting.png | Email | **Yes** |
| SS-078 | SS-078-email-deputation.png | Email | **Yes** |
| SS-079 | SS-079-email-transfer.png | Email | **Yes** |
| SS-080 | SS-080-email-extension.png | Email | **Yes** |
| SS-081 | SS-081-email-disciplinary.png | Email | **Yes** |
| SS-082 | SS-082-email-service-records.png | Email | **Yes** |
| SS-083 | SS-083-email-house-requisition.png | Email | **Yes** |
| SS-084 | SS-084-email-medical-reimbursement.png | Email | **Yes** |
| SS-085 | SS-085-email-status-changed.png | Email | **Yes** |
| SS-086 | SS-086-email-password-reset.png | Email | **Yes** |
| SS-087 | SS-087-ad-i-sidebar.png | AD-I menu | Recommended |
| SS-088 | SS-088-ad-ii-sidebar.png | AD-II menu | Recommended |
| SS-089 | SS-089-ess-sidebar.png | ESS menu | **Yes** |

**Total slots:** 70+ unique screenshots (core required set ≈ 55).

---

# Appendix C — Screenshot checklist

Give this page to the person pasting images. Tick when each file is inserted.

| Done | ID | File placed in `docs/screenshots/` | Pasted in Word/PDF |
|------|----|------------------------------------|--------------------|
| ☐ | SS-000 | ☐ | ☐ |
| ☐ | SS-001 | ☐ | ☐ |
| ☐ | SS-002 | ☐ | ☐ |
| ☐ | SS-003 | ☐ | ☐ |
| ☐ | SS-004 | ☐ | ☐ |
| ☐ | SS-005 | ☐ | ☐ |
| ☐ | SS-006 | ☐ | ☐ |
| ☐ | SS-007 | ☐ | ☐ |
| ☐ | SS-008 | ☐ | ☐ |
| ☐ | SS-009 | ☐ | ☐ |
| ☐ | SS-010 | ☐ | ☐ |
| ☐ | SS-011 | ☐ | ☐ |
| ☐ | SS-012 | ☐ | ☐ |
| ☐ | SS-013 | ☐ | ☐ |
| ☐ | SS-014 | ☐ | ☐ |
| ☐ | SS-015 | ☐ | ☐ |
| ☐ | SS-016 | ☐ | ☐ |
| ☐ | SS-017 | ☐ | ☐ |
| ☐ | SS-018 | ☐ | ☐ |
| ☐ | SS-019 | ☐ | ☐ |
| ☐ | SS-020 | ☐ | ☐ |
| ☐ | SS-021 | ☐ | ☐ |
| ☐ | SS-022 | ☐ | ☐ |
| ☐ | SS-023 | ☐ | ☐ |
| ☐ | SS-024 | ☐ | ☐ |
| ☐ | SS-025 | ☐ | ☐ |
| ☐ | SS-026 | ☐ | ☐ |
| ☐ | SS-027 | ☐ | ☐ |
| ☐ | SS-028 | ☐ | ☐ |
| ☐ | SS-029 | ☐ | ☐ |
| ☐ | SS-030 | ☐ | ☐ |
| ☐ | SS-031 | ☐ | ☐ |
| ☐ | SS-032 | ☐ | ☐ |
| ☐ | SS-033 | ☐ | ☐ |
| ☐ | SS-034 | ☐ | ☐ |
| ☐ | SS-035 | ☐ | ☐ |
| ☐ | SS-036 | ☐ | ☐ |
| ☐ | SS-037 | ☐ | ☐ |
| ☐ | SS-038 | ☐ | ☐ |
| ☐ | SS-039 | ☐ | ☐ |
| ☐ | SS-040 | ☐ | ☐ |
| ☐ | SS-041 | ☐ | ☐ |
| ☐ | SS-042 | ☐ | ☐ |
| ☐ | SS-043 | ☐ | ☐ |
| ☐ | SS-044 | ☐ | ☐ |
| ☐ | SS-045 | ☐ | ☐ |
| ☐ | SS-046 | ☐ | ☐ |
| ☐ | SS-047 | ☐ | ☐ |
| ☐ | SS-048 | ☐ | ☐ |
| ☐ | SS-049 | ☐ | ☐ |
| ☐ | SS-050 | ☐ | ☐ |
| ☐ | SS-051 | ☐ | ☐ |
| ☐ | SS-052 | ☐ | ☐ |
| ☐ | SS-053 | ☐ | ☐ |
| ☐ | SS-054 | ☐ | ☐ |
| ☐ | SS-055 | ☐ | ☐ |
| ☐ | SS-056 | ☐ | ☐ |
| ☐ | SS-057 | ☐ | ☐ |
| ☐ | SS-058 | ☐ | ☐ |
| ☐ | SS-059 | ☐ | ☐ |
| ☐ | SS-060 | ☐ | ☐ |
| ☐ | SS-061 | ☐ | ☐ |
| ☐ | SS-062 | ☐ | ☐ |
| ☐ | SS-063 | ☐ | ☐ |
| ☐ | SS-071 | ☐ | ☐ |
| ☐ | SS-072 | ☐ | ☐ |
| ☐ | SS-073 | ☐ | ☐ |
| ☐ | SS-074 | ☐ | ☐ |
| ☐ | SS-076 | ☐ | ☐ |
| ☐ | SS-077 | ☐ | ☐ |
| ☐ | SS-078 | ☐ | ☐ |
| ☐ | SS-079 | ☐ | ☐ |
| ☐ | SS-080 | ☐ | ☐ |
| ☐ | SS-081 | ☐ | ☐ |
| ☐ | SS-082 | ☐ | ☐ |
| ☐ | SS-083 | ☐ | ☐ |
| ☐ | SS-084 | ☐ | ☐ |
| ☐ | SS-085 | ☐ | ☐ |
| ☐ | SS-086 | ☐ | ☐ |
| ☐ | SS-087 | ☐ | ☐ |
| ☐ | SS-088 | ☐ | ☐ |
| ☐ | SS-089 | ☐ | ☐ |

**Handoff note for editor:**  
When all **Yes** rows in Appendix B are pasted, export the document to PDF and name it:

`NAVTTC-HRMS-User-Manual-v1.0.pdf`

---

*End of Complete User Manual — Screenshot Handoff Edition*
