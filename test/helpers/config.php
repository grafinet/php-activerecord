<?php

/**
 * In order to run these unit tests, you need to install the required packages using Composer:
 *
 *    $ composer install
 *
 * After that you can run the tests by invoking the local PHPUnit
 *
 * To run all test simply use:
 *
 *    $ vendor/bin/phpunit
 *
 * Or run a single test file by specifying its path:
 *
 *    $ vendor/bin/phpunit test/InflectorTest.php
 *
 **/

require_once __DIR__ . '/../../vendor/autoload.php';

require_once __DIR__ . '/SnakeCase_PHPUnit_Framework_TestCase.php';

require_once __DIR__ . '/DatabaseTest.php';
require_once __DIR__ . '/AdapterTest.php';

require_once __DIR__ . '/../../ActiveRecord.php';

// whether or not to run the slow non-crucial tests
$GLOBALS['slow_tests'] = false;

// whether or not to show warnings when Log or Memcache is missing
$GLOBALS['show_warnings'] = false;


if (getenv('LOG') !== 'false') {
    DatabaseTest::$log = true;
}

ActiveRecord\Config::initialize(function ($cfg): void {
    $cfg->set_model_directory(realpath(__DIR__ . '/../models'));
    $cfg->set_connections([
        'mysql'  => getenv('PHPAR_MYSQL') ?: 'mysql://test:test@127.0.0.1/test',
        'pgsql'  => getenv('PHPAR_PGSQL') ?: 'pgsql://test:test@127.0.0.1/test',
        'oci'    => getenv('PHPAR_OCI') ?: 'oci://test:test@127.0.0.1/dev',
        'sqlite' => getenv('PHPAR_SQLITE') ?: 'sqlite://test.db']);

    $cfg->set_default_connection('mysql');
    $counter = count($GLOBALS['argv']);

    for ($i = 0; $i < $counter; ++$i) {
        if ($GLOBALS['argv'][$i] == '--adapter') {
            $cfg->set_default_connection($GLOBALS['argv'][$i + 1]);
        }
        elseif ($GLOBALS['argv'][$i] == '--slow-tests') {
            $GLOBALS['slow_tests'] = true;
        }
    }

    if (false) { // PEAR Log installed
        $logger = new Log_file(__DIR__ . '/../log/query.log', 'ident', ['mode' => 0664, 'timeFormat' =>  '%Y-%m-%d %H:%M:%S']);

        $cfg->set_logging(true);
        $cfg->set_logger($logger);
    }
    else {
        if ($GLOBALS['show_warnings'] && !isset($GLOBALS['show_warnings_done'])) {
            echo "(Logging SQL queries disabled, PEAR::Log not found.)\n";
        }

        DatabaseTest::$log = false;
    }

    if ($GLOBALS['show_warnings'] && !isset($GLOBALS['show_warnings_done']) && !extension_loaded('memcache')) {
        echo "(Cache Tests will be skipped, Memcache not found.)\n";
    }

    date_default_timezone_set('UTC');

    $GLOBALS['show_warnings_done'] = true;
});

error_reporting(E_ALL | E_STRICT);
