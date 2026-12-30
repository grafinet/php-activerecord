<?php

namespace ActiveRecord;

use stdClass;

use function array_splice;
use function count;
use function debug_backtrace;
use function sprintf;

use const DEBUG_BACKTRACE_IGNORE_ARGS;

/**
 * Class ActiveRecordLogger
 * @package ActiveRecord
 */
class ActiveRecordLogger
{
    /**
     * @var array
     */
    protected static array $connections = [];

    /**
     * @var array
     */
    protected array $queries = [];

    /**
     * @param boolean $backtrace
     */
    public function __construct(protected $backtrace = false) {}

    /**
     * @param string $id
     * @param float $time
     */
    public static function addConnectionProfile($id, stdClass $info, $time): void
    {
        // Create DSN using the specified info but skip the password for security reasons.
        // Example: mysql://db_user:db_password@127.0.0.1:3306/db_name?charset=utf8

        $dsn = sprintf(
            '%s://%s:%s@%s%s/%s%s',
            $info->protocol,
            $info->user,
            '[hidden]',
            $info->host,
            empty($info->port) ? '' : ':' . $info->port,
            $info->db,
            empty($info->charset) ? '' : '?charset=' . $info->charset,
        );

        self::$connections[$dsn] = [
            'id' => $id,
            't' => $time,
        ];
    }

    /**
     * @return array
     */
    public function getConnections(): array
    {
        return self::$connections;
    }

    /**
     * @param string $sql
     * @param string|null $connectionId
     */
    public function log($sql, array $values = [], $connectionId = null): void
    {
        $this->queries[] = [
            'connectionId' => $connectionId,
            'sql' => $sql,
            'params' => $values,
            'time' => 0,
            'trace' => $this->backtrace ? (function () {
                $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
                return array_splice($backtrace, 3);
            })() : null,
        ];
    }

    /**
     * @param float $time
     *
     * @return ActiveRecordLogger
     */
    public function setLastQueryTime($time): static
    {
        $this->queries[count($this->queries) - 1]['time'] = $time;
        return $this;
    }

    /**
     * @param boolean $enable
     *
     * @return ActiveRecordLogger
     */
    public function enableBacktrace($enable = true): static
    {
        $this->backtrace = $enable;
        return $this;
    }

    /**
     * @return array
     */
    public function getQueries(): array
    {
        return $this->queries;
    }

}
