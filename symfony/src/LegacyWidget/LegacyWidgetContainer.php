<?php

namespace App\LegacyWidget;

use Pimple\Container;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Gives access to the Silex widget rendering services, built on first use.
 *
 * Some Silex services keep the request they were created for, so the container is built again for every request.
 */
final class LegacyWidgetContainer implements ResetInterface
{
    private LegacyWidgetContainerFactory $factory;

    private ?Container $container = null;

    public function __construct(LegacyWidgetContainerFactory $factory)
    {
        $this->factory = $factory;
    }

    public function reset(): void
    {
        $this->container = null;
    }

    /**
     * @return mixed
     */
    public function get(string $id)
    {
        if ($this->container === null) {
            $this->container = $this->factory->create();
        }

        return $this->container[$id];
    }
}
