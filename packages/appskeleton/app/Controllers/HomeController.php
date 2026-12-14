<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use SmileCore\Foundation\Version;
use SmileCore\Http\Response;
use SmileCore\View\Engine;

final class HomeController
{
    public function __construct(private readonly Engine $views)
    {
    }

    public function index(): ResponseInterface
    {
        return Response::html($this->views->render('home', [
            'version' => Version::current(),
            'php' => PHP_VERSION,
        ]));
    }
}
