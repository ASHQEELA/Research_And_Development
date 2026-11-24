<?php
require_once __DIR__ . '/../includes/env.php';
rdi_env_load(__DIR__ . '/../.env');

/*
 * Prefer the RDI_* names used by this project, but keep compatibility with
 * common DB_* names that may already exist in older/local .env files.
 * Credentials remain environment-only; nothing sensitive is hard-coded here.
 */
if (!function_exists('rdi_db_env_first')) {
  function rdi_db_env_first($keys, $default = null) {
    foreach ($keys as $key) {
      $value = rdi_env($key, null);
      if ($value !== null && $value !== '') return $value;
    }
    return $default;
  }
}

return array(
  'host' => rdi_db_env_first(array('RDI_DB_HOST','DB_HOST')),
  'port' => rdi_db_env_first(array('RDI_DB_PORT','DB_PORT'), '3306'),
  'name' => rdi_db_env_first(array('RDI_DB_NAME','DB_DATABASE','DB_NAME')),
  'user' => rdi_db_env_first(array('RDI_DB_USER','DB_USERNAME','DB_USER')),
  'pass' => rdi_db_env_first(array('RDI_DB_PASS','DB_PASSWORD','DB_PASS'), ''),
  'charset' => rdi_db_env_first(array('RDI_DB_CHARSET','DB_CHARSET'), 'utf8mb4'),
);
