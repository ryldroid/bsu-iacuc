<?php
// ===== LOAD .ENV =====
require_once __DIR__ . '/env_loader.php';

EnvLoader::load();

// ===== LOCAL vs PRODUCTION SETTINGS =====
$isLocal = ($_SERVER['SERVER_NAME'] == 'localhost');

if ($isLocal) {
  define('ROOT', EnvLoader::get('LOCAL_ROOT', 'http://localhost/bsu-iacuc/portal'));
  define('DBNAME', EnvLoader::get('LOCAL_DBNAME', 'bsu_iacuc'));
  define('DBSERVER', EnvLoader::get('LOCAL_DBSERVER', 'localhost'));
  define('DBUSER', EnvLoader::get('LOCAL_DBUSER', 'root'));
  define('DBPASS', EnvLoader::get('LOCAL_DBPASS', ''));
} else {
  define('ROOT', EnvLoader::get('PROD_ROOT', 'https://iacuc.infinityfree.me/portal'));
  define('DBNAME', EnvLoader::get('PROD_DBNAME'));
  define('DBSERVER', EnvLoader::get('PROD_DBSERVER'));
  define('DBUSER', EnvLoader::get('PROD_DBUSER'));
  define('DBPASS', EnvLoader::get('PROD_DBPASS'));
}

// ===== APP CONSTANTS & PATHS =====
define('DATE_FORMAT', 'M j, Y');
define('DATE_FORMAT_SHORT', 'M j');
define('MONTH_FORMAT', 'M Y');
define('DATETIME_FORMAT', "M j, Y \xC2\xB7 g:i A");
define('ANNOUNCEMENT_NEW_DAYS', 7);
define('CCARD_MAP_LINK', 'https://www.google.com/maps/place/Cordillera+Center+for+Animal+Research+and+Development+(CCARD)/data=!4m2!3m1!1s0x0:0x9476daa5c618d17b');
define('VIEWSPATH', dirname(__DIR__) . '/views/');
define('CSSPATH', ROOT . '/assets/css');
define('JSPATH', ROOT . '/assets/js');
define('IMGPATH', ROOT . '/assets/images');

// ===== PAGE NAMES (nav, page titles, guides, emails, messages: rename here only) =====
define('RESEARCHER_HOME_LABEL', 'My Submissions');
define('PERSONNEL_HOME_LABEL', 'Protocol Inbox');

// ===== TRUSTED PROXIES =====
final class TrustedProxies
{
  public static array $ips = [];
}

TrustedProxies::$ips = array_filter(array_map(
  'trim',
  explode(',', EnvLoader::get('TRUSTED_PROXIES', ''))
));

// ===== SHORT DATE: "today", "Nov 24", or "Nov 24, 2025" when it is not this year =====
function format_short_date(string|int|null $value): string
{
  $timestamp = is_int($value) ? $value : strtotime((string) $value);
  if (!$timestamp) {
    return '';
  }
  if (date('Y-m-d', $timestamp) === date('Y-m-d')) {
    return 'today';
  }
  return date(date('Y', $timestamp) === date('Y') ? DATE_FORMAT_SHORT : DATE_FORMAT, $timestamp);
}

function format_short_date_on(string|int|null $value): string
{
  $date = format_short_date($value);
  return $date === 'today' || $date === '' ? $date : 'on ' . $date;
}

// ===== ASSET HELPERS =====
define('ASSETS_FS_PATH', dirname(__DIR__, 2) . '/portal/assets');

function asset_css(string $file): string
{
  $path = ASSETS_FS_PATH . '/css/' . $file;
  clearstatcache(true, $path);
  $v = @filemtime($path);
  return CSSPATH . '/' . $file . ($v ? '?v=' . $v : '');
}

function asset_js(string $file): string
{
  $path = ASSETS_FS_PATH . '/js/' . $file;
  clearstatcache(true, $path);
  $v = @filemtime($path);
  return JSPATH . '/' . $file . ($v ? '?v=' . $v : '');
}

// ===== CONFIRM MESSAGE HELPERS =====
function confirm_bold(string $text, int $maxLength = 60): string
{
  $clean = trim(str_replace('*', '', $text));
  if ($clean === '') return '';
  if (mb_strlen($clean) > $maxLength) $clean = rtrim(mb_substr($clean, 0, $maxLength)) . '…';
  return '**' . $clean . '**';
}

// ===== LINK HELPERS =====
function gmail_compose_url(string $email): string
{
  return 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($email);
}

// Opens Gmail in a new tab; footer.php swaps in data-mailto on touch screens so their own mail app opens
function email_link_attributes(string $email): string
{
  return 'href="' . htmlspecialchars(gmail_compose_url($email), ENT_QUOTES) . '" data-mailto="mailto:' . htmlspecialchars($email, ENT_QUOTES) . '" target="_blank" rel="noopener noreferrer"';
}

// ===== ROUND LABEL HELPER =====
function submission_round_label(int $versionNumber): string
{
  return $versionNumber <= 1 ? 'Original submission' : 'Revision ' . ($versionNumber - 1);
}

// ===== STATUS ICON HELPER =====
function statusIconSvg(string $iconId, int $size = 14): string
{
  return '<svg class="status-icon-svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
    . '<use href="#' . htmlspecialchars($iconId, ENT_QUOTES, 'UTF-8') . '" />'
    . '</svg>';
}

// ===== MAIL SETTINGS =====
define('MAIL_HOST', EnvLoader::get('MAIL_HOST'));
define('MAIL_PORT', EnvLoader::get('MAIL_PORT', 587));
define('MAIL_USERNAME', EnvLoader::get('MAIL_USERNAME'));
define('MAIL_PASSWORD', EnvLoader::get('MAIL_PASSWORD'));
define('MAIL_FROM', EnvLoader::get('MAIL_FROM'));
define('MAIL_FROMNAME', EnvLoader::get('MAIL_FROMNAME'));

define('MAIL_FROM_SECURITY', EnvLoader::get('MAIL_FROM_SECURITY', MAIL_FROM));
define('MAIL_FROMNAME_SECURITY', EnvLoader::get('MAIL_FROMNAME_SECURITY', MAIL_FROMNAME));

// ===== BREVO SETTINGS =====
define('BREVO_API_KEY', EnvLoader::get('BREVO_API_KEY'));
define('BREVO_WEBHOOK_SECRET', EnvLoader::get('BREVO_WEBHOOK_SECRET', ''));

// ===== BACKUP SETTINGS =====
define('BACKUP_CRON_SECRET', EnvLoader::get('BACKUP_CRON_SECRET', ''));

// ===== OFFLINE SETTINGS =====
define('OFFLINE_SAVE_PROTOCOLS', 40);

// ===== CLEARANCE EXPIRY SETTINGS =====
define('EXPIRY_CRON_SECRET', EnvLoader::get('EXPIRY_CRON_SECRET', ''));

// ===== CLOUDCONVERT SETTINGS =====
define('CLOUDCONVERT_API_KEY', EnvLoader::get('CLOUDCONVERT_API_KEY', ''));

// ===== CAPTCHA SETTINGS =====
define('TURNSTILE_SITE_KEY', $isLocal ? '1x00000000000000000000AA' : EnvLoader::get('TURNSTILE_SITE_KEY', ''));
define('TURNSTILE_SECRET_KEY', $isLocal ? '1x0000000000000000000000000000000AA' : EnvLoader::get('TURNSTILE_SECRET_KEY', ''));

// ===== PUSH SETTINGS (PUSHER) =====
define('PUSHER_APP_ID', EnvLoader::get('PUSHER_APP_ID', ''));
define('PUSHER_KEY', EnvLoader::get('PUSHER_KEY', ''));
define('PUSHER_SECRET', EnvLoader::get('PUSHER_SECRET', ''));
define('PUSHER_CLUSTER', EnvLoader::get('PUSHER_CLUSTER', 'ap1'));

// ===== REQUIRED SETTINGS CHECK =====
if (!$isLocal) {
  $required = [
    'PROD_DBNAME',
    'PROD_DBSERVER',
    'PROD_DBUSER',
    'PROD_DBPASS',
    'MAIL_PASSWORD'
  ];

  foreach ($required as $req) {
    if (!EnvLoader::get($req)) {
      error_log("Missing required env: $req");
      die("Configuration error. Please contact administrator.");
    }
  }
}
