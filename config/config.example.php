<?php
/**
 * Configuration template. Copy to config/config.php during installation.
 * Live secrets (DB password, AI provider key, SMTP password) must NEVER be
 * committed. config/config.php is excluded via .gitignore.
 */
return [
    'app' => [
        'name'        => getenv('APP_NAME') ?: 'ResumeForge',
        'tagline'     => 'Build an ATS-friendly resume in minutes',
        'env'         => getenv('APP_ENV') ?: 'production', // local | testing | production
        'debug'       => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
        'base_url'    => getenv('APP_URL') ?: '',          // e.g. https://example.com (no trailing slash)
        'locale'      => getenv('APP_LOCALE') ?: 'en_US',
        'timezone'    => getenv('APP_TIMEZONE') ?: 'UTC',
        'brand_color' => getenv('BRAND_COLOR') ?: '#1d4ed8',
        'support_email' => getenv('SUPPORT_EMAIL') ?: 'support@example.com',
        'currency'    => getenv('APP_CURRENCY') ?: 'INR',
    ],

    'db' => [
        'driver'  => 'mysql',
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int)(getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'resume_builder',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name'     => 'RESUMEFORGE_SESS',
        'lifetime' => 1800, // seconds; idle expiry
        'secure'   => filter_var(getenv('SESSION_SECURE') ?: 'false', FILTER_VALIDATE_BOOL), // true behind HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ],

    'security' => [
        'login_max_attempts'   => 8,
        'login_window_seconds' => 300,
        'reset_max_attempts'    => 5,
        'reset_window_seconds' => 600,
        'reset_token_ttl'      => 3600,
        'share_token_ttl_days' => 30, // default expiry; 0 = no expiry
        'min_password_length'  => 10,
    ],

    'mail' => [
        'transport' => getenv('MAIL_TRANSPORT') ?: 'log', // log | smtp
        'log_path'  => dirname(__DIR__) . '/storage/logs/mail.log',
        'from'      => getenv('MAIL_FROM') ?: 'no-reply@example.com',
        'from_name' => 'ResumeForge',
        'smtp'      => [
            'host' => getenv('SMTP_HOST') ?: '',
            'port' => (int)(getenv('SMTP_PORT') ?: 587),
            'user' => getenv('SMTP_USER') ?: '',
            'pass' => getenv('SMTP_PASS') ?: '',
            'tls'  => true,
        ],
    ],

    // Optional external AI text provider (OpenAI-compatible Chat Completions API).
    // Leave api_key empty to run the fully local suggestion engine (source=local).
    'ai' => [
        'provider' => getenv('AI_PROVIDER') ?: 'local', // local | openai_compatible
        'base_url' => getenv('AI_BASE_URL') ?: '',
        'model'    => getenv('AI_MODEL') ?: '',
        'api_key'  => getenv('AI_API_KEY') ?: '',
        'timeout'  => 15,
        'max_chars' => 1200,
    ],

    'uploads' => [
        'dir'        => dirname(__DIR__) . '/storage/private/uploads',
        'max_bytes'  => 512 * 1024,
        'mime_allow' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'plans' => [
        'free' => [
            'name' => 'Free',
            'price_monthly' => '0.00',
            'currency' => 'INR',
            'limits' => [
                'max_resumes'          => 3,
                'suggestions_per_month' => 15,
                'layouts'              => ['one_column'],
                'cover_letters'        => false,
                'max_share_links'      => 1,
                'versions_kept'        => 10,
            ],
            'features' => ['ATS one-column template', 'Local wording suggestions', 'Print / PDF via browser', '1 share link'],
        ],
        'pro' => [
            'name' => 'Pro',
            'price_monthly' => '9.00',
            'currency' => 'INR',
            'limits' => [
                'max_resumes'          => 100000,
                'suggestions_per_month' => 500,
                'layouts'              => ['one_column', 'classic', 'modern'],
                'cover_letters'        => true,
                'max_share_links'      => 10,
                'versions_kept'        => 1000,
            ],
            'features' => ['All premium layouts', 'Cover letter generator', 'Unlimited resumes', '10 share links', 'Priority support'],
        ],
    ],
];
