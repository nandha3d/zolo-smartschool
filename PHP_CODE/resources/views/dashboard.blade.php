@extends('layouts.master')
@section('title')
    {{ __('dashboard') }}
@endsection
@section('content')

    <style>
        .truncateTitle {
            max-width: 100px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>

    <div class="content-wrapper">
        @if (!Auth::user()->school_id)
        <div class="zolo-page-header">
            <h1 class="zolo-heading zolo-page-title">{{ __('dashboard') }}</h1>
        </div>
        @endif
        {{-- School Dashboard --}}
        @if (Auth::user()->hasRole('School Admin') || Auth::user()->school_id)
            {{-- License expire message banner --}}
            @if (Auth::user()->hasRole('School Admin'))
                @if ($license_expire <= ($settings['current_plan_expiry_warning_days'] ?? 7) && $subscription)
                    <div class="zolo-expire-banner">
                        <span class="ms zolo-banner-icon">error</span>
                        <div class="zolo-banner-text">
                            <strong>{{ __('Your licence expires on') }} {{ date('F d, Y', strtotime($subscription->end_date)) }} — 11:59 PM.</strong>
                            <span style="color:#5B6577"> {{ __('Change your upcoming plan or remove add-ons before then. To activate or deactivate students, teachers or staff on the next plan,') }} </span>
                            <a href="{{ url('users/status') }}" style="font-weight:600">{{ __('manage user status') }}</a>.
                        </div>
                        @if ($prepiad_upcoming_plan && $prepiad_upcoming_plan->package->type == 0 && !$check_payment)
                            @if ($paymentConfiguration && $paymentConfiguration->payment_method == 'Stripe')
                                <a href="{{ url('subscriptions/pay-prepaid-upcoming-plan', $prepiad_upcoming_plan->package_id) . '/type/' . $prepiad_upcoming_plan_type . '/subscription/' . $prepiad_upcoming_plan->id }}" class="zolo-banner-btn">{{ __('Pay now') }}</a>
                            @else
                                @php $needsRazorpay = true; @endphp
                                <form action="{{ url('subscriptions/razorpay') }}" class="razorpay-form d-inline" method="POST">
                                    @csrf
                                    <input type="hidden" name="package_id" class="package_id" value="{{ $prepiad_upcoming_plan->package_id }}">
                                    <input type="hidden" name="amount" class="bill_amount" value="{{ $prepiad_upcoming_plan->charges }}">
                                    <input type="hidden" name="type" class="type" value="package">
                                    <input type="hidden" name="package_type" class="package_type" value="upcoming">
                                    <input type="hidden" name="razorpay_payment_id" class="razorpay_payment_id" value="">
                                    <input type="hidden" name="razorpay_signature" class="razorpay_signature" value="">
                                    <input type="hidden" name="razorpay_order_id" class="razorpay_order_id" value="">
                                    <input type="hidden" name="paymentTransactionId" class="paymentTransactionId" value="">
                                    <input type="hidden" name="subscription_id" class="subscription_id" value="{{ $prepiad_upcoming_plan->id }}">
                                    <input type="hidden" name="upcoming_plan_type" value="{{ $prepiad_upcoming_plan_type }}">
                                    <button type="button" id="razorpay-button" class="zolo-banner-btn border-0">{{ __('Pay now') }}</button>
                                </form>
                            @endif
                        @else
                            <a href="{{ url('subscriptions/history') }}" class="zolo-banner-btn">{{ __('Pay now') }}</a>
                        @endif
                    </div>
                @endif

                @foreach ($previous_subscriptions as $prev_sub)
                    @if ($prev_sub->status == 3)
                        <div class="alert alert-danger mb-3" role="alert">
                            {{ __('Please make the necessary payment as your license has expired on') }} <strong class="package-expire-date">{{ date('F d, Y', strtotime($prev_sub->end_date)) }}.</strong>
                        </div>
                        @break
                    @endif
                    @if ($prev_sub->status == 4)
                        <div class="alert alert-danger mb-3" role="alert">
                            {{ __('We apologize for inconvenience but your payment was not successful Please try to process the payment again') }}.
                        </div>
                        @break
                    @endif
                @endforeach
            @endif

            @include('dashboard.school')
        @endif
        {{-- End School Dashboard --}}

        {{-- Super Admin Dashboard --}}
        @if (Auth::user()->hasRole('Super Admin') || !Auth::user()->school_id)
            <div class="zolo-stat-strip">
                <div class="zolo-stat">
                    <div class="zolo-stat-label"><i class="mdi mdi-office-building"></i>{{ __('total_schools') }}</div>
                    <div class="zolo-stat-value zolo-tabular">{{ $super_admin['total_school'] }}</div>
                </div>
                <div class="zolo-stat">
                    <div class="zolo-stat-label"><i class="mdi mdi-check-circle zolo-ico-ok"></i>{{ __('active_schools') }}</div>
                    <div class="zolo-stat-value zolo-tabular">{{ $super_admin['active_schools'] }}</div>
                </div>
                <div class="zolo-stat">
                    <div class="zolo-stat-label"><i class="mdi mdi-close-circle zolo-ico-bad"></i>{{ __('inactive_schools') }}</div>
                    <div class="zolo-stat-value zolo-tabular">{{ $super_admin['inactive_schools'] }}</div>
                </div>
                <div class="zolo-stat">
                    <div class="zolo-stat-label"><i class="mdi mdi-package-variant-closed"></i>{{ __('total_packages') }}</div>
                    <div class="zolo-stat-value zolo-tabular">{{ $super_admin['total_packages'] }}</div>
                </div>
            </div>

            <div class="row">


                @if (($settings['database_root_user'] ?? 0) == 0 || ($settings['laravel_queue_setup'] ?? 0) == 0 || ($settings['wildcard_domain'] ?? 0) == 0 || ($settings['web_socket_setup'] ?? 0) == 0 || ($settings['notification_settings'] ?? 0) == 0)
                    <div class="col-md-12 grid-margin stretch-card">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title text-dark"><i class="fa fa-info-circle" aria-hidden="true"></i>
                                    {{ __('server_configuration') }} - <span
                                        class="">{{ __('required_for_full_system_functionality') }}</span></h4>
                                <div class="list-wrapper">
                                    <ul class="d-flex flex-column todo-list todo-list-custom">
                                        @foreach ($server_configuration as $key => $value)
                                            @if (($settings[$key] ?? 0) == 0)
                                                <li class="{{ $loop->index == 0 ? 'border-bottom' : '' }}">
                                                    <div class="form-check">
                                                        <label class="form-check-label">
                                                            <input class="checkbox server-configuration-checkbox" id="{{ $key }}" value="1"
                                                                type="checkbox"> {{ $value['title'] }} <i class="input-helper"></i>
                                                            <a href="{{ $value['link'] }}" target="_blank" class="">
                                                                {{ __('view_setup') }}
                                                            </a>
                                                        </label>
                                                        <p class="text-muted text-wrap">{{ $value['description'] ?? '' }}</p>
                                                    </div>
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif


                <div class="col-md-7 grid-margin stretch-card">
                    <div class="card">
                        <div class="card-body custom-card-body">
                            <div class="row">
                                <div class="col-md-9">
                                    <h4 class="card-title">
                                        {{ __('transaction') }}
                                    </h4>
                                </div>
                                <div class="col-md-3">
                                    {!! Form::selectRange('year', $start_year, date('Y'), date('Y'), [
                'class' => 'form-control form-control-sm year-filter',
            ]) !!}
                                </div>
                            </div>

                            <div id="subscriptionTransactionChart">

                            </div>

                        </div>
                    </div>
                </div>

                <div class="col-md-5 grid-margin stretch-card">
                    <div class="card">
                        <div class="card-body custom-card-body">
                            <h4 class="card-title">
                                {{ __('schools') }}
                            </h4>
                            @if ($schools->isNotEmpty())
                                <div class="v-scroll">
                                    <table class="table custom-table">
                                        <thead>
                                            <th></th>
                                            <th>{{ __('school') }}</th>
                                            <th class="text-right">{{ __('admin') }}</th>
                                        </thead>
                                        <tbody>
                                            @foreach ($schools as $school)
                                                <tr>
                                                    <td>
                                                        <img src="{{ $school->logo }}" onerror="onErrorImage(event)" class="me-2"
                                                            alt="image">
                                                    </td>
                                                    <td>{{ $school->name }}</td>
                                                    <td class="text-right">{{ $school->user->full_name }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="v-scroll text-center" style="padding-top: 50%;">
                                    <span>{{ __('no_school_added') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 grid-margin stretch-card">
                    <div class="card">
                        <div class="card-body custom-card-body">
                            <h4 class="card-title">
                                {{ __('subscription') }} {{ __('details') }}
                            </h4>
                            @if (collect($package_graph)->filter()->isNotEmpty())
                                <div id="packageChart"> </div>
                            @else
                                <div class="text-center" style="padding-top: 40%;">
                                    <span>{{ __('no_subscription_details_available') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-6 grid-margin stretch-card">
                    <div class="card">
                        <div class="card-body custom-card-body">
                            <h4 class="card-title">
                                {{ __('staff') }} {{ __('details') }}
                            </h4>
                            @if ($staffs->isNotEmpty())
                                <div class="v-scroll">
                                    <table class="table custom-table">
                                        @hasNotFeature('Staff Management')
                                        <thead>
                                            <th></th>
                                            <th>{{ __('name') }}</th>
                                            <th>{{ __('role') }}</th>
                                            <th class="text-right">{{ __('assign_schools') }}</th>
                                        </thead>
                                        {{-- @endHasNotFeature
                                        @hasFeature('Staff Management') --}}
                                        <tbody>
                                            @foreach ($staffs as $staff)
                                                <tr>
                                                    <td>
                                                        <img src="{{ $staff->image }}" onerror="onErrorImage(event)" class="me-2"
                                                            alt="image">
                                                    </td>
                                                    <td>{{ $staff->full_name }}</td>
                                                    <td>{{ $staff->roles->first()->name ?? '' }}</td>
                                                    <td>{{ $staff->school_names }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        @endHasNotFeature
                                    </table>
                                </div>
                            @else
                                <div class="v-scroll text-center" style="padding-top: 40%;">
                                    <span>{{ __('no_staff_details_available') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12 grid-margin stretch-card">
                    <div class="card">
                        <div class="card-body custom-card-body">
                            <h4 class="card-title">
                                {{ __('addon') }}
                            </h4>
                            <div id="addonChart"> </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
@section('script')

    {{-- Only contact Razorpay when its pay button is actually on the page. --}}
    @if (!empty($needsRazorpay))
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    @endif

    @if (Auth::user()->hasRole('Super Admin'))
        <script>
            $(document).ready(function () {
                $('.server-configuration-checkbox').change(function () {
                    var checkbox = $(this);
                    var value = checkbox.prop('checked') ? 1 : 0;
                    var name = checkbox.attr('id');

                    $.ajax({
                        url: "{{ route('server-configuration.update') }}",
                        type: 'POST',
                        data: {
                            name: name,
                            value: value,
                        },
                        success: function (response) {
                            showSuccessToast(response.message);
                        },
                        error: function (xhr, status, error) {
                            console.log(xhr.responseText);
                        }
                    });

                });
            });
        </script>
    @endif




    @if (!Auth::user()->school_id)
        <script>
            window.onload = setTimeout(() => {
                $('.year-filter').trigger('change');

                addon_graph(<?php    echo json_encode($addon_graph[0]); ?>, <?php    echo json_encode($addon_graph[1]); ?>);
                package_graph(<?php    echo json_encode($package_graph[0]); ?>, <?php    echo json_encode($package_graph[1]); ?>);
            }, 500);
        </script>
    @endif


    @if (Auth::user()->school_id && !Auth::user()->hasRole('Super Admin'))
        <script src="{{ asset('assets/js/school-overview.js') }}?v={{ filemtime(public_path('assets/js/school-overview.js')) }}"></script>
    @endif
@endsection