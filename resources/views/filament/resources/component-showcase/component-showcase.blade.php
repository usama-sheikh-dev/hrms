<div class="main-content app-content mt-3">
    <div class="container-fluid">

        <div class="grid grid-cols-12 gap-6 mb-6">
            <div class="col-span-12">
                <h2 class="text-xl font-bold text-defaulttextcolor">HRMS Component Showcase</h2>
                <p class="text-textmuted text-sm mt-1">All reusable components rendered here for visual verification.</p>
            </div>
        </div>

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

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">4. Date Picker  <code>&lt;x-reusable-date-picker&gt;</code></h5></div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-reusable-date-picker wireModel="" label="Date (max: today)" colSpan="xl:col-span-4 col-span-12" />
                    <x-reusable-date-picker wireModel="" label="Future Date Only" maxDate="null" colSpan="xl:col-span-4 col-span-12" />
                </div>
            </div>
        </div>

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">5. Checkbox  <code>&lt;x-reusable-checkbox-field&gt;</code></h5></div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-reusable-checkbox-field wireModel="" label="Accept Terms & Conditions" colSpan="xl:col-span-6 col-span-12" />
                    <x-reusable-checkbox-field wireModel="" label="Required Checkbox" :required="true" colSpan="xl:col-span-6 col-span-12" />
                </div>
            </div>
        </div>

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

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">7. CNIC Field  <code>&lt;x-reusable-cnic-field&gt;</code></h5></div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-reusable-cnic-field wireModel="" label="CNIC Number" :required="true" colSpan="xl:col-span-6 col-span-12" />
                </div>
            </div>
        </div>

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">8. Contact Number  <code>&lt;x-reusable-contact-number&gt;</code></h5></div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-reusable-contact-number wireModel="" label="Mobile Number" type="mobile" colSpan="xl:col-span-6 col-span-12" />
                    <x-reusable-contact-number wireModel="" label="Telephone Number" type="telephone" colSpan="xl:col-span-6 col-span-12" />
                </div>
            </div>
        </div>

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">9. File Upload  <code>&lt;x-reusable-file-upload&gt;</code></h5></div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-reusable-file-upload wireModel="demoFileUpload" label="Upload Document" accept="image/*,.pdf" maxSize="5MB" colSpan="xl:col-span-6 col-span-12" />
                </div>
            </div>
        </div>

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">10. File Picker  <code>&lt;x-reusable-file-picker&gt;</code></h5></div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-reusable-file-picker wireModel="" label="Upload File (with View/Clear)" accept="image/*,.pdf" colSpan="xl:col-span-6 col-span-12" />
                </div>
            </div>
        </div>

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

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">13. Confirmation Modal  <code>&lt;x-reusable-confirmation-modal&gt;</code></h5></div>
            <div class="box-body">
                <div class="flex flex-wrap gap-2">
                    <button class="ti-btn ti-btn-primary" onclick="window.dispatchEvent(new CustomEvent('confirmation-modal:open', {detail:{id:'demo-primary',title:'Confirm Action',message:'Are you sure you want to proceed?',acceptText:'Yes, proceed',cancelText:'Cancel',variant:'primary'}}))">Open Primary Modal</button>
                    <button class="ti-btn ti-btn-danger"  onclick="window.dispatchEvent(new CustomEvent('confirmation-modal:open', {detail:{id:'demo-danger',title:'Delete Record',message:'This cannot be undone. Permanently delete?',acceptText:'Delete',cancelText:'Cancel',variant:'danger'}}))">Open Danger Modal</button>
                </div>
            </div>
        </div>

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">14. Loading Modal  <code>&lt;x-reusable-loading-modal&gt;</code></h5></div>
            <div class="box-body">
                <div class="flex flex-wrap gap-2">
                    <button class="ti-btn ti-btn-primary" onclick="window.showLoadingModal('Processing...'); setTimeout(window.hideLoadingModal, 2000)">Show Loading (2s)</button>
                    <button class="ti-btn ti-btn-secondary" onclick="window.showLoadingModal('Saving your data...'); setTimeout(window.hideLoadingModal, 3000)">Show Saving (3s)</button>
                </div>
            </div>
        </div>

        <div class="box mb-6">
            <div class="box-header"><h5 class="box-title">15. Alert  <code>&lt;x-alert&gt;</code></h5></div>
            <div class="box-body">
                <x-alert type="success" message="Record saved successfully." :dismissible="false" />
                <x-alert type="error"   message="Failed to save. Please try again." :dismissible="false" />
                <x-alert type="warning" message="Some fields may require attention." :dismissible="false" />
                <x-alert type="info"    message="Your session will expire in 30 minutes." :dismissible="false" />
            </div>
        </div>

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
            </x-slot>
        </x-data-table>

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
