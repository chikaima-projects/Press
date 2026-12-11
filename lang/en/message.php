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
    'member_accounts_helper' => 'Visitors can sign in to manage their account and subscriptions.',
    'enable_analytics' => 'Website analytics',
    'analytics_helper' => 'Counts page views without cookies. Do Not Track is respected.',
    'enable_registration' => 'Enable Registration',
    'enable_social_login' => 'Enable Social Login',
    'social_login_helper' => 'A provider shows on the login page once its keys are saved.',
    'enable_magic_link' => 'Enable Magic Link Login',
    'modules_section' => 'Optional Modules',
    'not_in_plan' => 'Not included in your plan',
    'enable_billing' => 'Enable Stripe Billing',
    'billing_toggle_helper' => 'Pricing and checkout. Existing subscriptions keep working.',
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
    'billing_currency_helper' => 'Every gateway charges plan prices in this currency.',
    'billing_currency' => 'Currency',
    'stripe_section_helper' => 'Card payments worldwide.',
    'enable_stripe' => 'Accept payments with Stripe',
    'paystack_section_helper' => 'Cards, bank transfer, USSD and mobile money, mainly in Africa.',
    'enable_paystack' => 'Accept payments with Paystack',
    'paystack_public_key' => 'Public key',
    'paystack_secret_key' => 'Secret key',
    'webhook_url_helper' => 'Webhook URL: :url',
    'blog_toggle_helper' => 'Posts, categories, tags and the blog pages.',
    'newsletter_toggle_helper' => 'Newsletter sign-up forms on the website.',
    'contact_forms_toggle_helper' => 'Contact forms on website pages.',
    'public_search_toggle_helper' => 'Lets visitors search the website.',
    'dark_mode_toggle_helper' => 'Visitors can switch the website to a dark theme.',
    'storage_tab' => 'Storage',
    'storage_uploads_section' => 'Media uploads',
    'storage_uploads_helper' => 'This server, or an Amazon S3, Cloudflare R2 or S3-compatible bucket.',
    'storage_cloud_enabled' => 'Store new uploads in the cloud bucket',
    'storage_now_cloud' => 'New uploads go to the bucket. Private files stay on this server.',
    'storage_now_server' => 'New uploads go to this server.',
    'storage_bucket_section' => 'Cloud bucket',
    'storage_bucket_helper' => 'Use an API token with read and write access to one bucket.',
    'storage_provider' => 'Provider',
    'storage_bucket' => 'Bucket name',
    'storage_r2_account' => 'Cloudflare account ID',
    'storage_r2_account_helper' => '32 characters, on the R2 overview page.',
    'storage_region' => 'Region',
    'storage_endpoint' => 'Endpoint URL',
    'storage_endpoint_helper' => 'Your provider\'s S3 API address.',
    'storage_key' => 'Access key ID',
    'storage_secret' => 'Secret access key',
    'storage_public_url' => 'Public URL',
    'storage_public_url_r2_helper' => 'The bucket\'s r2.dev address or a connected custom domain.',
    'storage_public_url_helper' => 'Optional CDN or custom domain; the bucket must allow public reads.',
    'storage_path_style' => 'Use path-style addresses',
    'storage_path_style_helper' => 'Needed by MinIO and some other services.',
    'storage_test' => 'Test connection',
    'storage_test_passed' => 'Connected: a test file was written, read and deleted.',
    'storage_test_failed' => 'The bucket could not be used',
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
    'homepage_page_help' => 'A published, public page. New sites start with the page called Home.',
    'homepage_starter' => 'No homepage',
    'blog_section' => 'Blog',
    'blog_layout' => 'Blog layout',
    'blog_layout_grid' => 'Grid of cards',
    'blog_layout_list' => 'List',
    'blog_posts_per_page' => 'Posts per page',

];
