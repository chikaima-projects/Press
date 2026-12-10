<?php

namespace App\Services\Portability;

use App\Services\Analytics\AnalyticsIntegrations;
use App\Services\Website\Homepage;

/**
 * The Press by C export format, version 1: a zip archive holding
 *
 * - manifest.json: format name, version, when and from what it was made;
 * - content.json: pages, posts, categories, tags, reusable sections,
 *   forms, theme presets, the design, public settings, media details and
 *   comments on posts (name, text and date only; optional, so exports made
 *   before comments existed still import);
 * - media/{id}.{ext}: the media files, when they were included.
 *
 * It is a copy of website content, not a backup of the application:
 * accounts, passwords, API keys, payment settings, form submissions,
 * commenters' email and IP addresses,
 * newsletter subscribers, billing records and revision history are never
 * part of it. Back up the database and storage for those.
 */
final class ExportFormat
{
    public const FORMAT = 'press-by-c-export';

    public const LEGACY_FORMAT = 'cpress-export';

    public const VERSION = 1;

    public const MANIFEST = 'manifest.json';

    public const CONTENT = 'content.json';

    /** The only entries an archive may contain. */
    public const ENTRY_PATTERN = '#^(manifest\.json|content\.json|media/[1-9][0-9]{0,9}\.[a-z0-9]{1,5})$#';

    public const MAX_ENTRIES = 5002;

    public const MAX_JSON_BYTES = 64 * 1024 * 1024;

    /** Unpacked size of everything together. */
    public const MAX_TOTAL_BYTES = 2048 * 1024 * 1024;

    /** A file that unpacks to more than this many times its packed size is refused. */
    public const MAX_COMPRESSION_RATIO = 200;

    /**
     * Public website settings that travel with an export. Anything not
     * listed (credentials, payment, mail, storage, analytics IDs and other
     * per-server settings) stays behind.
     */
    public const SETTINGS = [
        'site.name',
        'site.description',
        'site.timezone',
        'site.language',
        Homepage::SETTING,
        'features.blog',
        'features.newsletter',
        'features.contact_forms',
        'features.comments',
        'features.public_search',
        'features.dark_mode',
        AnalyticsIntegrations::CONSENT_REQUIRED,
        AnalyticsIntegrations::BANNER_TEXT,
        AnalyticsIntegrations::POLICY_PAGE,
        AnalyticsIntegrations::COOKIE_PAGE,
    ];

    /** Settings that hold "true" or "false". */
    public const BOOLEAN_SETTINGS = [
        'features.blog',
        'features.newsletter',
        'features.contact_forms',
        'features.comments',
        'features.public_search',
        'features.dark_mode',
        AnalyticsIntegrations::CONSENT_REQUIRED,
    ];

    /** Settings that hold a page ID. */
    public const PAGE_SETTINGS = [Homepage::SETTING, AnalyticsIntegrations::POLICY_PAGE, AnalyticsIntegrations::COOKIE_PAGE];

    /**
     * Keys inside content that hold an ID, and what kind of record it is.
     * Imports map each to the matching new record.
     */
    public const REFERENCE_KEYS = [
        'media_id' => 'media',
        'image_id' => 'media',
        'featured_image_id' => 'media',
        'og_image_id' => 'media',
        'form_id' => 'form',
        'category_id' => 'category',
        'category_ids' => 'category',
        'tag_ids' => 'tag',
        'post_ids' => 'post',
        'section_id' => 'section',
        'plan_ids' => 'plan',
    ];

    /** Form columns copied as they are. Notification addresses stay behind. */
    public const FORM_FIELDS = ['name', 'kind', 'fields', 'submit_label', 'success_message', 'is_enabled', 'use_captcha', 'retention_days'];
}
