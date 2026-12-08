<?php

namespace App\Tests\Strangler;

use App\Strangler\SymfonyRoutes;
use PHPUnit\Framework\TestCase;

final class SymfonyRoutesTest extends TestCase
{
    /**
     * @dataProvider symfonyRequests
     */
    public function testItSendsPortedRoutesToSymfony(string $method, string $uri, ?string $preflightMethod = null): void
    {
        $this->assertTrue(SymfonyRoutes::matches($method, $uri, $preflightMethod));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2?: string}>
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
            'project import preflight' => ['OPTIONS', '/project/2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f', 'POST'],
            'preflight with a lowercase method' => ['OPTIONS', '/project/42', 'get'],
            'widget types' => ['GET', '/widgets/api/widget-types'],
            'css stats' => ['GET', '/widgets/api/css-stats?url=https%3A%2F%2Fwww.example.com'],
            'layout javascript' => ['GET', '/widgets/layout/a1b2c3.js'],
            'layout javascript of the current version' => ['GET', '/widgets/layout/v3/a1b2c3.js'],
            'region autocomplete' => ['GET', '/widgets/autocomplete/regions/gent'],
            'region autocomplete in a language' => ['GET', '/widgets/autocomplete/regions/li%C3%A8ge/fr?callback=cb'],
            'upload' => ['POST', '/upload?CKEditorFuncNum=1'],
            'open project' => ['GET', '/project/2a6d2ab8-5c5e-4b3f-9d3e-1f0c1c2d3e4f/widget/?idToken=abc'],
            'share page' => ['GET', '/event/7438ac58-fb2b-4ddc-bbda-d2d3d61681c5?origin=https%3A%2F%2Fx.be'],
            'widget pages' => ['GET', '/widgets/api/project/42/widget-page'],
            'widget page' => ['GET', '/widgets/api/project/42/widget-page/a1b2c3'],
            'widget page preflight' => ['OPTIONS', '/widgets/api/project/42/widget-page/a1b2c3', 'GET'],
            'draft widget rendering' => ['GET', '/widgets/api/render/a1b2c3/w1/draft'],
            'published widget rendering' => ['GET', '/widgets/api/render/a1b2c3/w1?origin=https%3A%2F%2Fx.be'],
            'detail page rendering' => ['GET', '/widgets/api/render/a1b2c3/w1/detail?cdbid=abc'],
            'search results with facets' => ['GET', '/widgets/api/render/a1b2c3/w1/search-results-with-facets'],
            'tips embed rendering' => ['GET', '/widgets/api/render/a1b2c3/w1/tips-embed/abc%20def'],
            'widget page save' => ['PUT', '/widgets/api/project/42/widget-page'],
            'widget page save preflight' => ['OPTIONS', '/widgets/api/project/42/widget-page', 'PUT'],
            'widget page delete' => ['DELETE', '/widgets/api/project/42/widget-page/a1b2c3'],
            'widget page publish' => ['POST', '/widgets/api/project/42/widget-page/a1b2c3/publish'],
            'widget page publish preflight' => ['OPTIONS', '/widgets/api/project/42/widget-page/a1/publish', 'POST'],
            'widget page revert' => ['POST', '/widgets/api/project/42/widget-page/a1b2c3/revert'],
            'widget page upgrade' => ['POST', '/widgets/api/project/42/widget-page/a1b2c3/upgrade'],
        ];
    }

    /**
     * @dataProvider silexRequests
     */
    public function testItKeepsOtherRoutesOnSilex(string $method, string $uri, ?string $preflightMethod = null): void
    {
        $this->assertFalse(SymfonyRoutes::matches($method, $uri, $preflightMethod));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2?: string}>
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
            'open project with something after widget/' => ['GET', '/project/2a6d2ab8/widget/x'],
            'project activation' => ['GET', '/project/42/activate'],
            'user with another method' => ['POST', '/uitid/user'],
            'legacy OAuth login' => ['GET', '/culturefeed/oauth/connect'],
            'root' => ['GET', '/'],
            'empty' => ['GET', ''],
            'preflight for a method Silex handles' => ['OPTIONS', '/project/42', 'DELETE'],
            'widget page with a trailing slash' => ['PUT', '/widgets/api/project/42/widget-page/'],
            'other widget page action' => ['POST', '/widgets/api/project/42/widget-page/a1b2c3/copy'],
            'other render route' => ['GET', '/widgets/api/render/a1b2c3/w1/print'],
            'layout css' => ['GET', '/widgets/layout/a1b2c3.css'],
            'region autocomplete without a search' => ['GET', '/widgets/autocomplete/regions/'],
            'event list' => ['GET', '/event/'],
            'upload with another method' => ['GET', '/upload'],
            'layout javascript in another folder' => ['GET', '/widgets/layout/v2/a1b2c3.js'],
            'tips embed without cdbid' => ['GET', '/widgets/api/render/a1b2c3/w1/tips-embed/'],
        ];
    }
}
