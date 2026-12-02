<?php

namespace App\IntegrationType;

use JsonSerializable;
use stdClass;

/**
 * Port of the Silex CultuurNet\ProjectAanvraag\IntegrationType\IntegrationType, as read from integration_types.yml.
 */
final class IntegrationType implements JsonSerializable
{
    public const ACTION_BUTTON_WIDGETS = 'widgets';

    /**
     * @var array<string, mixed>
     */
    private array $values;

    /**
     * @param array<string, mixed> $values In the order and with the defaults of the Silex IntegrationTypeStorage.
     */
    private function __construct(array $values)
    {
        $this->values = $values;
    }

    /**
     * @param int|string $id
     * @param array<string, mixed> $type One entry of integration_types.yml
     */
    public static function fromConfig($id, array $type): self
    {
        return new self([
            'id' => $id,
            'name' => !empty($type['name']) ? $type['name'] : null,
            'description' => !empty($type['description']) ? $type['description'] : null,
            'price' => !empty($type['price']) ? $type['price'] : null,
            'url' => !empty($type['url']) ? $type['url'] : null,
            'getStartedUrl' => !empty($type['get_started_url']) ? $type['get_started_url'] : null,
            'extraInfo' => !empty($type['extra_info']) ? $type['extra_info'] : null,
            'groupId' => !empty($type['group_id']) ? $type['group_id'] : null,
            'actionButton' => !empty($type['action_button']) ? $type['action_button'] : '',
            'sapiVersion' => !empty($type['sapi_version']) ? $type['sapi_version'] : '2',
            'selfService' => $type['self_service'] ?? true,
            'type' => !empty($type['type']) ? $type['type'] : 'output',
            'enableActivation' => $type['enable_activation'] ?? true,
            'uitIdPermissionGroups' => $type['uitid_permissions'] ?? [],
            'uitPasPermissionGroups' => $type['uitpas_permissions'] ?? [],
            // Silex keeps an Insightly value object here, which json_encode turns into an empty object.
            'insightlyIntegrationType' => !empty($type['insightly_integration_type']) ? new stdClass() : null,
        ]);
    }

    public function getActionButton(): string
    {
        return (string) $this->values['actionButton'];
    }

    /**
     * @return int|string
     */
    public function getSapiVersion()
    {
        return $this->values['sapiVersion'];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return array_filter(
            $this->values,
            static function ($value): bool {
                return !empty($value);
            }
        );
    }
}
