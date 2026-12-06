<?php

return [
    'tenant_a' => env('TEST_TENANT_DATABASE', 'zolo_test_school_a'),
    'tenant_b' => env('TEST_TENANT_DATABASE_B', 'zolo_test_school_b'),
    'super_admin_email' => env('SUPER_ADMIN_EMAIL', 'superadmin@test.local'),
    'super_admin_password' => env('SUPER_ADMIN_PASSWORD', 'TestSuperAdmin!2026'),
    'razorpay_api_key' => env('RAZORPAY_API_KEY', 'fixture-key'),
    'razorpay_secret' => env('RAZORPAY_SECRET_KEY', 'fixture-secret'),
    'razorpay_webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', 'fixture-webhook'),
];
