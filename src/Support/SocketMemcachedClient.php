<?php

namespace JarirAhmed\Cache\Support;

use JarirAhmed\Cache\Exception\CacheException;

/**
 * Dependency-free Memcached client speaking the classic text protocol over a raw
 * TCP socket. Lets the package talk to Memcached with no PHP extension.
 *
 * Keys are sanitized to satisfy memcached's constraints (no spaces/control chars,
 * <= 250 bytes); oversized or unsafe keys are hashed transparently.
 */
class SocketMemcachedClient implements MemcachedClient
{
    /** @var resource|null */
    protected $socket = null;

    public function __construct(
        protected string $host = '127.0.0.1',
        protected int $port = 11211,
        protected float $timeout = 2.0,
    ) {}

    public function __destruct()
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
    }

    protected function connect(): void
    {
        if (is_resource($this->socket)) {
            return;
        }

        $socket = @stream_socket_client("tcp://{$this->host}:{$this->port}", $errno, $errstr, $this->timeout);
        if ($socket === false) {
            throw new CacheException("Memcached connect failed ({$this->host}:{$this->port}): {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, (int) $this->timeout);
        $this->socket = $socket;
    }

    protected function write(string $data): void
    {
        $this->connect();
        if (@fwrite($this->socket, $data) === false) {
            throw new CacheException('Memcached write failed.');
        }
    }

    protected function line(): string
    {
        $line = fgets($this->socket);
        if ($line === false) {
            throw new CacheException('Memcached read failed.');
        }

        return rtrim($line, "\r\n");
    }

    /** memcached keys: <=250 bytes, no spaces/control. Hash anything unsafe. */
    protected function key(string $key): string
    {
        if (strlen($key) > 250 || preg_match('/[\x00-\x20\x7f]/', $key)) {
            return 'h:'.sha1($key);
        }

        return $key;
    }

    public function get(string $key): ?string
    {
        $safe = $this->key($key);
        $this->write("get {$safe}\r\n");

        $value = null;
        while (true) {
            $line = $this->line();
            if ($line === 'END') {
                break;
            }
            if (str_starts_with($line, 'VALUE ')) {
                [, , , $bytes] = explode(' ', $line) + [3 => '0'];
                $value = $this->readBlock((int) $bytes);
            }
        }

        return $value;
    }

    public function getMany(array $keys): array
    {
        $out = array_fill_keys($keys, null);
        if ($keys === []) {
            return $out;
        }

        $map = [];
        foreach ($keys as $k) {
            $map[$this->key($k)] = $k;
        }

        $this->write('get '.implode(' ', array_keys($map))."\r\n");

        while (true) {
            $line = $this->line();
            if ($line === 'END') {
                break;
            }
            if (str_starts_with($line, 'VALUE ')) {
                $parts = explode(' ', $line);
                $safe = $parts[1];
                $bytes = (int) ($parts[3] ?? 0);
                $data = $this->readBlock($bytes);
                if (isset($map[$safe])) {
                    $out[$map[$safe]] = $data;
                }
            }
        }

        return $out;
    }

    protected function readBlock(int $bytes): string
    {
        $data = '';
        $remaining = $bytes;
        while ($remaining > 0) {
            $chunk = fread($this->socket, $remaining);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $data .= $chunk;
            $remaining -= strlen($chunk);
        }
        $this->line(); // trailing CRLF after the data block

        return $data;
    }

    protected function store(string $cmd, string $key, string $value, int $ttl): string
    {
        $safe = $this->key($key);
        $bytes = strlen($value);
        $this->write("{$cmd} {$safe} 0 {$ttl} {$bytes}\r\n{$value}\r\n");

        return $this->line();
    }

    public function set(string $key, string $value, int $ttl = 0): bool
    {
        return $this->store('set', $key, $value, $ttl) === 'STORED';
    }

    public function add(string $key, string $value, int $ttl = 0): bool
    {
        return $this->store('add', $key, $value, $ttl) === 'STORED';
    }

    public function increment(string $key, int $by, int $initial = 0): int|false
    {
        $safe = $this->key($key);
        $this->write("incr {$safe} {$by}\r\n");
        $reply = $this->line();

        if ($reply === 'NOT_FOUND') {
            // emulate "initialize on first incr"
            return $this->set($key, (string) $initial, 0) ? $initial : false;
        }

        return is_numeric($reply) ? (int) $reply : false;
    }

    public function decrement(string $key, int $by, int $initial = 0): int|false
    {
        $safe = $this->key($key);
        $this->write("decr {$safe} {$by}\r\n");
        $reply = $this->line();

        if ($reply === 'NOT_FOUND') {
            return $this->set($key, (string) $initial, 0) ? $initial : false;
        }

        return is_numeric($reply) ? (int) $reply : false;
    }

    public function delete(string $key): bool
    {
        $safe = $this->key($key);
        $this->write("delete {$safe}\r\n");

        return $this->line() === 'DELETED';
    }

    public function flush(): bool
    {
        $this->write("flush_all\r\n");

        return $this->line() === 'OK';
    }
}
