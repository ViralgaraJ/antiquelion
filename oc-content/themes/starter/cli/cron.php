<?php
/**
 * Server cron entry point (ANTIQUE-15). Runs the same Osclass cron as
 * index.php?page=cron, but from PHP CLI, so the host's bot challenge cannot block it.
 *
 * cPanel cron, every minute (PHP path: see Confluence ANTIQUE -> Environments -> Monitoring):
 *   /usr/local/bin/php /home/antique1/public_html/oc-content/themes/starter/cli/cron.php >/dev/null 2>&1
 *
 * Only this run sends the monitoring heartbeat (inc.cron.php, antique_cron_heartbeat).
 * The folder is blocked from the web by cli/.htaccess; the check below is the second guard.
 */

if (php_sapi_name() !== 'cli') {
  // Non-zero exit, so a cron line that points at php-cgi (not CLI) fails loudly.
  if (!headers_sent()) { http_response_code(403); }
  echo 'Forbidden: run with PHP CLI';
  exit(1);
}

define('ABS_PATH', str_replace('\\', '/', dirname(__DIR__, 4)) . '/');
chdir(ABS_PATH);

// The time-based ("is it due?") cron of index.php?page=cron. Osclass's own CLI mode
// (php index.php -p cron -t <type>) runs only the one type given, so it is not used.
define('CLI', false);
define('__FROM_CRON__', true);
define('ANTIQUE_CRON_CLI', true);

// Osclass expects a web request; give it a harmless one.
$_SERVER += array(
  'HTTP_HOST' => 'localhost',
  'SERVER_NAME' => 'localhost',
  'SERVER_PORT' => 443,
  'HTTPS' => 'on',
  'REQUEST_METHOD' => 'GET',
  'REQUEST_URI' => '/index.php?page=cron',
  'QUERY_STRING' => 'page=cron',
  'REMOTE_ADDR' => '127.0.0.1',
  'HTTP_USER_AGENT' => 'AntiqueLion-cli-cron',
);
$_SERVER['SCRIPT_FILENAME'] = ABS_PATH . 'index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_GET = array('page' => 'cron');
$_POST = array();
$_REQUEST = $_GET;

require_once ABS_PATH . 'oc-load.php';

// Same as index.php: no cron while the site is in maintenance mode.
if (file_exists(ABS_PATH . '.maintenance')) {
  exit(0);
}

Params::setParam('page', 'cron');
require_once osc_lib_path() . 'osclass/cron.php';
exit(0);
