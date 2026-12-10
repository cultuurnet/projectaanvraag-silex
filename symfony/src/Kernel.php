<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Resource\FileExistenceResource;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Yaml\Yaml;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * Path of the config.yml that is shared with the Silex app.
     */
    public function getLegacyConfigPath(): string
    {
        return dirname($this->getProjectDir()) . '/config.yml';
    }

    protected function configureContainer(
        ContainerConfigurator $container,
        LoaderInterface $loader,
        ContainerBuilder $builder
    ): void {
        $this->registerLegacyConfig($builder);

        $container->import('../config/{packages}/*.yaml');
        $container->import('../config/{packages}/' . $this->environment . '/*.yaml');
        $container->import('../config/services.yaml');
        $container->import('../config/{services}_' . $this->environment . '.yaml');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('../config/routes.yaml');
    }

    /**
     * Exposes values of the Silex config.yml as container parameters, so both apps run on one config file.
     */
    private function registerLegacyConfig(ContainerBuilder $builder): void
    {
        $path = $this->getLegacyConfigPath();
        $builder->addResource(new FileExistenceResource($path));

        $contents = '';
        $config = [];
        if (is_file($path)) {
            $builder->addResource(new FileResource($path));
            $contents = (string) file_get_contents($path);
            $config = Yaml::parse($contents) ?: [];
        }

        $builder->setParameter('legacy.platform_host', $config['platform_host'] ?? 'http://localhost');
        $builder->setParameter('legacy.cors.origins', $config['cors']['origins'] ?? []);
        $builder->setParameter('legacy.user_roles_path', dirname($this->getProjectDir()) . '/user_roles.yml');
        $builder->setParameter(
            'legacy.integration_types_path',
            dirname($this->getProjectDir()) . '/integration_types.yml'
        );
        $checkAccessOnPlatform = (bool) ($config['check_access_on_platform'] ?? false);
        $builder->setParameter('legacy.check_access_on_platform', $checkAccessOnPlatform);

        $database = $config['database']['default'] ?? [];
        $builder->setParameter('legacy.database.driver', $database['driver'] ?? 'pdo_mysql');
        $builder->setParameter('legacy.database.host', $database['host'] ?? 'localhost');
        $builder->setParameter('legacy.database.port', $database['port'] ?? null);
        $builder->setParameter('legacy.database.user', $database['user'] ?? null);
        $builder->setParameter('legacy.database.password', $database['password'] ?? null);
        $builder->setParameter('legacy.database.dbname', $database['dbname'] ?? null);
        $builder->setParameter('legacy.database.charset', $database['charset'] ?? null);

        // Silex connects without credentials, see ApplicationBase.
        $mongodb = $config['mongodb']['default'] ?? [];
        $builder->setParameter(
            'legacy.mongodb.uri',
            'mongodb://' . ($mongodb['host'] ?? 'localhost') . ':' . ($mongodb['port'] ?? 27017)
        );
        // Silex stores the widget pages in this database (the widget count of a project uses "widgets").
        $builder->setParameter('legacy.mongodb.dbname', $mongodb['dbname'] ?? 'widgets');
        $builder->setParameter('legacy.widget_rendering', [
            'locale' => $config['locale'] ?? 'nl',
            'social_host' => $config['social_host'] ?? '',
            'disable_social_sharing' => (bool) ($config['features']['disable_social_sharing'] ?? false),
            'google_tag_manager' => $config['google_tag_manager'] ?? null,
            'holidays_api' => $config['holidays_api'] ?? [],
            'search_api' => $config['search_api'] ?? [],
            'curatoren_api' => $config['curatoren_api'] ?? [],
            'uitpas_api' => $config['uitpas_api'] ?? [],
            'cache_redis' => $config['cache']['redis'] ?? [],
            'annotations_cache' => $config['annotations']['cache'] ?? ['enabled' => false],
        ]);
        $builder->setParameter('legacy.css_stats.timeout', (float) ($config['css_stats']['timeout'] ?? 5));
        // The RabbitMQ of the Silex consumer, for the article links.
        $rabbitmq = $config['rabbitmq'] ?? [];
        $builder->setParameter('legacy.rabbitmq.connection', [
            'host' => (string) ($rabbitmq['host'] ?? 'localhost'),
            'port' => (int) ($rabbitmq['port'] ?? 5672),
            'user' => (string) ($rabbitmq['user'] ?? 'guest'),
            'password' => (string) ($rabbitmq['password'] ?? 'guest'),
            'vhost' => (string) ($rabbitmq['vhost'] ?? '/'),
        ]);
        $builder->setParameter('legacy.rabbitmq.exchange', (string) ($rabbitmq['exchange'] ?? ''));
        $builder->setParameter('legacy.rabbitmq.disable_delay', (bool) ($rabbitmq['disable_delay'] ?? false));
        // Serves the javascript of version 2 widget pages.
        $builder->setParameter('legacy.legacy_host', (string) ($config['legacy_host'] ?? ''));
        $builder->setParameter(
            'legacy.disable_social_sharing',
            (bool) ($config['features']['disable_social_sharing'] ?? false)
        );
        // widget-beheer, where opening a project redirects to.
        $builder->setParameter('legacy.widget_host', (string) ($config['widget_host'] ?? ''));
        $builder->setParameter('legacy.sentry.dsn', $config['sentry']['dsn'] ?? null);
        $builder->setParameter('legacy.sentry.environment', $config['sentry']['environment'] ?? $this->environment);
        // config.yml has no dedicated secret, so derive one from its (secret) contents.
        $builder->setParameter('legacy.secret', hash('sha256', 'projectaanvraag-symfony' . $contents));
    }
}
