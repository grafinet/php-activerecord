<?php

/**
 * @package ActiveRecord
 */

namespace ActiveRecord;

use Override;
use PDOStatement;

/**
 * Adapter for MySQL.
 *
 * @package ActiveRecord
 */
class MysqlAdapter extends Connection
{
    public static $DEFAULT_PORT = 3306;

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
        return $this->query("SHOW COLUMNS FROM $table");
    }

    /**
     * @throws DatabaseException
     */
    public function query_for_tables(): PDOStatement
    {
        return $this->query('SHOW TABLES');
    }

    public function create_column(&$column): Column
    {
        $c = new Column();
        $c->inflected_name = Inflector::instance()->variablize($column['field']);
        $c->name = $column['field'];
        $c->nullable = ($column['null'] === 'YES');
        $c->pk = ($column['key'] === 'PRI');
        $c->auto_increment = ($column['extra'] === 'auto_increment');

        if ($column['type'] == 'timestamp' || $column['type'] == 'datetime') {
            $c->raw_type = 'datetime';
            $c->length = 19;
        }
        elseif ($column['type'] == 'date') {
            $c->raw_type = 'date';
            $c->length = 10;
        }
        elseif ($column['type'] == 'time') {
            $c->raw_type = 'time';
            $c->length = 8;
        }
        else {
            preg_match('/^(\w+)(\((\d+(,\d+)?)\))?/', (string)$column['type'], $matches);

            $c->raw_type = (count($matches) > 0 ? $matches[1] : $column['type']);

            if (count($matches) >= 4) {
                $c->length = intval($matches[3]);
            }
        }

        $c->map_raw_type();
        $c->default = $c->cast($column['default'], $this);

        return $c;
    }

    /**
     * @throws DatabaseException
     */
    public function set_encoding($charset): void
    {
        $params = [$charset];
        $this->query('SET NAMES ?', $params);
    }

    #[Override]
    public function accepts_limit_and_order_for_update_and_delete(): true
    {
        return true;
    }

    public function native_database_types(): array
    {
        return [
            'primary_key' => 'int(11) UNSIGNED DEFAULT NULL auto_increment PRIMARY KEY',
            'string' => ['name' => 'varchar', 'length' => 255],
            'text' => ['name' => 'text'],
            'integer' => ['name' => 'int', 'length' => 11],
            'float' => ['name' => 'float'],
            'datetime' => ['name' => 'datetime'],
            'timestamp' => ['name' => 'datetime'],
            'time' => ['name' => 'time'],
            'date' => ['name' => 'date'],
            'binary' => ['name' => 'blob'],
            'boolean' => ['name' => 'tinyint', 'length' => 1],
        ];
    }

}
