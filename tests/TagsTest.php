<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Repository;
use JarirAhmed\Cache\Store\ArrayStore;
use PHPUnit\Framework\TestCase;

class TagsTest extends TestCase
{
    protected function repo(): Repository
    {
        return new Repository(new ArrayStore);
    }

    public function test_tagged_set_and_get(): void
    {
        $repo = $this->repo();
        $repo->tags(['users', 'profiles'])->put('u:1', ['name' => 'Sam'], 60);

        $this->assertSame(['name' => 'Sam'], $repo->tags(['users', 'profiles'])->get('u:1'));
    }

    public function test_flush_invalidates_whole_tag_group(): void
    {
        $repo = $this->repo();
        $repo->tags(['users'])->put('u:1', 'a', 60);
        $repo->tags(['users'])->put('u:2', 'b', 60);

        $this->assertSame('a', $repo->tags(['users'])->get('u:1'));

        $repo->tags(['users'])->flush();

        $this->assertNull($repo->tags(['users'])->get('u:1'));
        $this->assertNull($repo->tags(['users'])->get('u:2'));
    }

    public function test_flushing_one_tag_does_not_touch_unrelated_tag(): void
    {
        $repo = $this->repo();
        $repo->tags(['posts'])->put('p:1', 'keep', 60);
        $repo->tags(['users'])->put('u:1', 'drop', 60);

        $repo->tags(['users'])->flush();

        $this->assertSame('keep', $repo->tags(['posts'])->get('p:1'));
        $this->assertNull($repo->tags(['users'])->get('u:1'));
    }

    public function test_tagged_remember(): void
    {
        $repo = $this->repo();
        $calls = 0;
        $fn = function () use (&$calls) { $calls++; return 'v'; };

        $this->assertSame('v', $repo->tags(['x'])->remember('k', 60, $fn));
        $this->assertSame('v', $repo->tags(['x'])->remember('k', 60, $fn));
        $this->assertSame(1, $calls);
    }
}
