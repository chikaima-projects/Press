<?php

/*
|--------------------------------------------------------------------------
| Application Translation Lines
|--------------------------------------------------------------------------
|
| This file contains all the custom translation strings used by the application.
| These include labels, tabs, sections, button texts, and notifications for
| the Site Settings and related pages.
|
| Each key here maps to a human-readable text used in the user interface (UI).
| These strings are intended for easy translation into multiple languages.
|
*/

return [

    // Tabs
    'site_tab' => 'Site',
    'social_login_tab' => 'Social Login',
    'features_tab' => 'Features',
    'email_clients_tab' => 'Email Clients',
    'payment_gateways_tab' => 'Payment Gateways',

    // Sections
    'information_section' => 'Information',
    'logo_section' => 'Logo',
    'miscellaneous_section' => 'Miscellaneous',
    'github_section' => 'GitHub',
    'google_section' => 'Google',

    // Site Settings Labels
    'site_name' => 'Site Name',
    'site_url' => 'Site URL',
    'site_description' => 'Description',
    'site_logo' => 'Logo',
    'site_theme' => 'Theme',
    'site_timezone' => 'Timezone',
    'site_date_format' => 'Date Format',
    'site_time_format' => 'Time Format',
    'site_currency' => 'Currency',
    'site_language' => 'Language',

    // Social Login Labels
    'client_id' => 'Client ID',
    'client_secret' => 'Client Secret',
    'redirect_uri' => 'Redirect URI',

    // Feature Toggles
    'enable_member_accounts' => 'Member accounts',
    'member_accounts_helper' => 'Lets visitors sign in to a member area to manage their account and subscriptions. When off, only staff can sign in (through the admin panel), and registration and billing are unavailable.',
    'enable_analytics' => 'Website analytics',
    'analytics_helper' => 'Counts page views without cookies or personal data. Visitors who send Do Not Track or Global Privacy Control are never counted.',
    'enable_registration' => 'Enable Registration',
    'enable_social_login' => 'Enable Social Login',
    'social_login_helper' => 'A provider only appears on the login page once its client ID and client secret are saved.',
    'enable_magic_link' => 'Enable Magic Link Login',
    'modules_section' => 'Optional Modules',
    'enable_billing' => 'Enable Stripe Billing',
    'billing_toggle_helper' => 'When off, pricing and checkout are hidden. Existing subscriptions are not cancelled, subscribers can still manage them, and Stripe webhooks keep being processed.',
    'enable_blog' => 'Enable Blog',
    'enable_newsletter' => 'Enable Newsletter',
    'enable_contact_forms' => 'Enable Contact Forms',
    'enable_public_search' => 'Enable Public Search',
    'enable_dark_mode' => 'Enable Dark Mode',
    'enable_email_verification' => 'Email Verification Required',
    'enable_two_factor_auth' => 'Enable Two-Factor Authentication',
    'email_sending' => 'Enable Email Sending',
    'maintenance_mode' => 'Maintenance Mode',

    // Email Settings
    'email_client_name' => 'Email Client Name',
    'from_address' => 'From Address',

    // Mailgun
    'mailgun_domain' => 'Mailgun Domain',
    'mailgun_api_key' => 'Mailgun API Key',
    'mailgun_endpoint' => 'Mailgun Endpoint',

    // Resend
    'resend_api_key' => 'Resend API Key',

    // Postmark
    'postmark_api_key' => 'Postmark API Key',

    // Stripe
    'billing_currency_section' => 'Billing currency',
    'billing_currency_helper' => 'Plan prices are charged in this currency by every gateway. Paystack accepts NGN, GHS, KES, ZAR, XOF and USD, depending on your Paystack account.',
    'billing_currency' => 'Currency',
    'stripe_section_helper' => 'Card payments worldwide. Keys are in the Stripe dashboard under Developers > API keys.',
    'enable_stripe' => 'Accept payments with Stripe',
    'paystack_section_helper' => 'Cards, bank transfer, USSD and mobile money, mainly in Africa. Keys are in the Paystack dashboard under Settings > API Keys & Webhooks.',
    'enable_paystack' => 'Accept payments with Paystack',
    'paystack_public_key' => 'Public key',
    'paystack_secret_key' => 'Secret key',
    'webhook_url_helper' => 'Set the webhook URL in the gateway dashboard to :url',
    'stripe_public_key' => 'Stripe Public Key',
    'stripe_secret_key' => 'Stripe Secret Key',
    'stripe_webhook_secret' => 'Stripe Webhook Secret',

    // User Details
    'name' => 'Name',
    'email' => 'Email',
    'phone' => 'Phone',
    'phone_login_helper' => 'Optional. Existing accounts can still sign in with this number.',
    'must_change_password' => 'For security, choose a new password before continuing. This account still uses the default password.',
    'password_must_differ' => 'The new password must be different from your current password.',
    'password' => 'Password',
    'confirm_password' => 'Confirm Password',
    'created_at' => 'Created At',
    'updated_at' => 'Updated At',
    'id' => 'ID',
    'roles' => 'Roles',

    // Actions & Messages
    'save_changes' => 'Save Changes',
    'settings_saved' => 'Settings Saved Successfully',
    'uploading_logo' => 'Uploading Logo...',

    // Titles
    'configuration_group' => 'Configuration',
    'system_group' => 'System',
    'site_settings_title' => 'Site Settings',

    // Website
    'website_tab' => 'Website',
    'homepage_section' => 'Homepage',
    'homepage_page' => 'Homepage',
    'homepage_page_help' => 'Only published, public pages with content can be the homepage. If the page is later unpublished, the starter homepage is shown instead.',
    'homepage_starter' => 'Starter homepage',
    'blog_section' => 'Blog',
    'blog_layout' => 'Blog layout',
    'blog_layout_grid' => 'Grid of cards',
    'blog_layout_list' => 'List',
    'blog_posts_per_page' => 'Posts per page',

];
