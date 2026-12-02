<?php

namespace CultuurNet\ProjectAanvraag\Upload;

use CultuurNet\ProjectAanvraag\Sentry\UnusedRouteReporter;
use Silex\Api\ControllerProviderInterface;
use Silex\Application;
use Silex\ControllerCollection;

class UploadControllerProvider implements ControllerProviderInterface
{
    public function connect(Application $app)
    {
        $app['upload_controller'] = function (Application $app) {
            return new UploadController();
        };

        /* @var ControllerCollection $controllers */
        $controllers = $app['controllers_factory'];

        // TODO: Believed to be unused. Remove during the Symfony migration if Sentry reports no calls.
        $controllers->post('upload', 'upload_controller:upload')
            ->before(new UnusedRouteReporter());

        return $controllers;
    }
}
