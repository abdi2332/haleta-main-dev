<?php

define('MODULE_MIGRATION_TRACKING_TABLE', 'module_migrations');

/** Relational Data deletion dependency tracking and actions */
define('MODULE_DATABASE_RELATION_DEPENDENCY_CACHE_KEY', 'module.dependencies');
define('MODULE_DATABASE_RELATION_DEPENDENCY_CACHE_TIME', 1); # In seconds
define('RESTRICT_DELETE', 'restrict');
define('DELETE_ALL_RELATED_DATA', 'cascade');
define('NULLIFY_RELATED_DATA', 'set_null');
define('SET_SPECIFIC_VALUE', 'set_value');
define('USE_CUSTOM_METHOD', 'custom');

/** Sentry Related */
define('SENTRY_ENABLED', false);
define('SENTRY_DSN', 'http://8aac3714fd65abb1cd7988caab77f141@196.188.247.61:9000/3');

define('DEVELOPMENT_NOTIFICATION_SERVER', 'http://196.188.247.38');

/** Redis related */
define('CAN_USE_REDIS', false); # make sure you have installed redis on your machine
define('USE_HORIZON_FOR_QUEUE', false); # enable this when you are sure you have installed redis on your machine.

define('CORE_MODULE_CODE', 'UserMgmt-0001');

define('USER_USER_NAME_PREFIX', 'USR');
define('USER_USER_NAME_LENGTH', '10');

define('DEFAULT_USER_PASSWORD', 'haletaPwd');

/**
 * Scope We are going to use in
 * the permission and roles
 * Root (1), Business Group (2), Organization (3),
 * Branch (4), BranchShop (5)
 */
define('SCOPE_ROOT', 1);
define('SCOPE_BUSINESS_GROUP', 2);
define('SCOPE_ORGANIZATION', 3);
define('SCOPE_BRANCH', 4);
define('SCOPE_BRANCH_SHOP', 5);
define('SCOPES', [SCOPE_ROOT, SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION, SCOPE_BRANCH, SCOPE_BRANCH_SHOP]);

/** Gender Keys */
define('MALE', 1);
define('FEMALE', 2);
define('GENDERS', [MALE, FEMALE]);

/** Active and Inactive status keys */
define('STATE_ACTIVE', 1);
define('STATE_INACTIVE', 0);
define('STATES', [STATE_ACTIVE, STATE_INACTIVE]);

define('USER_STATE_SUSPENDED', 2);
define('USER_STATE_ACTIVE', 1);
define('USER_STATE_INACTIVE', 0);
define('USER_STATE_TERMINATED', 3);
define('USER_STATES', [USER_STATE_ACTIVE, USER_STATE_INACTIVE, USER_STATE_SUSPENDED, USER_STATE_TERMINATED]);

define('LOGIN_LOCK_TIMEOUT', 600); // Login Lock Timeout in Seconds
define('MAXIMUM_LOGIN_ATTEMPT', 5); // Maximum Login Attempt

define('API_GUARD', 'api'); // The passport api guard
define('API_GUARD_MIDDLEWARE', 'auth:api');

/** Token Expiration Times */
define('ACCESS_TOKEN_EXPIRE_DAYS', 1);   // 1 day
define('REFRESH_TOKEN_EXPIRE_DAYS', 7);  // 7 days

/** Storage Locations */
define('DEFAULT_STORAGE', 'public');
define('USER_PHOTO_LOCATION', '/user-photo');
define('CURRENCY_ICON_LOCATION', '/currency-icon');
define('COUNTRY_FLAG_LOCATION', '/country-flag');

/** PermissionGroup constants */
define('PERMISSION_GROUP_DEFAULT_LEVEL', 1);
define('PERMISSION_GROUP_NON_CHILD_PARENT', 0);
define('PERMISSION_GROUP_SUB_LEVEL', 2);

/** Permission Group Codes */
define('PERMISSION_GROUP_SYSTEM_MANAGEMENT', 'system_management');
define('PERMISSION_GROUP_USER_MANAGEMENT', 'user_management');
define('PERMISSION_GROUP_ROLE_PERMISSION_MANAGEMENT', 'role_permission_management');
define('PERMISSION_GROUP_MODULE_MANAGEMENT', 'module_management');
define('PERMISSION_GROUP_GEOGRAPHIC_MANAGEMENT', 'geographic_management');

define('DEFAULT_PER_PAGE', 50);
define('PER_PAGE_KEY', 'limit');
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DATE_FORMAT_VALIDATION_KEY', 'date_format:' . DATE_FORMAT);

define('TEXT_BLANK', '-');

/** Calendar system preferences */
define('CALENDAR_SYSTEM_GREGORIAN', 1);
define('CALENDAR_SYSTEM_ETHIOPIAN', 2);

define('CALENDAR_SYSTEMS', [
    CALENDAR_SYSTEM_GREGORIAN => 'calendarSystemGregorian',
    CALENDAR_SYSTEM_ETHIOPIAN => 'calendarSystemEthiopian',
]);

define('DEFAULT_CALENDAR_SYSTEM', CALENDAR_SYSTEM_ETHIOPIAN);

define('CALENDAR_CACHE_TIMEOUT', 10); # in seconds

/** Boolean Constants */
define('BOOLEAN_TRUE', 1);
define('BOOLEAN_FALSE', 0);

/** Region Types */
define('TYPE_REGION', 1);
define('TYPE_CITY_ADMIN', 2);

/** Zone Types */
define('TYPE_ZONE', 1);
define('TYPE_CITY', 2);

/** Woreda Types */
define('TYPE_WOREDA', 1);
define('TYPE_SUBCITY', 2);

define('TYPE_KEBELE', 1);

define('ROLE_PERMISSION_UNIQUE_COLUMN', ['role_id', 'permission_id', 'not_deleted']);
define('WOREDA_PIVOT_UNIQUE_COLUMN', ['woreda_history_id', 'zone_history_id', 'region_history_id']);

define('USER_ROLE_UNIQUE_KEY', 'user_role_unique');
define('USER_ROLE_UNIQUE_COLUMN', ['user_id', 'role_id', 'scope_type', 'no_scope_id', 'not_deleted']);
define('USER_ROLE_BINDING_DESCENDANT_UNIQUE_COLUMN', ['user_role_binding_id', 'scope', 'scope_id', 'not_deleted']);

define('USER_PERMISSION_UNIQUE_KEY', 'user_permission_unique');
define('USER_PERMISSION_UNIQUE_COLUMN', ['user_id', 'permission_id', 'scope_type', 'no_scope_id', 'not_deleted']);
define('USER_PERMISSION_OVERRIDE_DESCENDANT_UNIQUE_COLUMN', ['user_permission_override_id', 'scope', 'scope_id', 'not_deleted']);

/**
 * Validation Related
 */
define('NATIONAL_ID_IS_GLOBALLY_MANDATORY', false);
define('MAXIMUM_PHOTO_UPLOAD_SIZE', 2); // in MB
define('NATIONAL_ID_LENGTH', 16);
define('MIN_NAME_LENGTH', 2);
define('MAX_NAME_LENGTH', 50);
define('MAX_LONG_NAME_LENGTH', 100);
define('MIN_DESCRIPTION_LENGTH', 10);
define('MAX_DESCRIPTION_LENGTH', 1000);
define('MAX_EMAIL_LENGTH', 50);
define('MAX_PHONE_LENGTH', 20);
define('MAX_CODE_LENGTH', 5);
define('MAX_REGION_ZONE_WOREDA_CODE_LENGTH', 10);
define('ALLOWED_EMAIL_DOMAINS', [
    '@gmail.com',
    '@yahoo.com',
    '@qelemmeda.et',
    '@qelemmeda.com',
    '@qelemmeda.test',
]);

define('MAX_EXCEL_SIZE', '2048');

/** Localized Model attribute suffix */
define('LOCALIZED_SUFFIX', '_localized');
define('LOCALIZED_SUFFIX_WITH_DEFAULT', '__localized');

/** Document Extensions */
define('PDF', 1);
define('EXCEL', 2);
define('CSV', 3);
define('TXT', 4);
define('DOC', 5);
define('DOCX', 6);
define('XLS', 7);
define('XLSX', 8);
define('PPT', 9);
define('PPTX', 10);
define('ZIP', 11);
define('RAR', 12);
define('PDF_EXT', 13);
define('SVG', 14);
define('PNG', 15);
define('JPG', 16);
define('JPEG', 17);
define('GIF', 18);
define('BMP', 19);
define('MP3', 20);
define('MP4', 21);
define('AVI', 22);
define('MKV', 23);
define('MD', 24);
define('EXTENSIONS', [PDF, EXCEL, CSV, TXT, DOC, DOCX, XLS, XLSX, PPT, PPTX, ZIP, RAR, PDF_EXT, SVG, PNG, JPG, JPEG, GIF, BMP, MP3, MP4, AVI, MKV, MD]);
define('DOCUMENT_EXTENSIONS', [
    PDF => 'pdf',
    EXCEL => 'excel',
    CSV => 'csv',
    TXT => 'txt',
    DOC => 'doc',
    DOCX => 'docx',
    XLS => 'xls',
    XLSX => 'xlsx',
    PPT => 'ppt',
    PPTX => 'pptx',
    ZIP => 'zip',
    RAR => 'rar',
    PDF_EXT => 'pdf',
    SVG => 'svg',
    PNG => 'png',
    JPG => 'jpg',
    JPEG => 'jpeg',
    GIF => 'gif',
    BMP => 'bmp',
    MP3 => 'mp3',
    MP4 => 'mp4',
    AVI => 'avi',
    MKV => 'mkv',
    MD => 'md',
]);

/** Currency Constants */
define('CURRENCY_ETB', 'ETB');
define('CURRENCY_USD', 'USD');
define('CURRENCY_EUR', 'EUR');
define('CURRENCY_GBP', 'GBP');
define('CURRENCY_JPY', 'JPY');
define('CURRENCY_CAD', 'CAD');
define('CURRENCY_AUD', 'AUD');
define('CURRENCY_CHF', 'CHF');
define('CURRENCY_CNY', 'CNY');
define('CURRENCY_INR', 'INR');
define('CURRENCY_ZAR', 'ZAR');
define('CURRENCY_KES', 'KES');

/** Notification Types - Shared across all modules */
define('NOTIFICATION_TYPE_SMS', 1);
define('NOTIFICATION_TYPE_EMAIL', 2);
define('NOTIFICATION_TYPE_IN_APP', 3);
define('NOTIFICATION_TYPE_PUSH', 4);

define('NOTIFICATION_TYPES', [
    NOTIFICATION_TYPE_SMS => 'sms',
    NOTIFICATION_TYPE_EMAIL => 'email',
    NOTIFICATION_TYPE_IN_APP => 'in_app',
    NOTIFICATION_TYPE_PUSH => 'push',
]);

/** Notification Statuses - Shared across all modules */
define('NOTIFICATION_STATUS_PENDING', 1);
define('NOTIFICATION_STATUS_SENT', 2);
define('NOTIFICATION_STATUS_FAILED', 3);
define('NOTIFICATION_STATUS_READ', 4);

define('NOTIFICATION_STATUSES', [
    NOTIFICATION_STATUS_PENDING => 'pending',
    NOTIFICATION_STATUS_SENT => 'sent',
    NOTIFICATION_STATUS_FAILED => 'failed',
    NOTIFICATION_STATUS_READ => 'read',
]);

/** Queue Names - Shared across all modules */
define('QUEUE_HIGH_PRIORITY', 'high');
define('QUEUE_DEFAULT', 'default');
define('QUEUE_LOW_PRIORITY', 'low');

// Functional queues
define('QUEUE_NOTIFICATIONS', 'notifications');
define('QUEUE_EMAILS', 'emails');
define('QUEUE_SMS', 'sms');

/** Queue Connection Types */
define('QUEUE_CONNECTION_SYNC', 'sync');
define('QUEUE_CONNECTION_DATABASE', 'database');
define('QUEUE_CONNECTION_REDIS', 'redis');

define('RICH_TEXT_MIN_LENGTH', 5);
define('RICH_TEXT_MAX_LENGTH', 3000);

define('GENERAL_FILE_MAX_SIZE', 2048);

define('DROP_DOWN_LIMIT', 8);

define('SEND_RANDOM_PASSWORD', false);
define('PASSWORD_LENGTH', 8);

define('DEFAULT_SCOPE_KEY', 'scope_type');
define('DEFAULT_PERMISSION_KEY', 'permissions');