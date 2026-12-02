<?php

namespace CultuurNet\ProjectAanvraag\Project;

use CultuurNet\ProjectAanvraag\Platform\PlatformClientInterface;
use CultuurNet\ProjectAanvraag\Project\Controller\ImportProjectController;
use CultuurNet\ProjectAanvraag\Project\Controller\OpenProjectController;
use CultuurNet\ProjectAanvraag\Project\Controller\ProjectController;
use CultuurNet\ProjectAanvraag\Sentry\UnusedRouteReporter;
use Silex\Api\ControllerProviderInterface;
use Silex\Application;
use Silex\ControllerCollection;

/**
 * @file
 */
class ProjectControllerProvider implements ControllerProviderInterface
{
    public function connect(Application $app)
    {
        $app['project_controller'] = function (Application $app) {
            return new ProjectController(
                $app['command_bus'],
                $app['project_service'],
                $app['security.authorization_checker'],
                $app['coupon_validator'],
                $app['legacy_insightly_client'],
                $app['insightly_client'],
                $app['use_new_insightly_instance']
            );
        };

        $app['import_project_controller'] = function (Application $app) {
            return new ImportProjectController($app['command_bus']);
        };

        $app['open_project_controller'] = function (Application $app) {
            return new OpenProjectController(
                $app['project_repository'],
                $app[PlatformClientInterface::class],
                $app['config']['widget_host']
            );
        };

        /* @var ControllerCollection $controllers */
        $controllers = $app['controllers_factory'];

        // TODO: Routes with the UnusedRouteReporter are believed to be unused. Remove them during the Symfony
        // migration if Sentry reports no calls.
        $unusedRouteReporter = new UnusedRouteReporter();

        $controllers->get('/', 'project_controller:getProjects')
            ->before($unusedRouteReporter);
        $controllers->get('/{id}', 'project_controller:getProject');
        $controllers->post('/', 'project_controller:createProject')
            ->before($unusedRouteReporter);
        $controllers->delete('/{id}', 'project_controller:deleteProject')
            ->before($unusedRouteReporter);
        $controllers->post('/{id}/request-activation', 'project_controller:requestActivation')
            ->before($unusedRouteReporter);
        $controllers->get('/{id}/activate', 'project_controller:activateProject')
            ->before($unusedRouteReporter);
        $controllers->get('/{id}/block', 'project_controller:blockProject')
            ->before($unusedRouteReporter);
        $controllers->put('/{id}/content-filter', 'project_controller:updateContentFilter')
            ->before($unusedRouteReporter);
        $controllers->get('/{id}/organisation', 'project_controller:getOrganisation')
            ->before($unusedRouteReporter);
        $controllers->put('/{id}/organisation', 'project_controller:updateOrganisation')
            ->before($unusedRouteReporter);

        $controllers->post('/{uuid}', 'import_project_controller:importProject');
        $controllers->post('/{uuid}/', 'import_project_controller:importProject')
            ->before($unusedRouteReporter);
        $controllers->get('/{uuid}/widget/', 'open_project_controller:openProject');

        return $controllers;
    }
}
