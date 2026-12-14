<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Http;

use Psr\Http\Message\ResponseInterface;
use SmileCore\Http\Response;
use SmileCore\View\Engine;

final class TestHomeController
{
    public function __construct(private readonly Engine $views)
    {
    }

    public function index(): ResponseInterface
    {
        return Response::html($this->views->render('home', [
            'name' => '<script>alert(1)</script>',
            'version' => 'test',
        ]));
    }
}
