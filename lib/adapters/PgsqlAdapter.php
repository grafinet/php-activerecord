<?php

/**
 * @package ActiveRecord
 */

namespace ActiveRecord;

/**
 * Adapter for Postgres (not completed yet)
 *
 * @package ActiveRecord
 */
class PgsqlAdapter extends Connection
{
    public static $QUOTE_CHARACTER = '"';
    public static $DEFAULT_PORT = 5432;

    #[\Override]
    public function supports_sequences(): bool
    {
        return true;
    }

    #[\Override]
    public function get_sequence_name($table, $column_name): string
    {
        return "{$table}_{$column_name}_seq";
    }

    public function next_sequence_value($sequence_name): string
    {
        return "nextval('" . str_replace("'", "\\'", $sequence_name) . "')";
    }

    public function limit($sql, $offset, $limit): string
    {
        return $sql . ' LIMIT ' . intval($limit) . ' OFFSET ' . intval($offset);
    }

    public function query_column_info($table): \PDOStatement
    {
        $sql = <<<SQL
SELECT
      a.attname AS field,
      a.attlen,
      REPLACE(pg_catalog.format_type(a.atttypid, a.atttypmod), 'character varying', 'varchar') AS type,
      a.attnotnull AS not_nullable,
      (SELECT 't'
        FROM pg_index
        WHERE c.oid = pg_index.indrelid
        AND a.attnum = ANY (pg_index.indkey)
        AND pg_index.indisprimary = 't'
      ) IS NOT NULL AS pk,
      REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE((SELECT pg_attrdef.adsrc
        FROM pg_attrdef
        WHERE c.oid = pg_attrdef.adrelid
        AND pg_attrdef.adnum=a.attnum
      ),'::[a-z_ ]+',''),'''$',''),'^''','') AS default
FROM pg_attribute a, pg_class c, pg_type t
WHERE c.relname = ?
      AND a.attnum > 0
      AND a.attrelid = c.oid
      AND a.atttypid = t.oid
ORDER BY a.attnum
SQL;
        $values = [$table];
        return $this->query($sql, $values);
    }

    public function query_for_tables(): \PDOStatement
    {
        return $this->query("SELECT tablename FROM pg_tables WHERE schemaname NOT IN('information_schema','pg_catalog')");
    }

    public function create_column(&$column): Column
    {
        $c = new Column();
        $c->inflected_name = Inflector::instance()->variablize($column['field']);
        $c->name = $column['field'];
        $c->nullable = (!(bool)$column['not_nullable']);
        $c->pk = ((bool)$column['pk']);
        $c->auto_increment = false;

        if (str_starts_with((string)$column['type'], 'timestamp')) {
            $c->raw_type = 'datetime';
            $c->length = 19;
        }
        elseif ($column['type'] == 'date') {
            $c->raw_type = 'date';
            $c->length = 10;
        }
        else {
            preg_match('/^(\w+)(\((\d+(,\d+)?)\))?/', (string)$column['type'], $matches);

            $c->raw_type = (count($matches) > 0 ? $matches[1] : $column['type']);
            $c->length = count($matches) >= 4 ? intval($matches[3]) : intval($column['attlen']);

            if ($c->length < 0) {
                $c->length = null;
            }
        }

        $c->map_raw_type();

        if ($column['default']) {
            preg_match("/^nextval\('(.*)'\)$/", (string)$column['default'], $matches);

            if (count($matches) === 2) {
                $c->sequence = $matches[1];
            }
            else {
                $c->default = $c->cast($column['default'], $this);
            }
        }

        return $c;
    }

    public function set_encoding($charset): void
    {
        $this->query("SET NAMES '$charset'");
    }

    public function native_database_types(): array
    {
        return [
            'primary_key' => 'serial primary key',
            'string' => ['name' => 'character varying', 'length' => 255],
            'text' => ['name' => 'text'],
            'integer' => ['name' => 'integer'],
            'float' => ['name' => 'float'],
            'datetime' => ['name' => 'datetime'],
            'timestamp' => ['name' => 'timestamp'],
            'time' => ['name' => 'time'],
            'date' => ['name' => 'date'],
            'binary' => ['name' => 'binary'],
            'boolean' => ['name' => 'boolean'],
        ];
    }

}
