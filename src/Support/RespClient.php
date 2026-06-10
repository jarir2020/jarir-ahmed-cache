<?php

namespace JarirAhmed\Cache\Support;

use JarirAhmed\Cache\Exception\CacheException;

/**
 * Dependency-free Redis client speaking RESP over a raw TCP socket.
 *
 * Implements just enough of the protocol for caching. Lets the package talk to
 * Redis with no PHP extension at all — handy for learning and for environments
 * where ext-redis isn't available. RedisStore uses ext-redis instead when present.
 */
class RespClient implements RedisClient
{
    /** @var resource|null */
    protected $socket = null;

    public function __construct(
        protected string $host = '127.0.0.1',
        protected int $port = 6379,
        protected float $timeout = 2.0,
        protected ?string $password = null,
        protected int $database = 0,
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

        $socket = @stream_socket_client(
            "tcp://{$this->host}:{$this->port}",
            $errno,
            $errstr,
            $this->timeout,
        );

        if ($socket === false) {
            throw new CacheException("Redis connect failed ({$this->host}:{$this->port}): {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, (int) $this->timeout, (int) (($this->timeout - (int) $this->timeout) * 1_000_000));
        $this->socket = $socket;

        if ($this->password !== null && $this->password !== '') {
            $this->command(['AUTH', $this->password]);
        }

        if ($this->database !== 0) {
            $this->command(['SELECT', (string) $this->database]);
        }
    }

    /**
     * Send a command as a RESP array and return the parsed reply.
     *
     * @param string[] $args
     */
    public function command(array $args): mixed
    {
        $this->connect();

        $payload = '*'.count($args)."\r\n";
        foreach ($args as $arg) {
            $arg = (string) $arg;
            $payload .= '$'.strlen($arg)."\r\n".$arg."\r\n";
        }

        if (@fwrite($this->socket, $payload) === false) {
            throw new CacheException('Redis write failed.');
        }

        return $this->readReply();
    }

    protected function readReply(): mixed
    {
        $line = $this->readLine();
        $type = $line[0];
        $data = substr($line, 1);

        return match ($type) {
            '+'     => $data,                                   // simple string
            '-'     => throw new CacheException("Redis error: {$data}"),
            ':'     => (int) $data,                             // integer
            '$'     => $this->readBulk((int) $data),            // bulk string
            '*'     => $this->readArray((int) $data),           // array
            default => throw new CacheException("Unknown RESP type '{$type}'."),
        };
    }

    protected function readBulk(int $length): ?string
    {
        if ($length === -1) {
            return null; // null bulk = key miss
        }

        $data = '';
        $remaining = $length + 2; // include trailing CRLF
        while ($remaining > 0) {
            $chunk = fread($this->socket, $remaining);
            if ($chunk === false || $chunk === '') {
                throw new CacheException('Redis read failed (bulk).');
            }
            $data .= $chunk;
            $remaining -= strlen($chunk);
        }

        return substr($data, 0, $length);
    }

    protected function readArray(int $count): ?array
    {
        if ($count === -1) {
            return null;
        }

        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $items[] = $this->readReply();
        }

        return $items;
    }

    protected function readLine(): string
    {
        $line = fgets($this->socket);
        if ($line === false) {
            throw new CacheException('Redis read failed (line).');
        }

        return rtrim($line, "\r\n");
    }

    // ---- RedisClient interface ----

    public function get(string $key): ?string
    {
        return $this->command(['GET', $key]);
    }

    public function mget(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $values = $this->command(['MGET', ...$keys]);
        $out = [];
        foreach (array_values($keys) as $i => $key) {
            $out[$key] = $values[$i] ?? null;
        }

        return $out;
    }

    public function set(string $key, string $value, ?int $ttl = null, bool $nx = false): bool
    {
        $args = ['SET', $key, $value];
        if ($ttl !== null && $ttl > 0) {
            $args[] = 'EX';
            $args[] = (string) $ttl;
        }
        if ($nx) {
            $args[] = 'NX';
        }

        return $this->command($args) === 'OK';
    }

    public function mset(array $values, ?int $ttl = null): bool
    {
        // With a TTL we must SET per key (MSET has no expiry).
        if ($ttl !== null && $ttl > 0) {
            $ok = true;
            foreach ($values as $k => $v) {
                $ok = $this->set($k, $v, $ttl) && $ok;
            }
            return $ok;
        }

        $args = ['MSET'];
        foreach ($values as $k => $v) {
            $args[] = $k;
            $args[] = $v;
        }

        return $this->command($args) === 'OK';
    }

    public function incrby(string $key, int $by): int
    {
        return (int) $this->command(['INCRBY', $key, (string) $by]);
    }

    public function decrby(string $key, int $by): int
    {
        return (int) $this->command(['DECRBY', $key, (string) $by]);
    }

    public function del(string $key): bool
    {
        return (int) $this->command(['DEL', $key]) > 0;
    }

    public function flushdb(): bool
    {
        return $this->command(['FLUSHDB']) === 'OK';
    }
}
