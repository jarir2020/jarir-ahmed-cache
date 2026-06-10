<?php

namespace JarirAhmed\Cache\Tags;

use JarirAhmed\Cache\Repository;

/**
 * Manages the version id of each tag in a set. The "namespace" is the hash of all
 * the tags' current versions; flushing a tag regenerates its version, which
 * changes the namespace and orphans every entry tagged with the old version.
 */
class TagSet
{
    /** @param string[] $tags */
    public function __construct(
        protected Repository $repository,
        protected array $tags,
    ) {}

    /** @return string[] */
    public function tags(): array
    {
        return $this->tags;
    }

    /** Stable namespace for the current versions of all tags in the set. */
    public function namespace(): string
    {
        $ids = array_map(fn (string $tag) => $this->tagId($tag), $this->tags);

        return sha1(implode('|', $ids));
    }

    /** Get (or lazily create) a tag's current version id. */
    public function tagId(string $tag): string
    {
        $key = $this->versionKey($tag);
        $id = $this->repository->get($key);

        if (! is_string($id)) {
            $id = $this->freshId();
            $this->repository->forever($key, $id);
        }

        return $id;
    }

    /** Regenerate versions for every tag → invalidates all entries in the set. */
    public function reset(): void
    {
        foreach ($this->tags as $tag) {
            $this->repository->forever($this->versionKey($tag), $this->freshId());
        }
    }

    protected function versionKey(string $tag): string
    {
        return 'tag_version:'.$tag;
    }

    protected function freshId(): string
    {
        return bin2hex(random_bytes(8));
    }
}
