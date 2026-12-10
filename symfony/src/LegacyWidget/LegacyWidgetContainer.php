<?php

namespace App\LegacyWidget;

use Pimple\Container;

/**
 * Gives access to the Silex widget rendering services, built on first use.
 */
final class LegacyWidgetContainer
{
    private LegacyWidgetContainerFactory $factory;

    private ?Container $container = null;

    public function __construct(LegacyWidgetContainerFactory $factory)
    {
        $this->factory = $factory;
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
