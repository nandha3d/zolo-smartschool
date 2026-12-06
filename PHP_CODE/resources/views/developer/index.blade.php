@extends('layouts.master')

@section('title')
    {{ __('Developer Control Plane') }}
@endsection

@section('content')
<div class="content-wrapper">
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="page-title">{{ __('Developer Control Plane') }}</h3>
            <p class="text-muted mb-0">{{ __('Razorpay Plan Builder, GST Invoices, Entitlements, Webhooks, Audit Logs & Tenant Ops') }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('developer.invoices.gstr1') }}" class="btn btn-outline-primary btn-sm">
                {{ __('Export GSTR-1 CSV') }}
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('MRR (INR)') }}</div>
                <div class="h4 mb-0 zolo-tabular">₹{{ number_format($stats['mrr_inr'], 2) }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Active Subscriptions') }}</div>
                <div class="h4 mb-0 zolo-tabular">{{ $stats['active_subscriptions'] }} / {{ $stats['total_schools'] }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Pending UTRs / Failed Webhooks') }}</div>
                <div class="h4 mb-0 zolo-tabular">{{ $stats['pending_utrs'] }} / {{ $stats['failed_webhooks'] }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Open B2B Tickets') }}</div>
                <div class="h4 mb-0 zolo-tabular">{{ $stats['open_tickets'] }}</div>
            </div></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h4 class="card-title mb-0">{{ __('Razorpay Plan Builder (INR + 18% GST SAC 998314)') }}</h4></div>
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Model / Period') }}</th>
                        <th>{{ __('Base (INR)') }}</th>
                        <th>{{ __('Razorpay Plan ID') }}</th>
                        <th>{{ __('Caps (Students/Staff)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $plan)
                        <tr>
                            <td><code>{{ $plan->code }}</code></td>
                            <td>{{ $plan->name }}</td>
                            <td>{{ $plan->billing_model }} / {{ $plan->period }}</td>
                            <td class="zolo-tabular">₹{{ number_format($plan->base_amount_paise / 100, 2) }}</td>
                            <td>{{ $plan->razorpay_plan_id ?: __('Not synced') }}</td>
                            <td class="zolo-tabular">{{ $plan->max_students }} / {{ $plan->max_staff }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">{{ __('No billing plans configured yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title mb-0">{{ __('Recent Webhook Events') }}</h4></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>{{ __('Gateway') }}</th><th>{{ __('Event') }}</th><th>{{ __('Status') }}</th><th>{{ __('Sig') }}</th></tr></thead>
                        <tbody>
                            @forelse($recentWebhooks as $wh)
                                <tr>
                                    <td>{{ $wh->gateway }}</td>
                                    <td><code>{{ $wh->event_type }}</code></td>
                                    <td>{{ $wh->status }}</td>
                                    <td>{{ $wh->signature_valid ? __('Valid') : __('Invalid') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('No webhooks logged yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title mb-0">{{ __('Immutable SaaS Audit Log') }}</h4></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>{{ __('Action') }}</th><th>{{ __('Role') }}</th><th>{{ __('School') }}</th><th>{{ __('When') }}</th></tr></thead>
                        <tbody>
                            @forelse($recentAudits as $log)
                                <tr>
                                    <td><code>{{ $log->action }}</code></td>
                                    <td>{{ $log->actor_role }}</td>
                                    <td class="zolo-tabular">{{ $log->school_id ?: '-' }}</td>
                                    <td>{{ $log->created_at?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('No audit entries yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
