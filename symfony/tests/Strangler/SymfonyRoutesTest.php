<?php

namespace App\Tests\Strangler;

use App\Strangler\SymfonyRoutes;
use PHPUnit\Framework\TestCase;

final class SymfonyRoutesTest extends TestCase
{
    /**
     * @dataProvider symfonyRequests
     */
    public function testItSendsPortedRoutesToSymfony(string $method, string $uri): void
    {
        $this->assertTrue(SymfonyRoutes::matches($method, $uri));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function symfonyRequests(): array
    {
        return [
            'GET' => ['GET', '/symfony/health'],
            'lowercase method' => ['get', '/symfony/health'],
            'HEAD uses the GET routes' => ['HEAD', '/symfony/health'],
            'CORS preflight' => ['OPTIONS', '/symfony/health'],
            'query string is ignored' => ['GET', '/symfony/health?foo=bar'],
            'absolute URI' => ['GET', 'https://example.com/symfony/health'],
            'user' => ['GET', '/uitid/user'],
            'logout' => ['GET', '/uitid/logout'],
            'user preflight' => ['OPTIONS', '/uitid/user'],
            'project' => ['GET', '/project/42'],
            'project import' => ['POST', '/project/2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f'],
        ];
    }

    /**
     * @dataProvider silexRequests
     */
    public function testItKeepsOtherRoutesOnSilex(string $method, string $uri): void
    {
        $this->assertFalse(SymfonyRoutes::matches($method, $uri));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function silexRequests(): array
    {
        return [
            'other method' => ['POST', '/symfony/health'],
            'trailing slash' => ['GET', '/symfony/health/'],
            'prefix only' => ['GET', '/symfony/healthcheck'],
            'project list' => ['GET', '/project/'],
            'project import with trailing slash' => ['POST', '/project/2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f/'],
            'project creation' => ['POST', '/project/'],
            'open project' => ['GET', '/project/2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f/widget/'],
            'project activation' => ['GET', '/project/42/activate'],
            'user with another method' => ['POST', '/uitid/user'],
            'legacy OAuth login' => ['GET', '/culturefeed/oauth/connect'],
            'root' => ['GET', '/'],
            'empty' => ['GET', ''],
        ];
    }
}
