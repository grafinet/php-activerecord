<?php

/**
 * @package ActiveRecord
 */

namespace ActiveRecord;

use Override;
use PDO;
use PDOStatement;

/**
 * Adapter for SQLite.
 *
 * @package ActiveRecord
 */
class SqliteAdapter extends Connection
{
    public static $datetime_format = 'Y-m-d H:i:s';
    private static PDO|null $cached_connection = null;

    /**
     * @throws DatabaseException
     */
    protected function __construct($info)
    {
        if ($info->host != ":memory:" && !file_exists($info->host)) {
            throw new DatabaseException("Could not find sqlite db: $info->host");
        }

        if (self::$cached_connection == null) {
            self::$cached_connection = new PDO("sqlite:$info->host", null, null, static::$PDO_OPTIONS);
        }

        $this->connection = self::$cached_connection;
    }

    public function limit($sql, $offset, $limit): string
    {
        $offset = is_null($offset) ? '' : intval($offset) . ',';
        $limit = intval($limit);
        return "$sql LIMIT {$offset}$limit";
    }

    /**
     * @throws DatabaseException
     */
    public function query_column_info($table): PDOStatement
    {
        return $this->query("pragma table_info($table)");
    }

    /**
     * @throws DatabaseException
     */
    public function query_for_tables(): PDOStatement
    {
        return $this->query("SELECT name FROM sqlite_master");
    }

    public function create_column($column): Column
    {
        $c = new Column();
        $c->inflected_name = Inflector::instance()->variablize($column['name']);
        $c->name = $column['name'];
        $c->nullable = !(bool)$column['notnull'];
        $c->pk = (bool)$column['pk'];
        $c->auto_increment = in_array(
            strtoupper((string)$column['type']),
            ['INT', 'INTEGER'],
        ) && $c->pk;

        $column['type'] = preg_replace('/ +/', ' ', (string)$column['type']);
        $column['type'] = str_replace(['(', ')'], ' ', $column['type']);
        $column['type'] = Utils::squeeze(' ', $column['type']);
        $matches = explode(' ', (string)$column['type']);

        if ($matches !== []) {
            $c->raw_type = strtolower($matches[0]);

            if (count($matches) > 1) {
                $c->length = intval($matches[1]);
            }
        }

        $c->map_raw_type();

        if ($c->type == Column::DATETIME) {
            $c->length = 19;
        }
        elseif ($c->type == Column::DATE) {
            $c->length = 10;
        }

        // From SQLite3 docs: The value is a signed integer, stored in 1, 2, 3, 4, 6,
        // or 8 bytes depending on the magnitude of the value.
        // so is it ok to assume it's possible an int can always go up to 8 bytes?
        if ($c->type == Column::INTEGER && !$c->length) {
            $c->length = 8;
        }

        $c->default = $c->cast($column['dflt_value'], $this);

        return $c;
    }

    /**
     * @throws ActiveRecordException
     */
    public function set_encoding($charset): never
    {
        throw new ActiveRecordException("SqliteAdapter::set_charset not supported.");
    }

    #[Override]
    public function accepts_limit_and_order_for_update_and_delete(): true
    {
        return true;
    }

    public function native_database_types(): array
    {
        return [
            'primary_key' => 'integer not null primary key',
            'string' => ['name' => 'varchar', 'length' => 255],
            'text' => ['name' => 'text'],
            'integer' => ['name' => 'integer'],
            'float' => ['name' => 'float'],
            'decimal' => ['name' => 'decimal'],
            'datetime' => ['name' => 'datetime'],
            'timestamp' => ['name' => 'datetime'],
            'time' => ['name' => 'time'],
            'date' => ['name' => 'date'],
            'binary' => ['name' => 'blob'],
            'boolean' => ['name' => 'boolean'],
        ];
    }

}
