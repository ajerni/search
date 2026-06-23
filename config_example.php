<?php

return [
    'supabase_url' => getenv('SUPABASE_URL') ?: 'https://supabas.yourhost.com',
    'supabase_key' => getenv('SUPABASE_KEY') ?: 'your-supabase-key',
    'webhook_url' => 'https://webhooks.yourhost.com/api/webhooks/production/your-task-id?mode=sync',
    'webhook_secret' => 'your-secret-key-here',
    'site_password' => getenv('SITE_PASSWORD') ?: 'your-password-here',
];
