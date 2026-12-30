<?php

require_once __DIR__ . '/../lib/adapters/OciAdapter.php';

/**
 * @group oci
 */
class OciAdapterTest extends AdapterTest
{
    public $connection_name;
    #[\Override]
    public function set_up($connection_name = null)
    {
        parent::set_up('oci');
    }

    public function test_get_sequence_name()
    {
        $this->assert_equals('authors_seq', $this->conn->get_sequence_name('authors', 'author_id'));
    }

    #[\Override]
    public function test_columns_text()
    {
        $author_columns = $this->conn->columns('authors');
        $this->assert_equals('varchar2', $author_columns['some_text']->raw_type);
        $this->assert_equals(100, $author_columns['some_text']->length);
    }

    #[\Override]
    public function test_datetime_to_string()
    {
        $this->assert_equals('01-Jan-2009 01:01:01 AM', $this->conn->datetime_to_string(date_create('2009-01-01 01:01:01 EST')));
    }

    #[\Override]
    public function test_date_to_string()
    {
        $this->assert_equals('01-Jan-2009', $this->conn->date_to_string(date_create('2009-01-01 01:01:01 EST')));
    }

    #[\Override]
    public function test_insert_id() {}
    #[\Override]
    public function test_insert_id_with_params() {}
    #[\Override]
    public function test_insert_id_should_return_explicitly_inserted_id() {}
    #[\Override]
    public function test_columns_time() {}
    #[\Override]
    public function test_columns_sequence() {}

    public function test_set_charset()
    {
        $connection_string = ActiveRecord\Config::instance()->get_connection($this->connection_name);
        $conn = ActiveRecord\Connection::instance($connection_string . '?charset=utf8');
        $this->assert_equals(';charset=utf8', $conn->dsn_params);
    }
}
