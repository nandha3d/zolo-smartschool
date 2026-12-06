@extends('layouts.master')

@section('title')
    {{ __('Advanced License Manager') }}
@endsection

@section('content')
<div class="content-wrapper">
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="page-title">{{ __('Advanced License Manager & Module Control') }}</h3>
            <p class="text-muted mb-0">{{ __('Control all 28 platform & addon modules, issue school licenses, and manage Razorpay Live Gateway.') }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('developer.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Developer Control Plane') }}</a>
            <form method="POST" action="{{ route('license-portal.logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Sign Out') }}</button>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Enabled Modules') }}</div>
                <div class="h4 mb-0 zolo-tabular">{{ $stats['enabled_modules'] }} / {{ $stats['total_modules'] }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Active Licenses') }}</div>
                <div class="h4 mb-0 zolo-tabular">{{ $stats['active_licenses'] }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Registered Schools') }}</div>
                <div class="h4 mb-0 zolo-tabular">{{ $stats['total_schools'] }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Razorpay Gateway') }}</div>
                <div class="h4 mb-0">{{ $stats['razorpay_active'] ? __('ACTIVE') : __('INACTIVE') }}</div>
            </div></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0">{{ __('Global Modules & Addons Master Control') }}</h4>
            <span class="badge bg-info text-white">{{ __('Live Enforcement via FeaturesService') }}</span>
        </div>
        <div class="card-body">
            @foreach($modulesByCategory as $category => $catModules)
                <h6 class="text-uppercase text-muted mt-3 mb-2">{{ $category }}</h6>
                <div class="row g-2 mb-3">
                    @foreach($catModules as $mod)
                        <div class="col-md-4 col-sm-6">
                            <div class="border rounded p-2 d-flex justify-content-between align-items-center bg-white">
                                <div class="pe-2">
                                    <div class="fw-semibold small">{{ $mod->feature_name }}</div>
                                    <div class="text-muted small">{{ $mod->description }}</div>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input lp-module-toggle" type="checkbox"
                                           data-url="{{ route('license-portal.modules.toggle', $mod->id) }}"
                                           {{ $mod->is_globally_enabled ? 'checked' : '' }}
                                           aria-label="Toggle {{ $mod->feature_name }}">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><h4 class="card-title mb-0">{{ __('Issued Platform & School Licenses') }}</h4></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>{{ __('License Key') }}</th>
                                <th>{{ __('Holder / Scope') }}</th>
                                <th>{{ __('Tier') }}</th>
                                <th>{{ __('Modules') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($licenses as $lic)
                                <tr>
                                    <td><code>{{ $lic->license_key }}</code></td>
                                    <td>
                                        <div class="fw-semibold">{{ $lic->holder_name }}</div>
                                        <div class="small text-muted">{{ $lic->school ? $lic->school->name . ' (' . $lic->school->code . ')' : __('Global Master') }}</div>
                                    </td>
                                    <td>{{ strtoupper($lic->tier) }}</td>
                                    <td class="zolo-tabular">{{ count($lic->enabled_modules_json ?? []) }}</td>
                                    <td><span class="badge bg-{{ $lic->isCurrentlyValid() ? 'success' : 'danger' }}">{{ strtoupper($lic->status) }}</span></td>
                                    <td>
                                        <select class="form-select form-select-sm lp-license-status" data-url="{{ route('license-portal.licenses.status', $lic->id) }}" aria-label="License Status">
                                            @foreach(['active','suspended','expired','revoked'] as $st)
                                                <option value="{{ $st }}" {{ $lic->status === $st ? 'selected' : '' }}>{{ strtoupper($st) }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">{{ __('Razorpay Gateway Configuration') }}</h4>
                    <button type="button" id="lp-test-razorpay" class="btn btn-outline-primary btn-sm">{{ __('Test Connection') }}</button>
                </div>
                <div class="card-body">
                    <form id="lp-razorpay-form">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold" for="rzp_api_key">{{ __('Razorpay Key ID') }}</label>
                            <input id="rzp_api_key" name="api_key" type="text" class="form-control form-control-sm" value="{{ $razorpay?->api_key }}" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold" for="rzp_secret_key">{{ __('Razorpay Key Secret (leave blank to keep existing)') }}</label>
                            <input id="rzp_secret_key" name="secret_key" type="password" class="form-control form-control-sm" placeholder="{{ $razorpay?->secret_key ? '••••••••••••••••••••' : 'Enter secret key' }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold" for="rzp_webhook_secret">{{ __('Webhook Secret') }}</label>
                            <input id="rzp_webhook_secret" name="webhook_secret_key" type="text" class="form-control form-control-sm" value="{{ $razorpay?->webhook_secret_key }}">
                            <div class="form-text small">{{ __('Webhook URL:') }} <code>{{ url('/subscription/webhook/razorpay') }}</code></div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold" for="rzp_currency">{{ __('Currency') }}</label>
                                <input id="rzp_currency" name="currency_code" type="text" class="form-control form-control-sm" value="{{ $razorpay?->currency_code ?? 'INR' }}" maxlength="3">
                            </div>
                            <div class="col-6 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="rzp_status" name="status" value="1" {{ ($razorpay?->status ?? 0) == 1 ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="rzp_status">{{ __('Enabled') }}</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">{{ __('Save Razorpay Gateway') }}</button>
                    </form>
                    <div id="lp-razorpay-feedback" class="small mt-2"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h4 class="card-title mb-0">{{ __('Issue New License Key') }}</h4></div>
        <div class="card-body">
            <form id="lp-issue-license-form" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label small fw-semibold" for="lic_holder">{{ __('Holder / Institution Name') }}</label>
                    <input id="lic_holder" name="holder_name" type="text" class="form-control form-control-sm" required placeholder="e.g., Delhi Public School">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold" for="lic_school">{{ __('Target School (Optional)') }}</label>
                    <select id="lic_school" name="school_id" class="form-select form-select-sm">
                        <option value="">{{ __('Global / Multi-School Master') }}</option>
                        @foreach($schools as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->name }} ({{ $sch->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold" for="lic_tier">{{ __('Tier') }}</label>
                    <select id="lic_tier" name="tier" class="form-select form-select-sm">
                        <option value="enterprise">Enterprise</option>
                        <option value="growth">Growth</option>
                        <option value="starter">Starter</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold" for="lic_expires">{{ __('Expires At') }}</label>
                    <input id="lic_expires" name="expires_at" type="date" class="form-control form-control-sm" value="{{ now()->addYear()->toDateString() }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold" for="lic_students">{{ __('Max Students') }}</label>
                    <input id="lic_students" name="max_students" type="number" class="form-control form-control-sm" value="2500" min="1">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold" for="lic_staff">{{ __('Max Staff') }}</label>
                    <input id="lic_staff" name="max_staff" type="number" class="form-control form-control-sm" value="250" min="1">
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">{{ __('Enabled Modules') }}</label>
                    <div class="d-flex flex-wrap gap-2 border rounded p-2 bg-light">
                        @foreach($modules as $mod)
                            <label class="small d-inline-flex align-items-center gap-1 mb-0">
                                <input type="checkbox" name="modules[]" value="{{ $mod->feature_name }}" checked>
                                {{ $mod->feature_name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('Generate & Issue License Key') }}</button>
                    <span id="lp-issue-feedback" class="small ms-2"></span>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    document.querySelectorAll('.lp-module-toggle').forEach(function (el) {
        el.addEventListener('change', async function () {
            var res = await fetch(el.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ enabled: el.checked })
            });
            var data = await res.json();
            if (typeof showSuccessToast === 'function' && !data.error) showSuccessToast(data.message);
        });
    });

    document.querySelectorAll('.lp-license-status').forEach(function (el) {
        el.addEventListener('change', async function () {
            var res = await fetch(el.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ status: el.value })
            });
            var data = await res.json();
            if (typeof showSuccessToast === 'function' && !data.error) showSuccessToast(data.message);
        });
    });

    var rzpForm = document.getElementById('lp-razorpay-form');
    if (rzpForm) {
        rzpForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            var payload = {
                api_key: document.getElementById('rzp_api_key').value,
                secret_key: document.getElementById('rzp_secret_key').value,
                webhook_secret_key: document.getElementById('rzp_webhook_secret').value,
                currency_code: document.getElementById('rzp_currency').value,
                status: document.getElementById('rzp_status').checked
            };
            var res = await fetch("{{ route('license-portal.razorpay.update') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            var data = await res.json();
            document.getElementById('lp-razorpay-feedback').textContent = data.message || 'Saved';
        });
    }

    var testBtn = document.getElementById('lp-test-razorpay');
    if (testBtn) {
        testBtn.addEventListener('click', async function () {
            var fb = document.getElementById('lp-razorpay-feedback');
            fb.textContent = 'Testing Razorpay API...';
            var res = await fetch("{{ route('license-portal.razorpay.test') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            });
            var data = await res.json();
            fb.textContent = data.message || 'Done';
        });
    }

    var issueForm = document.getElementById('lp-issue-license-form');
    if (issueForm) {
        issueForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            var formData = new FormData(issueForm);
            var res = await fetch("{{ route('license-portal.licenses.store') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: formData
            });
            var data = await res.json();
            document.getElementById('lp-issue-feedback').textContent = data.message + (data.data?.license_key ? ': ' + data.data.license_key : '');
            if (!data.error) setTimeout(function () { window.location.reload(); }, 900);
        });
    }
})();
</script>
@endsection
