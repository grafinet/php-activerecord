<?php

namespace ActiveRecord;

use Exception;

class File
{
    private string $cache_folder;

    /**
     * @throws Exception
     */
    public function __construct($options)
    {
        $folder = rtrim((string)$options['path'], '/');
        if (isset($options['host']) && DIRECTORY_SEPARATOR === '\\') {
            $folder = $options['host'] . ':/' . $folder;
        }

        if (!is_dir($folder) && !mkdir($folder, 0777, true)) {
            throw new Exception(sprintf("Cache folder %s does not exists!", $folder));
        }
        else {
            $this->cache_folder = $folder;
        }
    }

    private function cache_file($key): string
    {
        return sprintf('%s/parcf_%s.php', $this->cache_folder, md5((string)$key));
    }

    public function flush(): void
    {
        foreach (glob(sprintf('%s/parcf_%s.php', $this->cache_folder, '*')) as $cache_file) {
            unlink($cache_file);
        }
    }

    public function read($key): mixed
    {
        $cache_file = $this->cache_file($key);
        if (!file_exists($cache_file)) {
            return null;
        }

        $contents = include $cache_file;
        if (!isset($contents['expire']) || ($contents['expire'] > 0 && $contents['expire'] < time())) {
            return null;
        }
        else {
            return $contents['value'];
        }
    }

    public function write($key, $value, $expire): bool
    {
        $data = [
            'key' => $key,
            'expire' => $expire ? time() + $expire : 0,
            'value' => $value,
        ];
        $contents = '<?php return ' . var_export($data, true) . ';';

        return (bool)file_put_contents($this->cache_file($key), $contents);
    }

    public function delete($key): bool
    {
        $cache_file = $this->cache_file($key);
        if (!file_exists($cache_file)) {
            return true;
        }

        return unlink($cache_file);
    }

}
