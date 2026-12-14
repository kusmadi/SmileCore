<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Api;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use SmileCore\Api\ApiException;
use SmileCore\Api\ListQuery;
use SmileCore\Database\Connection\Connection;
use SmileCore\Database\Pagination\Paginator;

final class ListQueryTest extends TestCase
{
    public function testBuildsFiltersSearchAndSort(): void
    {
        $query = ListQuery::fromRequest(
            new ServerRequest('GET', '/api/v1/students?page=2&per_page=10&sort=name,-created_at&filter%5Bstatus%5D=active,graduated&q=budi'),
            [
                'sortable' => ['name', 'created_at'],
                'filterable' => ['status'],
                'searchable' => ['name', 'nis'],
            ],
        );

        $compiled = $query->apply($this->connection()->table('students'))->toSql();

        self::assertSame(2, $query->page);
        self::assertSame(10, $query->perPage);
        self::assertStringContainsString('`status` in (?, ?)', $compiled['sql']);
        self::assertStringContainsString('(`name` like ? or `nis` like ?)', $compiled['sql']);
        self::assertStringContainsString('order by `name` asc, `created_at` desc', $compiled['sql']);
        self::assertSame(['active', 'graduated', '%budi%', '%budi%'], $compiled['bindings']);
    }

    public function testEscapesLikeWildcards(): void
    {
        $query = ListQuery::fromRequest(
            new ServerRequest('GET', '/api/v1/students?q=50%25_siswa'),
            ['searchable' => ['name']],
        );

        $compiled = $query->apply($this->connection()->table('students'))->toSql();

        self::assertSame(['%50\\%\\_siswa%'], $compiled['bindings']);
    }

    public function testRejectsUnknownSortColumn(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('tidak diizinkan');

        ListQuery::fromRequest(
            new ServerRequest('GET', '/api/v1/students?sort=password'),
            ['sortable' => ['name']],
        );
    }

    public function testRejectsUnknownFilter(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Filter');

        ListQuery::fromRequest(
            new ServerRequest('GET', '/api/v1/students?filter%5Bsecret%5D=1'),
            ['filterable' => ['status']],
        );
    }

    public function testRejectsSearchWhenEndpointDoesNotSupportIt(): void
    {
        $this->expectException(ApiException::class);

        ListQuery::fromRequest(new ServerRequest('GET', '/api/v1/students?q=budi'));
    }

    public function testClampsPagination(): void
    {
        $query = ListQuery::fromRequest(
            new ServerRequest('GET', '/api/v1/students?page=0&per_page=500'),
            ['max_per_page' => 50],
        );

        self::assertSame(1, $query->page);
        self::assertSame(50, $query->perPage);
    }

    public function testMetaDescribesTheQuery(): void
    {
        $query = ListQuery::fromRequest(
            new ServerRequest('GET', '/api/v1/students?sort=-name&filter%5Bstatus%5D=active&q=budi'),
            ['sortable' => ['name'], 'filterable' => ['status'], 'searchable' => ['name']],
        );

        $meta = $query->meta(new Paginator([], 0, 15, 1));

        self::assertSame(['-name'], $meta['sort']);
        self::assertSame(['status' => 'active'], $meta['filters']);
        self::assertSame('budi', $meta['search']);
        self::assertSame(1, $meta['pagination']['last_page']);
    }

    private function connection(): Connection
    {
        return new Connection([
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'unused',
            'username' => 'root',
            'password' => '',
        ], 'test');
    }
}
