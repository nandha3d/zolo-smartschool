<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('License Portal Sign In') }} — {{ config('app.name', 'Zolo SmartSchool') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/fonts/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/theme.generated.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/zolo-theme.css') }}">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100" style="background: var(--zolo-bg, #EEF2F6);">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">{{ __('Zolo License Portal') }}</h4>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-4">{{ __('Sign in as Platform License Administrator to manage modules, school licenses & Razorpay gateway.') }}</p>

                    @if($errors->any())
                        <div class="alert alert-danger" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success" role="status">
                            {{ session('success') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('license-portal.login.submit') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="lp_email" class="form-label fw-semibold">{{ __('Administrator Email') }}</label>
                            <input id="lp_email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus placeholder="superadmin@gmail.com">
                        </div>

                        <div class="mb-4">
                            <label for="lp_password" class="form-label fw-semibold">{{ __('Password') }}</label>
                            <input id="lp_password" type="password" name="password" class="form-control" required placeholder="••••••••">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            {{ __('Sign In to License Portal') }}
                        </button>
                    </form>

                    <div class="mt-3 text-center">
                        <a href="{{ route('login') }}" class="small">{{ __('Back to School / Staff Login') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
