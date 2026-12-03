<?php

namespace App\LegacyWidget;

use CultuurNet\ProjectAanvraag\Core\CacheProvider;
use CultuurNet\ProjectAanvraag\CuratorenAPI\CuratorenAPIServiceProvider;
use CultuurNet\ProjectAanvraag\SearchAPI\SearchAPIServiceProvider;
use CultuurNet\ProjectAanvraag\UitpasAPI\UitpasAPIServiceProvider;
use CultuurNet\ProjectAanvraag\Widget\EventListener\SearchResultsQueryAlterListener;
use CultuurNet\ProjectAanvraag\Widget\Translation\TranslationResources;
use CultuurNet\ProjectAanvraag\Widget\Translation\TranslationTwigExtension;
use CultuurNet\ProjectAanvraag\Widget\WidgetServiceProvider;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use Pimple\Container;
use SimpleBus\Message\Bus\Middleware\MessageBusSupportingMiddleware;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Translation\Translator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Builds the Pimple container with the widget rendering services of the Silex app (src/Widget).
 *
 * The rendering code is shared with Silex as is: it registers the same service providers, with the
 * settings ApplicationBase takes from config.yml, and the Symfony request stack.
 */
final class LegacyWidgetContainerFactory
{
    /**
     * @var array<string, mixed>
     */
    private array $config;

    private string $legacyRoot;

    private string $cacheDirectory;

    private RequestStack $requestStack;

    private RequestContext $requestContext;

    private LegacyProjectRepository $projectRepository;

    /**
     * @var callable|null
     */
    private $httpHandler;

    /**
     * @param array<string, mixed> $config The legacy.widget_rendering parameter.
     * @param callable|null $httpHandler A Guzzle handler for the API clients, for the tests.
     */
    public function __construct(
        array $config,
        string $legacyRoot,
        string $cacheDirectory,
        RequestStack $requestStack,
        RequestContext $requestContext,
        LegacyProjectRepository $projectRepository,
        ?callable $httpHandler = null
    ) {
        $this->config = $config;
        $this->legacyRoot = $legacyRoot;
        $this->cacheDirectory = $cacheDirectory;
        $this->requestStack = $requestStack;
        $this->requestContext = $requestContext;
        $this->projectRepository = $projectRepository;
        $this->httpHandler = $httpHandler;
    }

    public function create(): Container
    {
        // The widget types attach their javascript files from the Silex document root.
        if (!defined('WWW_ROOT')) {
            define('WWW_ROOT', realpath($this->legacyRoot . '/web'));
        }

        $config = $this->config;
        $searchApi = $config['search_api'];
        $curatorenApi = $config['curatoren_api'];
        $uitpasApi = $config['uitpas_api'];

        $container = new Container([
            // Debug mode in Silex writes the API calls to log files in the Silex app.
            'debug' => false,
            'cache_directory' => $this->cacheDirectory,
            'config' => [
                'holidays_api' => $config['holidays_api'],
                'social_host' => $config['social_host'],
                'features' => ['disable_social_sharing' => $config['disable_social_sharing']],
            ],
            'cache.redis' => $config['cache_redis'],
            'cache.annotations' => $config['annotations_cache'],
            'cache.odm_orm' => ['enabled' => false],
            'search_api.use_client_ids' => $searchApi['use_client_ids'] ?? false,
            'search_api.base_url' => $searchApi['live']['base_url'] ?? null,
            'search_api.api_key' => $searchApi['live']['api_key'] ?? null,
            'search_api.client_id' => $searchApi['live']['client_id'] ?? null,
            'search_api_test.base_url' => $searchApi['test']['base_url'] ?? null,
            'search_api_test.api_key' => $searchApi['test']['api_key'] ?? null,
            'search_api_test.client_id' => $searchApi['test']['client_id'] ?? null,
            'search_api.cache.enabled' => $searchApi['cache']['enabled'] ?? false,
            'search_api.cache.backend' => $searchApi['cache']['backend'] ?? 'filesystem',
            'search_api.cache.ttl' => $searchApi['cache']['ttl'] ?? 0,
            'uitpas_api.base_url' => $uitpasApi['live']['base_url'] ?? null,
            'uitpas_api.x_client_id' => $uitpasApi['live']['x_client_id'] ?? null,
            'uitpas_api_test.base_url' => $uitpasApi['test']['base_url'] ?? null,
            'uitpas_api_test.x_client_id' => $uitpasApi['test']['x_client_id'] ?? null,
            'uitpas_api.cache.enabled' => $uitpasApi['cache']['enabled'] ?? false,
            'uitpas_api.cache.backend' => $uitpasApi['cache']['backend'] ?? 'filesystem',
            'uitpas_api.cache.ttl' => $uitpasApi['cache']['ttl'] ?? 0,
            'curatoren_api.base_url' => $curatorenApi['live']['base_url'] ?? null,
            'curatoren_api_test.base_url' => $curatorenApi['test']['base_url'] ?? null,
            'curatoren_api.cache.enabled' => $curatorenApi['cache']['enabled'] ?? false,
            'curatoren_api.cache.backend' => $curatorenApi['cache']['backend'] ?? 'filesystem',
            'curatoren_api.cache.ttl' => $curatorenApi['cache']['ttl'] ?? 0,
            'region_json_location' => $searchApi['region-list'] ?? null,
            'google_tag_manager' => $config['google_tag_manager'],
        ]);

        $container['request_stack'] = $this->requestStack;
        $container['request_context'] = $this->requestContext;
        // Renderer::renderPage() looks up the project of the page.
        $container['project_repository'] = $this->projectRepository;

        $container['translator'] = function (): Translator {
            $translator = new Translator($this->config['locale']);
            $translator->setFallbackLocales(['nl']);
            TranslationResources::register($translator, $this->legacyRoot . '/locales');

            return $translator;
        };

        $container['twig'] = function (Container $container): Environment {
            // The options of the Silex TwigServiceProvider when debug is off.
            $twig = new Environment(new FilesystemLoader($this->legacyRoot . '/views'), [
                'charset' => 'UTF-8',
                'debug' => false,
                'strict_variables' => false,
                'cache' => $container['cache_directory'] . '/twig',
            ]);
            $twig->addExtension(new TranslationTwigExtension('nl', $container['translator']));

            return $twig;
        };

        // The event bus of Silex, with the only synchronous subscriber the widgets use.
        $container['event_bus'] = function (Container $container): MessageBusSupportingMiddleware {
            $listener = new SearchResultsQueryAlterListener($container['request_stack']);

            return new MessageBusSupportingMiddleware([
                new SearchResultsQueryAlterMiddleware($listener),
            ]);
        };

        $container->register(new CacheProvider());
        $container->register(new SearchAPIServiceProvider());
        $container->register(new UitpasAPIServiceProvider());
        $container->register(new CuratorenAPIServiceProvider());
        $container->register(new WidgetServiceProvider());

        if ($this->httpHandler !== null) {
            $this->replaceHttpHandler($container, $this->httpHandler);
        }

        return $container;
    }

    private function replaceHttpHandler(Container $container, callable $handler): void
    {
        foreach (['search_api', 'curatoren_api', 'uitpas_api'] as $api) {
            $this->replaceClientHandler($container, $api, $handler);
            $this->replaceClientHandler($container, $api . '_test', $handler);
        }
    }

    private function replaceClientHandler(Container $container, string $id, callable $handler): void
    {
        $container->extend($id, static function ($client) use ($handler) {
            $config = $client->getClient()->getConfig();
            $config['handler'] = HandlerStack::create($handler);
            $client->setClient(new Client($config));

            return $client;
        });
    }
}
