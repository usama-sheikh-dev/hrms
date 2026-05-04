# AMS Reusable Components — Implementation Rulebook

> **Purpose:** Port the 15 reusable Blade components from `registration_sys` into the `ams` project.  
> Once all components are copied/adapted, a "Components" sidebar page must be added that renders every component so they can be verified visually before CRUD work begins.

---

## 0. Status Check Before Starting

### What AMS already has ✅ (DO NOT recreate)
| File | Status |
|---|---|
| `resources/js/components/reusableDropdown.js` | ✅ Already present |
| `resources/js/components/reusableMultiselect.js` | ✅ Already present |
| `resources/js/app.js` imports both JS files | ✅ Already correct |
| `resources/views/components/` folder | ❌ Does NOT exist — must be created |

### What AMS is missing ❌ (All 15 blade files + sidebar page)
All blade component files from `registration_sys/resources/views/components/` need to be copied into `ams/resources/views/components/`.

---

## 1. Prerequisite: Create the Components Folder

```bash
mkdir "ams/resources/views/components"
```

---

## 2. Components To Copy (File-by-File)

Copy these **15 files** verbatim from `registration_sys/resources/views/components/` → `ams/resources/views/components/`.  
No content changes needed — they are identical in both systems.

| # | File | Blade Tag | Description |
|---|---|---|---|
| 1 | `reusable-text-field.blade.php` | `<x-reusable-text-field>` | Labeled text/number/email input with Livewire binding |
| 2 | `reusable-dropdown.blade.php` | `<x-reusable-dropdown>` | Single-select searchable dropdown (Alpine + Livewire) |
| 3 | `reusable-multiselect-dropdown.blade.php` | `<x-reusable-multiselect-dropdown>` | Multi-select dropdown with chips and search |
| 4 | `reusable-date-picker.blade.php` | `<x-reusable-date-picker>` | Flatpickr date input (dd-mm-yyyy format) |
| 5 | `reusable-checkbox-field.blade.php` | `<x-reusable-checkbox-field>` | Checkbox with label + error display |
| 6 | `reusable-radio-group.blade.php` | `<x-reusable-radio-group>` | 2-column radio button group |
| 7 | `reusable-cnic-field.blade.php` | `<x-reusable-cnic-field>` | Auto-formatted CNIC input (xxxxx-xxxxxxx-x) |
| 8 | `reusable-contact-number.blade.php` | `<x-reusable-contact-number>` | Auto-formatted mobile/telephone number input |
| 9 | `reusable-file-upload.blade.php` | `<x-reusable-file-upload>` | Basic Livewire file upload with progress bar |
| 10 | `reusable-file-picker.blade.php` | `<x-reusable-file-picker>` | Advanced file picker: view/clear/replace, Alpine-safe |
| 11 | `reusable-confirmation-modal.blade.php` | `<x-reusable-confirmation-modal>` | Global confirm dialog driven by window events |
| 12 | `reusable-loading-modal.blade.php` | `<x-reusable-loading-modal>` | Full-screen loading overlay driven by window events |
| 13 | `reusable-form-alert.blade.php` | `<x-reusable-form-alert>` | Inline dismissible alert (success/error/warning/info) |
| 14 | `reusable-save-button.blade.php` | `<x-reusable-save-button>` | Alpine-controlled save button with spinner |
| 15 | `reusable-livewire-save-button.blade.php` | `<x-reusable-livewire-save-button>` | Livewire `wire:loading` submit button with spinner |
| 16 | `field-info-icon.blade.php` | `<x-field-info-icon>` | Hoverable ℹ tooltip icon (used inside other components) |
| 17 | `info-tooltip.blade.php` | `<x-info-tooltip>` | HS-tooltip data-source info icon for dashboard KPIs |
| 18 | `alert.blade.php` | `<x-alert>` | Livewire-aware alert block (success/error/warning/info) |
| 19 | `data-table.blade.php` | `<x-data-table>` | Reusable table wrapper with search bar + slots |
| 20 | `table-pagination.blade.php` | `<x-table-pagination>` | Full pagination controls (first/prev/pages/next/last + per-page) |

> **Note:** Files `score-preview-panel.blade.php`, `score-preview-submission-modal.blade.php`, `media-preview-modal.blade.php`, `ocr-processing-modal.blade.php`, `preparing-download-modal.blade.php`, and `certificate-print-preparing-modal.blade.php` are registration-system-specific and should **NOT** be copied unless AMS explicitly needs them.

---

## 3. Component Props Reference

### 3.1 `<x-reusable-text-field>`
```blade
<x-reusable-text-field
    wireModel="data.field_name"
    label="Field Label"
    :required="true"
    errorKey="data.field_name"
    placeholder="Enter value"
    type="text"                  {{-- text | number | email | password | tel --}}
    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    :step="null"
    :min="null"
    :max="null"
    :maxlength="null"
    :readonly="false"
    infoText="Optional help tooltip text"
/>
```
**Key behaviour:** `wire:model.defer`; auto-derives HTML `name` from `wireModel`; red ring on validation error; appends optional `<x-field-info-icon>` tooltip.

---

### 3.2 `<x-reusable-dropdown>`
```blade
<x-reusable-dropdown
    :options="$items"             {{-- array of objects --}}
    valueField="id"
    displayField="name"
    subDisplayField="organisation" {{-- optional secondary line --}}
    wireModel="data.selected_id"
    placeholder="Select Option"
    searchPlaceholder="Search..."
    label="Label"
    :required="true"
    errorKey="data.selected_id"
    colSpan="xl:col-span-12 col-span-12"
    :disabled="false"
    :reactive="false"             {{-- true = wire:model.live --}}
    alpineModel="null"            {{-- Alpine-only forms --}}
    alpineName="null"
    infoText="Help text"
/>
```
**Key behaviour:** Searches options; auto-positions above/below; closes on outside click or when another dropdown opens; dispatches `reusable-dropdown-opened` event; backed by `window.reusableDropdown` (already in `resources/js/components/reusableDropdown.js`).

---

### 3.3 `<x-reusable-multiselect-dropdown>`
```blade
<x-reusable-multiselect-dropdown
    :options="$items"
    :optgroups="[]"               {{-- [{label: 'Group', options: [...]}] --}}
    valueField="id"
    displayField="name"
    wireModel="data.selected_ids"
    label="Label"
    :required="false"
    errorKey="data.selected_ids"
    colSpan="xl:col-span-12 col-span-12"
    helperText="Hold Ctrl/Cmd to select multiple options."
    :defer="true"                 {{-- false = immediate $wire.set() --}}
/>
```
**Key behaviour:** Shows chips for selected items; stores JSON in hidden input; backed by `window.reusableMultiselect` (already in `resources/js/components/reusableMultiselect.js`).

---

### 3.4 `<x-reusable-date-picker>`
```blade
<x-reusable-date-picker
    wireModel="data.date_field"
    label="Date"
    :required="true"
    errorKey="data.date_field"
    placeholder="dd-mm-yyyy"
    maxDate="today"               {{-- 'today' | date string | null (no limit) --}}
    minDate="null"
    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 col-span-12"
    infoText="Help text"
    onChange="myCallbackFn"       {{-- optional JS function name --}}
    alpineModel="null"
    alpineName="null"
/>
```
**Key behaviour:** Initialises Flatpickr (`dateFormat: 'd-m-Y'`); handles Carbon ISO dates from Livewire; retries initialisation when inside hidden tabs; z-index `99998` for calendar.

---

### 3.5 `<x-reusable-checkbox-field>`
```blade
<x-reusable-checkbox-field
    wireModel="data.is_active"
    label="Enable Feature"        {{-- HTML allowed: use {!! !!} in label string --}}
    :required="false"
    errorKey="data.is_active"
    colSpan="xl:col-span-12 col-span-12"
    infoText="Help text"
/>
```
**Key behaviour:** Uses `wire:model.live`; checkbox ID auto-generated from `md5(wireModel)`.

---

### 3.6 `<x-reusable-radio-group>`
```blade
<x-reusable-radio-group
    wireModel="data.status"
    label="Status"
    :required="true"
    :options="[
        ['value' => 1, 'label' => 'Active'],
        ['value' => 0, 'label' => 'Inactive'],
    ]"
    errorKey="data.status"
    colSpan="xl:col-span-12 col-span-12"
    :reactive="false"             {{-- true = wire:model.live --}}
    alpineModel="null"
    alpineName="null"
/>
```
**Key behaviour:** Renders options in 2 columns (`xl:col-span-6`); disables in `.view-only-mode` context.

---

### 3.7 `<x-reusable-cnic-field>`
```blade
<x-reusable-cnic-field
    wireModel="data.cnic"
    label="CNIC"
    :required="true"
    errorKey="data.cnic"
    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    storeFormat="digits"          {{-- 'digits' (default) | 'formatted' --}}
    blurDispatchEvent="cnic-blur" {{-- optional: dispatches {digits} on blur --}}
/>
```
**Key behaviour:** Auto-formats as `xxxxx-xxxxxxx-x`; strips non-digits on input; syncs back to Livewire on blur.

---

### 3.8 `<x-reusable-contact-number>`
```blade
<x-reusable-contact-number
    wireModel="data.mobile_number"
    label="Mobile Number"
    :required="true"
    errorKey="data.mobile_number"
    type="mobile"                 {{-- 'mobile' (xxxx-xxxxxxx, 11 digits) | 'telephone' (xxx-xxxxxxx, 10 digits) --}}
    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
/>
```
**Key behaviour:** Auto-formats with dash; validates digit count; emits `contact-number-validated` event.

---

### 3.9 `<x-reusable-file-upload>`
```blade
<x-reusable-file-upload
    wireModel="data.document"
    label="Upload Document"
    :required="true"
    errorKey="data.document"
    accept="image/*,.pdf"
    maxSize="5MB"
    colSpan="xl:col-span-12 col-span-12"
    helpText="Optional custom help text"
/>
```
**Key behaviour:** Basic `wire:model` file input; shows upload progress bar via Livewire events; shows current filename with icon; supports remove button for temp files.

---

### 3.10 `<x-reusable-file-picker>`
```blade
<x-reusable-file-picker
    wireModel="data.profile_picture"   {{-- or empty for Alpine-only --}}
    label="Profile Picture"
    :required="false"
    errorKey="data.profile_picture"
    accept="image/*,.pdf"
    :maxSizeBytes="8388608"            {{-- 8 MB default --}}
    colSpan="xl:col-span-12 col-span-12"
    helpText="null"
    alpineName="null"                  {{-- x-for dynamic name --}}
    alpineCurrentPath="null"           {{-- Alpine expression for saved path --}}
/>
```
**Key behaviour:** More advanced than `file-upload`; client-side size validation; View button calls `window.openMediaPreview()`; shows "Will replace: [filename]" when replacing; collision-safe IDs for `x-for` loops; listens to `institute-registration-file-saved` and `step-changed` events.

---

### 3.11 `<x-reusable-confirmation-modal>`
```blade
{{-- Place ONCE in the layout (e.g. filament-master.blade.php) --}}
<x-reusable-confirmation-modal />
```
**Open from anywhere:**
```js
window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
    detail: {
        id: 'my-action-id',
        title: 'Delete Record',
        message: 'Are you sure you want to delete this?',
        acceptText: 'Delete',
        cancelText: 'Cancel',
        variant: 'danger',  // primary | danger | warning | secondary
    }
}));
// Listen for result:
window.addEventListener('confirmation-modal:result', (e) => {
    if (e.detail.id === 'my-action-id' && e.detail.accepted) {
        // do action
    }
});
```
**Key behaviour:** Shows spinner on accept; tracks Livewire requests and auto-closes when backend responds; dispatches `confirmation-modal:done` to force-close.

---

### 3.12 `<x-reusable-loading-modal>`
```blade
{{-- Place ONCE in the layout --}}
<x-reusable-loading-modal />
```
**Control from anywhere:**
```js
window.dispatchEvent(new CustomEvent('loading-modal:open',  { detail: { message: 'Saving...' } }));
window.dispatchEvent(new CustomEvent('loading-modal:close'));
// Or:
window.showLoadingModal('Updating...');
window.hideLoadingModal();
```
**Key behaviour:** Full-screen backdrop; no Alpine dependency; pure vanilla JS; `z-index: 9999`.

---

### 3.13 `<x-reusable-form-alert>`
```blade
{{-- Must be inside an Alpine x-data scope that declares alertMessage, alertType, alertTitle --}}
<div x-data="{
    alertMessage: null,
    alertType: 'success',
    alertTitle: null,
}">
    <x-reusable-form-alert />

    {{-- Trigger like this: --}}
    <button @click="alertMessage = 'Saved!'; alertType = 'success'; alertTitle = null">Save</button>
</div>
```
**Key behaviour:** Auto-dismisses after 5 seconds; slide-in/out transition; close button; types: `success | error | warning | info`.

---

### 3.14 `<x-reusable-save-button>`
```blade
{{-- Alpine-controlled button (uses Alpine reactive property for loading state) --}}
<x-reusable-save-button
    loading="isSaving"              {{-- Alpine property name --}}
    disabled="false"                {{-- Alpine expression for extra disabled condition --}}
    text="Save & Next"
    loadingText="Saving..."
    icon="ri-save-line"
    type="button"
    class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center"
    onClick="saveForm()"            {{-- optional JS click handler --}}
/>
```

---

### 3.15 `<x-reusable-livewire-save-button>`
```blade
{{-- Livewire wire:loading controlled button --}}
<x-reusable-livewire-save-button
    wireTarget="save"               {{-- Livewire method name --}}
    text="Submit"
    loadingText="Submitting..."
    icon="ri-save-line"
    type="submit"
    class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center justify-center"
/>
```

---

### 3.16 `<x-field-info-icon>` *(dependency of other components)*
```blade
{{-- Used inside label areas of other components --}}
<x-field-info-icon
    text="This field requires your 13-digit CNIC."
    placement="top"    {{-- top | right | bottom | left --}}
    size="sm"          {{-- sm | md | lg --}}
/>
```
**Key behaviour:** Shows Alpine-powered tooltip on hover; `z-index: 99999`; no text → renders nothing.

---

### 3.17 `<x-info-tooltip>` *(dashboard KPI metadata)*
```blade
<x-info-tooltip
    dataSource="institutes table, approved column"
    dateFilter="created_at"
    parameters="status = approved"
    notes="Counts only approved institutes."
    placement="top"
    size="sm"
/>
```

---

### 3.18 `<x-alert>` *(Livewire component alert)*
```blade
{{-- Used inside Livewire component views --}}
<x-alert
    type="success"          {{-- success | error | warning | info --}}
    :message="$message"     {{-- from Livewire public property --}}
    :dismissible="true"
    :autoDismiss="false"
    :dismissTimeout="5000"
/>
```
**Livewire component must define:** `public ?string $message = null;` and a `closeAlert()` method.

---

### 3.19 `<x-data-table>` *(table layout wrapper)*
```blade
<x-data-table
    title="User List"
    searchPlaceholder="Search users..."
    searchModel="tableSearch"
    recordsPerPageModel="tableRecordsPerPage"
>
    {{-- Named slots --}}
    <x-slot name="tableHeaders">
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Actions</th>
        </tr>
    </x-slot>
    <x-slot name="tableBody">
        @foreach($users as $user)
        <tr>
            <td>{{ $user->name }}</td>
            <td>{{ $user->email }}</td>
            <td>...</td>
        </tr>
        @endforeach
    </x-slot>
    <x-slot name="pagination">
        <x-table-pagination :paginator="$users" />
    </x-slot>
</x-data-table>
```
**Livewire component must define:** `public string $tableSearch = '';` and `public int $tableRecordsPerPage = 10;`.

---

### 3.20 `<x-table-pagination>`
```blade
<x-table-pagination
    :paginator="$records"
    recordsPerPageModel="tableRecordsPerPage"
/>
```
**Key behaviour:** Shows first/prev/pages/next/last buttons; page-size select (5/10/15/20/30/50/60); shows "Showing X to Y of Z rows"; only renders when there are pages.

---

## 4. Global Layout Registrations

Add these to `resources/views/layouts/filament-master.blade.php` (inside `<body>` before `</body>`), if not already present:

```blade
{{-- Global modals - placed once in layout --}}
<x-reusable-confirmation-modal />
<x-reusable-loading-modal />
```

> **AMS already has** `<x-reusable-confirmation-modal />` and `<x-score-preview-submission-modal />` in `filament-master.blade.php`. Verify `<x-reusable-loading-modal />` is also there.

---

## 5. JS Registration (Already Complete in AMS)

`resources/js/app.js` already imports:
```js
import './components/reusableDropdown';
import './components/reusableMultiselect';
```
Both files exist at `resources/js/components/`. **No changes needed.**

---

## 6. Sidebar "Components" Page

After all components are installed, add a **Components** entry to the sidebar and create a showcase page.

### 6.1 Add to Sidebar (`resources/views/layouts/components/sidebar.blade.php`)

Inside the `<ul class="main-menu">` after the existing Overview/Dashboard section, add:

```blade
@if(auth()->check() && auth()->user()->hasRole('admin'))
    <li class="slide__category slide__category--accent-developer"><span class="category-name">Developer</span></li>

    <li class="slide {{ request()->routeIs('filament.admin.pages.component-showcase') ? 'active' : '' }}">
        <a href="{{ route('filament.admin.pages.component-showcase') }}"
           class="side-menu__item {{ request()->routeIs('filament.admin.pages.component-showcase') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
            </svg>
            <span class="side-menu__label">Components</span>
        </a>
    </li>
@endif
```

### 6.2 Create Filament Page Class

Create `app/Filament/Resources/ComponentShowcase/Pages/ComponentShowcase.php`:

```php
<?php

namespace App\Filament\Resources\ComponentShowcase\Pages;

use Filament\Pages\Page;

class ComponentShowcase extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';
    protected static string $view = 'filament.resources.component-showcase.component-showcase';
    protected static ?string $slug = 'component-showcase';
    protected static ?string $title = 'Component Showcase';
    protected static bool $shouldRegisterNavigation = false;

    // For form-alert showcase
    public ?string $alertMessage = null;
    public string $alertType = 'success';

    // For table showcase
    public string $tableSearch = '';
    public int $tableRecordsPerPage = 10;

    // For confirmation modal showcase
    public function confirmDeleteDemo(): void
    {
        // Dispatch from PHP: not typical, demo just uses JS below
    }
}
```

### 6.3 Create Showcase Blade View

Create `resources/views/filament/resources/component-showcase/component-showcase.blade.php`:

```blade
<div class="main-content app-content mt-3">
<div class="container-fluid">

<div class="grid grid-cols-12 gap-6 mb-6">
    <div class="col-span-12">
        <h2 class="text-xl font-bold text-defaulttextcolor">AMS Component Showcase</h2>
        <p class="text-textmuted text-sm mt-1">All reusable components rendered here for visual verification.</p>
    </div>
</div>

{{-- ─── 1. Text Fields ───────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">1. Text Field  <code>&lt;x-reusable-text-field&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-text-field wireModel="" label="Text Input" placeholder="Enter text" colSpan="xl:col-span-4 col-span-12" />
            <x-reusable-text-field wireModel="" label="Required Field" :required="true" placeholder="Required" colSpan="xl:col-span-4 col-span-12" />
            <x-reusable-text-field wireModel="" label="Read-Only" :readonly="true" placeholder="Cannot edit" colSpan="xl:col-span-4 col-span-12" />
            <x-reusable-text-field wireModel="" label="Number Input" type="number" placeholder="0" :min="0" :max="100" colSpan="xl:col-span-4 col-span-12" />
            <x-reusable-text-field wireModel="" label="With Info Tooltip" infoText="This is helpful context." placeholder="Hover the ℹ icon" colSpan="xl:col-span-4 col-span-12" />
        </div>
    </div>
</div>

{{-- ─── 2. Dropdown ──────────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">2. Single-Select Dropdown  <code>&lt;x-reusable-dropdown&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-dropdown
                :options="[['id'=>1,'name'=>'Option A'],['id'=>2,'name'=>'Option B'],['id'=>3,'name'=>'Option C']]"
                wireModel=""
                label="Select an option"
                placeholder="Pick one..."
                colSpan="xl:col-span-6 col-span-12"
            />
            <x-reusable-dropdown
                :options="[]"
                wireModel=""
                label="Disabled (no options)"
                placeholder="No options"
                colSpan="xl:col-span-6 col-span-12"
            />
        </div>
    </div>
</div>

{{-- ─── 3. Multiselect ───────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">3. Multi-Select Dropdown  <code>&lt;x-reusable-multiselect-dropdown&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-multiselect-dropdown
                :options="[['id'=>1,'name'=>'Alpha'],['id'=>2,'name'=>'Beta'],['id'=>3,'name'=>'Gamma'],['id'=>4,'name'=>'Delta']]"
                wireModel=""
                label="Select multiple"
                colSpan="xl:col-span-6 col-span-12"
            />
        </div>
    </div>
</div>

{{-- ─── 4. Date Picker ───────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">4. Date Picker  <code>&lt;x-reusable-date-picker&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-date-picker wireModel="" label="Date (max: today)" colSpan="xl:col-span-4 col-span-12" />
            <x-reusable-date-picker wireModel="" label="Future Date Only" maxDate="null" colSpan="xl:col-span-4 col-span-12" />
        </div>
    </div>
</div>

{{-- ─── 5. Checkbox ──────────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">5. Checkbox  <code>&lt;x-reusable-checkbox-field&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-checkbox-field wireModel="" label="Accept Terms & Conditions" colSpan="xl:col-span-6 col-span-12" />
            <x-reusable-checkbox-field wireModel="" label="Required Checkbox" :required="true" colSpan="xl:col-span-6 col-span-12" />
        </div>
    </div>
</div>

{{-- ─── 6. Radio Group ───────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">6. Radio Group  <code>&lt;x-reusable-radio-group&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-radio-group
                wireModel=""
                label="Status"
                :options="[['value'=>1,'label'=>'Active'],['value'=>0,'label'=>'Inactive']]"
                colSpan="xl:col-span-6 col-span-12"
            />
            <x-reusable-radio-group
                wireModel=""
                label="Ownership Type"
                :options="[['value'=>'govt','label'=>'Government'],['value'=>'private','label'=>'Private'],['value'=>'semi','label'=>'Semi-Government']]"
                colSpan="xl:col-span-6 col-span-12"
            />
        </div>
    </div>
</div>

{{-- ─── 7. CNIC Field ────────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">7. CNIC Field  <code>&lt;x-reusable-cnic-field&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-cnic-field wireModel="" label="CNIC Number" :required="true" colSpan="xl:col-span-6 col-span-12" />
        </div>
    </div>
</div>

{{-- ─── 8. Contact Number ────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">8. Contact Number  <code>&lt;x-reusable-contact-number&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-contact-number wireModel="" label="Mobile Number" type="mobile" colSpan="xl:col-span-6 col-span-12" />
            <x-reusable-contact-number wireModel="" label="Telephone Number" type="telephone" colSpan="xl:col-span-6 col-span-12" />
        </div>
    </div>
</div>

{{-- ─── 9. File Upload ───────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">9. File Upload  <code>&lt;x-reusable-file-upload&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-file-upload wireModel="" label="Upload Document" accept="image/*,.pdf" maxSize="5MB" colSpan="xl:col-span-6 col-span-12" />
        </div>
    </div>
</div>

{{-- ─── 10. File Picker ──────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">10. File Picker  <code>&lt;x-reusable-file-picker&gt;</code></h5></div>
    <div class="box-body">
        <div class="grid grid-cols-12 gap-4">
            <x-reusable-file-picker wireModel="" label="Upload File (with View/Clear)" accept="image/*,.pdf" colSpan="xl:col-span-6 col-span-12" />
        </div>
    </div>
</div>

{{-- ─── 11. Form Alert ───────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">11. Form Alert  <code>&lt;x-reusable-form-alert&gt;</code></h5></div>
    <div class="box-body" x-data="{ alertMessage: null, alertType: 'success', alertTitle: null }">
        <x-reusable-form-alert />
        <div class="flex flex-wrap gap-2 mt-3">
            <button class="ti-btn ti-btn-sm ti-btn-success" @click="alertMessage='Saved successfully!'; alertType='success'; alertTitle='Success'">Show Success</button>
            <button class="ti-btn ti-btn-sm ti-btn-danger"  @click="alertMessage='An error occurred.'; alertType='error'; alertTitle='Error'">Show Error</button>
            <button class="ti-btn ti-btn-sm ti-btn-warning" @click="alertMessage='Please review your input.'; alertType='warning'; alertTitle='Warning'">Show Warning</button>
            <button class="ti-btn ti-btn-sm ti-btn-info"    @click="alertMessage='Note: this is informational.'; alertType='info'; alertTitle='Info'">Show Info</button>
        </div>
    </div>
</div>

{{-- ─── 12. Save Buttons ─────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">12. Save Buttons</h5></div>
    <div class="box-body" x-data="{ isSaving: false }">
        <div class="flex flex-wrap gap-3 items-center">
            <x-reusable-save-button loading="isSaving" text="Save (Alpine)" />
            <button class="ti-btn ti-btn-sm ti-btn-secondary" @click="isSaving = !isSaving">Toggle Loading</button>
        </div>
        <div class="mt-3">
            <p class="text-sm text-textmuted mb-2">Livewire button (wire:loading driven):</p>
            <x-reusable-livewire-save-button wireTarget="save" text="Submit Form" />
        </div>
    </div>
</div>

{{-- ─── 13. Confirmation Modal ───────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">13. Confirmation Modal  <code>&lt;x-reusable-confirmation-modal&gt;</code></h5></div>
    <div class="box-body">
        <div class="flex flex-wrap gap-2">
            <button class="ti-btn ti-btn-primary" onclick="window.dispatchEvent(new CustomEvent('confirmation-modal:open', {detail:{id:'demo-primary',title:'Confirm Action',message:'Are you sure you want to proceed?',acceptText:'Yes, proceed',cancelText:'Cancel',variant:'primary'}}))">Open Primary Modal</button>
            <button class="ti-btn ti-btn-danger"  onclick="window.dispatchEvent(new CustomEvent('confirmation-modal:open', {detail:{id:'demo-danger',title:'Delete Record',message:'This cannot be undone. Permanently delete?',acceptText:'Delete',cancelText:'Cancel',variant:'danger'}}))">Open Danger Modal</button>
        </div>
    </div>
</div>

{{-- ─── 14. Loading Modal ────────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">14. Loading Modal  <code>&lt;x-reusable-loading-modal&gt;</code></h5></div>
    <div class="box-body">
        <div class="flex flex-wrap gap-2">
            <button class="ti-btn ti-btn-primary" onclick="window.showLoadingModal('Processing...'); setTimeout(window.hideLoadingModal, 2000)">Show Loading (2s)</button>
            <button class="ti-btn ti-btn-secondary" onclick="window.showLoadingModal('Saving your data...'); setTimeout(window.hideLoadingModal, 3000)">Show Saving (3s)</button>
        </div>
    </div>
</div>

{{-- ─── 15. Alert Component ─────────────────────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">15. Alert  <code>&lt;x-alert&gt;</code></h5></div>
    <div class="box-body">
        <x-alert type="success" message="Record saved successfully." :dismissible="false" />
        <x-alert type="error"   message="Failed to save. Please try again." :dismissible="false" />
        <x-alert type="warning" message="Some fields may require attention." :dismissible="false" />
        <x-alert type="info"    message="Your session will expire in 30 minutes." :dismissible="false" />
    </div>
</div>

{{-- ─── 16. Data Table ───────────────────────────────────────────────────── --}}
<x-data-table
    title="Demo Data Table"
    searchPlaceholder="Search records..."
>
    <x-slot name="tableHeaders">
        <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </x-slot>
    <x-slot name="tableBody">
        @foreach([
            ['id'=>1,'name'=>'Alice Khan','email'=>'alice@example.com','status'=>'Active'],
            ['id'=>2,'name'=>'Bob Malik','email'=>'bob@example.com','status'=>'Inactive'],
            ['id'=>3,'name'=>'Carol Ahmed','email'=>'carol@example.com','status'=>'Active'],
        ] as $row)
        <tr>
            <td>{{ $row['id'] }}</td>
            <td>{{ $row['name'] }}</td>
            <td>{{ $row['email'] }}</td>
            <td><span class="badge {{ $row['status'] === 'Active' ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }}">{{ $row['status'] }}</span></td>
            <td><button class="ti-btn ti-btn-sm ti-btn-primary">Edit</button></td>
        </tr>
        @endforeach
    </x-slot>
    <x-slot name="pagination">
        {{-- No real paginator in demo --}}
    </x-slot>
</x-data-table>

{{-- ─── 17. Field Info Icon + Info Tooltip ──────────────────────────────── --}}
<div class="box mb-6">
    <div class="box-header"><h5 class="box-title">17. Field Info Icon &amp; Info Tooltip</h5></div>
    <div class="box-body flex flex-wrap items-center gap-6">
        <div class="flex items-center gap-2">
            <span class="text-sm text-defaulttextcolor">Field Info Icon (hover):</span>
            <x-field-info-icon text="This field requires your full legal name as per CNIC." />
        </div>
        <div class="flex items-center gap-2">
            <span class="text-sm text-defaulttextcolor">Info Tooltip (hover):</span>
            <x-info-tooltip dataSource="institutes table" dateFilter="created_at" parameters="status = active" notes="Updated daily at midnight." />
        </div>
    </div>
</div>

</div>
</div>
```

---

## 7. Implementation Checklist

```
[ ] 1.  Create folder: ams/resources/views/components/
[ ] 2.  Copy 20 blade files from registration_sys/resources/views/components/ (see table in §2)
[ ] 3.  Verify ams/resources/js/components/reusableDropdown.js   exists ✅
[ ] 4.  Verify ams/resources/js/components/reusableMultiselect.js exists ✅
[ ] 5.  Verify ams/resources/js/app.js imports both JS files       ✅
[ ] 6.  Add <x-reusable-loading-modal /> to filament-master.blade.php if missing
[ ] 7.  Create ComponentShowcase Filament Page class (§6.2)
[ ] 8.  Create component-showcase.blade.php view (§6.3)
[ ] 9.  Add "Developer > Components" entry to sidebar (§6.1)
[ ] 10. Run: npm run build
[ ] 11. Run: php artisan view:clear && php artisan cache:clear
[ ] 12. Visit /admin/component-showcase and verify all 17 sections render correctly
[ ] 13. Test: dropdown opens/closes/searches
[ ] 14. Test: date picker opens calendar
[ ] 15. Test: confirmation modal opens and closes (primary + danger)
[ ] 16. Test: loading modal shows for 2s then hides
[ ] 17. Test: form alert shows and auto-dismisses after 5s
[ ] 18. Test: save button spinner toggles
[ ] 19. Test: CNIC auto-formats to xxxxx-xxxxxxx-x
[ ] 20. Test: contact number auto-formats with dash
```

---

## 8. Notes for the Agent Developer

1. **No JS changes needed** — `reusableDropdown.js` and `reusableMultiselect.js` are already present and registered in AMS.

2. **Flatpickr** must be loaded for `<x-reusable-date-picker>` to work. Check that `resources/assets/js/defaultmenu.js` or a global import loads Flatpickr. If not, add to `vite.config.js` or import in `app.js`.

3. **`wire:model` without a Livewire context** (e.g. in the showcase view) will produce a console warning but won't break — the component gracefully handles empty `wireModel`.

4. **`<x-reusable-file-upload>`** requires the Livewire component to use the `WithFileUploads` trait.

5. **`<x-alert>`** is designed for Livewire component views (not for Alpine-only pages). The showcase renders it server-side with static props — that is fine for visual testing.

6. **The sidebar "Components" entry** should only be visible to `admin` role users (already scoped in §6.1).

7. **Source of truth:** All component files are in `registration_sys/resources/views/components/`. If a component behaves unexpectedly in AMS, compare directly to the source file.
