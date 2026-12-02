<?php

namespace CultuurNet\ProjectAanvraag\Coupon;

use CultuurNet\ProjectAanvraag\Coupon\Controller\CouponController;
use CultuurNet\ProjectAanvraag\Sentry\UnusedRouteReporter;
use Silex\Api\ControllerProviderInterface;
use Silex\Application;
use Silex\ControllerCollection;

/**
 * Provides controllers for coupons.
 */
class CouponControllerProvider implements ControllerProviderInterface
{
    public function connect(Application $app)
    {
        $app['coupon_controller'] = function (Application $app) {
            return new CouponController($app['coupon_importer'], $app['security.authorization_checker']);
        };

        /* @var ControllerCollection $controllers */
        $controllers = $app['controllers_factory'];
        // TODO: Believed to be unused. Remove during the Symfony migration if Sentry reports no calls.
        $unusedRouteReporter = new UnusedRouteReporter();
        $controllers->get('/', 'coupon_controller:importCoupons')
            ->before($unusedRouteReporter);
        $controllers->post('/', 'coupon_controller:importCoupons')
            ->before($unusedRouteReporter);

        return $controllers;
    }
}
