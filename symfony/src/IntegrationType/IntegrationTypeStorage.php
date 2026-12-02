<?php

namespace App\IntegrationType;

use Symfony\Component\Yaml\Yaml;

/**
 * Reads the integration_types.yml that is shared with the Silex app.
 */
final class IntegrationTypeStorage
{
    private string $configFilePath;

    /**
     * @var array<int|string, IntegrationType>|null
     */
    private ?array $integrationTypes = null;

    public function __construct(string $configFilePath)
    {
        $this->configFilePath = $configFilePath;
    }

    /**
     * @param int|string|null $id
     */
    public function load($id): ?IntegrationType
    {
        if ($this->integrationTypes === null) {
            $this->integrationTypes = [];

            $config = is_file($this->configFilePath) ? Yaml::parseFile($this->configFilePath) : null;
            foreach ($config['integration_types'] ?? [] as $typeId => $type) {
                $this->integrationTypes[$typeId] = IntegrationType::fromConfig($typeId, (array) $type);
            }
        }

        return $id !== null && $id !== '' ? $this->integrationTypes[$id] ?? null : null;
    }
}
