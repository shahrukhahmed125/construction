@extends('layouts.app')

@section('title', 'Create Construction Project')

@section('content')
<x-page-header
    pretitle="Project Management"
    title="Create Construction Project"
    subtitle="Register a construction project with tender details and define one or more operational sites."
    :breadcrumbs="[
        ['label' => 'Projects', 'url' => route('projects.index')],
        ['label' => 'Create Project']
    ]"
>
    <x-slot:actions>
        <a href="{{ route('projects.index') }}" class="btn btn-light border">
            <i class="bi bi-list-ul"></i> Project List
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('projects.store') }}" method="post" data-loading-form>
    @csrf
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            {{-- Section 1: Project Details --}}
            <x-card title="Project Details" class="mb-3">
                <div class="od-form-section">
                    <h3>General Identification &amp; Location</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="proj_name" class="form-label required">Project Name</label>
                        <input id="proj_name" type="text" name="name" class="form-control" placeholder="e.g., Lahore Civic Complex" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_client" class="form-label required">Employer / Client</label>
                        <input id="proj_client" type="text" name="client" class="form-control" placeholder="e.g., Punjab Infrastructure Authority" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_city" class="form-label required">Project City</label>
                        <select id="proj_city" name="city" class="form-select" required>
                            <option value="">Select city...</option>
                            <option value="Lahore">Lahore</option>
                            <option value="Islamabad">Islamabad</option>
                            <option value="Karachi">Karachi</option>
                            <option value="Rawalpindi">Rawalpindi</option>
                            <option value="Multan">Multan</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_area" class="form-label">Area</label>
                        <input id="proj_area" type="text" name="area" class="form-control" placeholder="e.g., 4.8 Acres">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="proj_district" class="form-label">District</label>
                        <input id="proj_district" type="text" name="district" class="form-control" placeholder="District name">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_address" class="form-label">Project Address</label>
                        <input id="proj_address" type="text" name="address" class="form-control" placeholder="Street address">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_map" class="form-label">Google Map Location</label>
                        <input id="proj_map" type="url" name="location" class="form-control" placeholder="https://maps.google.com/...">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_start" class="form-label required">Start Date</label>
                        <input id="proj_start" type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_end" class="form-label">End Date</label>
                        <input id="proj_end" type="date" name="end_date" class="form-control">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_department" class="form-label required">Department Type</label>
                        <select id="proj_department" name="department" class="form-select" required>
                            <option value="">Select department...</option>
                            <option value="government">Government Department</option>
                            <option value="semi-government">Semi-Government Department</option>
                            <option value="private">Private Department</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="proj_status" class="form-label required">Project Status</label>
                        <select id="proj_status" name="status" class="form-select" required>
                            <option value="planned">Planned</option>
                            <option value="active" selected>Active</option>
                            <option value="on-hold">On Hold</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="proj_desc" class="form-label">Project Details</label>
                        <textarea id="proj_desc" name="description" rows="3" class="form-control" placeholder="Scope of work, structural highlights, and contract summary..."></textarea>
                    </div>
                </div>
            </x-card>

            {{-- Section 2: Project Sites (One Project -> Multiple Sites) --}}
            <x-card title="Project Sites" subtitle="Each project can contain multiple operational construction sites." class="mb-3">
                <x-slot:actions>
                    <button type="button" class="btn btn-sm btn-primary" data-add-site-row>
                        <i class="bi bi-plus-lg"></i> Add Site
                    </button>
                </x-slot:actions>
                <div class="d-flex flex-column gap-2" data-project-sites-list>
                    <div class="border rounded-3 p-3" style="background-color: var(--od-bg-subtle);" data-site-row>
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-4">
                                <label class="form-label required">Site Name</label>
                                <input type="text" name="sites[0][name]" class="form-control form-control-sm" placeholder="e.g., Site Alpha — Main Block" required>
                            </div>
                            <div class="col-12 col-md-7">
                                <label class="form-label">Location / Plot</label>
                                <input type="text" name="sites[0][location]" class="form-control form-control-sm" placeholder="Sector / Block">
                            </div>
                            <div class="col-12 col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger" data-remove-site-row title="Remove site" disabled>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            {{-- Section 3: Tender & Investment Details (from Madni ProjectAdd) --}}
            <x-card title="Tender &amp; Financial Guarantees" class="mb-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="proj_budget" class="form-label required">Approved Budget (PKR)</label>
                        <input id="proj_budget" type="number" step="any" min="0" name="budget" class="form-control tabular-nums" placeholder="0.00" required>
                    </div>
                    <div class="col-6">
                        <label for="bid_security" class="form-label">Bid Security</label>
                        <input id="bid_security" type="number" step="any" min="0" name="bid_security" class="form-control tabular-nums" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label for="perf_guarantee" class="form-label">Performance Guar.</label>
                        <input id="perf_guarantee" type="number" step="any" min="0" name="performance_guarantee" class="form-control tabular-nums" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label for="ins_guarantee" class="form-label">Insurance Guar.</label>
                        <input id="ins_guarantee" type="number" step="any" min="0" name="insurance_guarantee" class="form-control tabular-nums" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label for="adv_mob" class="form-label">Adv. Mobilization</label>
                        <input id="adv_mob" type="number" step="any" min="0" name="advance_mobilization" class="form-control tabular-nums" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label for="security_amt" class="form-label">Security</label>
                        <input id="security_amt" type="number" step="any" min="0" name="security" class="form-control tabular-nums" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label for="stamp_duty" class="form-label">Stamp Duty</label>
                        <input id="stamp_duty" type="number" step="any" min="0" name="stamp_duty" class="form-control tabular-nums" placeholder="0">
                    </div>
                    <div class="col-12">
                        <label for="deposit_type" class="form-label required">Deposit Type</label>
                        <select id="deposit_type" name="deposit_type" class="form-select" required>
                            <option value="">Select deposit type...</option>
                            <option value="bank guarantee">Bank Guarantee</option>
                            <option value="pay order">Pay Order (PO)</option>
                            <option value="call deposit">Call Deposit (CDR)</option>
                        </select>
                    </div>
                </div>
            </x-card>

            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Creating Project...">
                        <i class="bi bi-check-lg"></i> Create Project &amp; Sites
                    </button>
                    <a href="{{ route('projects.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection
