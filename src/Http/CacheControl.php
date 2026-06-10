<?php

namespace JarirAhmed\Cache\Http;

/**
 * Fluent builder for a Cache-Control header value.
 *
 *   (string) (new CacheControl)->public()->maxAge(3600)->staleWhileRevalidate(60);
 *   // "public, max-age=3600, stale-while-revalidate=60"
 */
class CacheControl
{
    /** @var array<int|string,string|int|true> */
    protected array $directives = [];

    public static function make(): self
    {
        return new self;
    }

    public function public(): self
    {
        unset($this->directives['private']);
        $this->directives['public'] = true;

        return $this;
    }

    public function private(): self
    {
        unset($this->directives['public']);
        $this->directives['private'] = true;

        return $this;
    }

    public function maxAge(int $seconds): self
    {
        $this->directives['max-age'] = $seconds;

        return $this;
    }

    public function sMaxAge(int $seconds): self
    {
        $this->directives['s-maxage'] = $seconds;

        return $this;
    }

    public function noStore(): self
    {
        $this->directives['no-store'] = true;

        return $this;
    }

    public function noCache(): self
    {
        $this->directives['no-cache'] = true;

        return $this;
    }

    public function mustRevalidate(): self
    {
        $this->directives['must-revalidate'] = true;

        return $this;
    }

    public function immutable(): self
    {
        $this->directives['immutable'] = true;

        return $this;
    }

    public function staleWhileRevalidate(int $seconds): self
    {
        $this->directives['stale-while-revalidate'] = $seconds;

        return $this;
    }

    public function __toString(): string
    {
        $parts = [];
        foreach ($this->directives as $name => $value) {
            $parts[] = $value === true ? $name : "{$name}={$value}";
        }

        return implode(', ', $parts);
    }
}
