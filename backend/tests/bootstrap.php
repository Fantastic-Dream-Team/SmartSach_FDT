<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// Redirigir error_log durante las pruebas para mantener limpia la salida --testdox
ini_set('log_errors', '1');
ini_set('error_log', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'smartsach_phpunit_errors.log');
