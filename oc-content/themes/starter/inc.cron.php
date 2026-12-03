<?php
/**
 * Background jobs: auction results, offer expiry, watchlist "ending soon" emails.
 *
 * A server cron requests index.php?page=cron every minute and the jobs run there,
 * so visitors' page loads never wait for them. If no cron request has arrived for
 * ANTIQUE_CRON_FALLBACK seconds (cron not set up yet, or broken), page loads run
 * them as before so auctions still close.
 */

define('ANTIQUE_CRON_FALLBACK', 600);
define('ANTIQUE_CRON_MIN_GAP', 20);   // page=cron is public; a flood of requests runs each job at most this often

function antique_cron_request() {
  return defined('__FROM_CRON__');
}

function antique_cron_seen() {
  osc_set_preference('cron_seen', time(), 'starter_theme', 'INTEGER');
}
osc_add_hook('cron', 'antique_cron_seen', 1);

/**
 * True when job $name should run in this request. $every is its spacing on page
 * loads (fallback only); cron requests run it every time, at most every MIN_GAP.
 */
function antique_job_due($name, $every) {
  $key = 'job_' . $name;
  $since = time() - (int)osc_get_preference($key, 'starter_theme');
  if (antique_cron_request()) {
    if ($since < ANTIQUE_CRON_MIN_GAP) { return false; }
  } else {
    if (time() - (int)osc_get_preference('cron_seen', 'starter_theme') < ANTIQUE_CRON_FALLBACK || $since < $every) { return false; }
  }
  osc_set_preference($key, time(), 'starter_theme', 'INTEGER');
  return true;
}

/* ---------- Heartbeat: tells an outside monitor the server cron is running ---------- */

/** The heartbeat URL if it is a plain https address, else ''. */
function antique_heartbeat_url_ok($url) {
  $url = trim((string)$url);
  if ($url === '' || strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)) { return ''; }
  $parts = parse_url($url);
  if (!isset($parts['scheme'], $parts['host']) || strtolower($parts['scheme']) !== 'https' || isset($parts['user']) || isset($parts['pass'])) { return ''; }
  return $url;
}

function antique_heartbeat_url() {
  return antique_heartbeat_url_ok(osc_get_preference('cron_heartbeat_url', 'starter_theme'));
}

/** True when the cron run started by cli/cron.php (the real server cron) is in progress. */
function antique_cron_cli() {
  return defined('ANTIQUE_CRON_CLI') && PHP_SAPI === 'cli';
}

/**
 * Should this cron run ping the monitor? Only the CLI cron counts: index.php?page=cron is
 * public, and Osclass auto_cron requests it on page loads, so pings from there would keep
 * the monitor green while the server cron is dead. At most once per 60 s.
 */
function antique_heartbeat_due($from_cli, $last_ping, $now) {
  if (!$from_cli) { return false; }
  $since = (int)$now - (int)$last_ping;
  return $since >= 60 || $since < 0;
}

/**
 * Runs last on every CLI cron run, so a job that dies before it means no ping
 * and the monitor alerts. Short timeouts: the monitor being slow must not hold the jobs.
 */
function antique_cron_heartbeat() {
  $url = antique_heartbeat_url();
  if ($url === '' || !function_exists('curl_init')) { return; }
  $now = time();
  if (!antique_heartbeat_due(antique_cron_cli(), (int)osc_get_preference('cron_heartbeat_sent', 'starter_theme'), $now)) { return; }
  osc_set_preference('cron_heartbeat_sent', $now, 'starter_theme', 'INTEGER');
  $ch = curl_init($url);
  curl_setopt_array($ch, array(
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 5,
    CURLOPT_USERAGENT => 'AntiqueLion-cron'
  ));
  curl_exec($ch);
  $ok = curl_errno($ch) === 0 && (int)curl_getinfo($ch, CURLINFO_HTTP_CODE) < 400;
  curl_close($ch);
  osc_set_preference('cron_heartbeat_' . ($ok ? 'ok' : 'fail'), time(), 'starter_theme', 'INTEGER');
}
// Osclass runs hook priorities 0-10 only (Plugins::runHook), so 10 = last; the other cron jobs use 1 or the default 5.
osc_add_hook('cron', 'antique_cron_heartbeat', 10);
