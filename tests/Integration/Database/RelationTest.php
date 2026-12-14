<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Database\Exception\LazyLoadingViolationException;
use SmileCore\Database\Orm\Collection;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\Database\TestPost;
use SmileCore\Tests\Support\Database\TestProfile;
use SmileCore\Tests\Support\Database\TestUser;

final class RelationTest extends DatabaseTestCase
{
    private TestUser $budi;

    private TestUser $sari;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBaseTables();

        $this->budi = TestUser::create(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => []]);
        $this->sari = TestUser::create(['name' => 'Sari', 'email' => 'sari@example.test', 'meta' => []]);

        TestPost::create(['user_id' => $this->budi->getKey(), 'title' => 'Post Budi 1']);
        TestPost::create(['user_id' => $this->budi->getKey(), 'title' => 'Post Budi 2']);
        TestPost::create(['user_id' => $this->sari->getKey(), 'title' => 'Post Sari']);
        TestProfile::create(['test_user_id' => $this->budi->getKey(), 'bio' => 'Bio Budi']);
    }

    public function testHasManyLazyLoads(): void
    {
        $posts = $this->budi->posts;

        self::assertInstanceOf(Collection::class, $posts);
        self::assertCount(2, $posts);
        self::assertSame('Post Budi 1', $posts->first()?->title);
    }

    public function testHasOneLazyLoads(): void
    {
        self::assertSame('Bio Budi', $this->budi->profile?->bio);
        self::assertNull($this->sari->profile);
    }

    public function testBelongsToLazyLoads(): void
    {
        $post = TestPost::query()->where('title', 'Post Sari')->first();

        self::assertInstanceOf(TestPost::class, $post);
        self::assertSame('Sari', $post->user?->name);
    }

    public function testEagerLoadingRunsConstantNumberOfQueries(): void
    {
        $this->connection->resetQueryCount();

        $users = TestUser::query()->orderBy('id')->with(['posts', 'profile'])->get();

        self::assertCount(2, $users);
        self::assertTrue($users->first()?->relationLoaded('posts'));
        self::assertSame('Budi', $users->first()?->name);
        self::assertCount(2, $users->first()?->posts);
        self::assertCount(1, $users[1]->posts);
        self::assertSame('Bio Budi', $users->first()?->profile?->bio);

        // 3 queries total: users + posts + profiles, regardless of the number of rows.
        self::assertSame(3, $this->connection->queryCount());
    }

    public function testLazyLoadingGuardThrowsForUnloadedRelation(): void
    {
        $users = TestUser::query()->get();
        TestUser::preventLazyLoading(true);

        try {
            $users->first()?->posts;
            self::fail('Lazy loading seharusnya ditolak.');
        } catch (LazyLoadingViolationException $exception) {
            self::assertStringContainsString('posts', $exception->getMessage());
        } finally {
            TestUser::preventLazyLoading(false);
        }
    }

    public function testLoadedRelationBypassesLazyLoadingGuard(): void
    {
        $users = TestUser::query()->with('posts')->get();
        TestUser::preventLazyLoading(true);

        try {
            self::assertCount(2, $users->first()?->posts);
        } finally {
            TestUser::preventLazyLoading(false);
        }
    }

    public function testUnknownRelationIsReported(): void
    {
        $this->expectException(\SmileCore\Exception\SmileException::class);

        TestUser::query()->with('tidakAda')->get();
    }
}
