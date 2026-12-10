<?php

namespace CultuurNet\ProjectAanvraag\IntegrationType;

use CultuurNet\ProjectAanvraag\IntegrationType\Controller\IntegrationTypeController;
use CultuurNet\ProjectAanvraag\Sentry\UnusedRouteReporter;
use Silex\Api\ControllerProviderInterface;
use Silex\Application;
use Silex\ControllerCollection;

class IntegrationTypeControllerProvider implements ControllerProviderInterface
{
    public function connect(Application $app)
    {
        $app['integration_types_controller'] = function (Application $app) {
            return new IntegrationTypeController($app['integration_types.storage']);
        };

        /* @var ControllerCollection $controllers */
        $controllers = $app['controllers_factory'];
        // TODO: Believed to be unused. Remove during the Symfony migration if Sentry reports no calls.
        $controllers->get('/', 'integration_types_controller:listing')
            ->before(new UnusedRouteReporter());

        return $controllers;
    }
}
