@extends('layouts.auth')

@section('title', 'Maintenance')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4" style="background: linear-gradient(135deg, var(--od-bg-sidebar, #111a36), #0b1220);">
    <div class="card border-0 shadow-lg" style="max-width: 460px; width: 100%; border-radius: 20px;">
        <div class="card-body text-center p-5">
            @if(\App\Models\Setting::get('general.loader_path'))
                <img src="{{ route('settings.asset', 'loader') }}" alt="" style="height: 72px; width: 72px; object-fit: contain; margin-bottom: 1rem;">
            @else
                <span class="d-inline-flex align-items-center justify-content-center rounded-4 mb-3" style="width: 72px; height: 72px; background: {{ \App\Models\Setting::get('theme.loader_overlay_color', '#4f46e5') }}1a; color: {{ \App\Models\Setting::get('theme.loader_overlay_color', '#4f46e5') }};">
                    <i class="bi bi-tools fs-2"></i>
                </span>
            @endif
            <h1 class="h4 fw-bold mb-2">{{ \App\Models\Setting::get('general.company_name', 'Construction') }}</h1>
            <p class="text-muted mb-4">{{ $message }}</p>
            <div class="progress" style="height: 6px;" role="progressbar">
                <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%; background-color: {{ \App\Models\Setting::get('theme.loader_overlay_color', '#4f46e5') }};"></div>
            </div>
            <div class="text-muted mt-3" style="font-size: 0.75rem;">Administrators can manage this from System Settings.</div>
        </div>
    </div>
</div>
@endsection
