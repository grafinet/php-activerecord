<?php

namespace ActiveRecord;

class Memcache
{
    public const int DEFAULT_PORT = 11211;

    private readonly \Memcache $memcache;

    /**
     * Creates a Memcache instance.
     *
     * Takes an $options array w/ the following parameters:
     *
     * <ul>
     * <li><b>host:</b> host for the memcache server </li>
     * <li><b>port:</b> port for the memcache server </li>
     * </ul>
     * @param array $options
     * @throws CacheException
     */
    public function __construct($options)
    {
        $this->memcache = new \Memcache();
        $options['port'] ??= self::DEFAULT_PORT;

        if (!@$this->memcache->connect($options['host'], $options['port'])) {
            if ($error = error_get_last()) {
                $message = $error['message'];
            }
            else {
                $message = sprintf('Could not connect to %s:%s', $options['host'], $options['port']);
            }

            throw new CacheException($message);
        }
    }

    public function flush(): void
    {
        $this->memcache->flush();
    }

    public function read($key): string|array|bool
    {
        return $this->memcache->get($key);
    }

    public function write($key, $value, $expire): bool
    {
        return $this->memcache->set($key, $value, null, $expire);
    }

    public function delete($key): bool
    {
        return $this->memcache->delete($key);
    }
}
