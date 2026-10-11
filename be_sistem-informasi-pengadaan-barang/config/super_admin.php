<?php

return [
    'temporary_password_ttl_minutes' => (int) env('SUPER_ADMIN_TEMP_PASSWORD_TTL_MINUTES', 1440),
    'login_url' => env('FRONTEND_URL', 'http://localhost:5173').'/login',
];
