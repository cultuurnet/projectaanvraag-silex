<?php

namespace App\Project;

/**
 * Port of the Silex CultuurNet\ProjectAanvraag\Project\Command\ImportProject.
 */
final class ImportProject
{
    public string $platformUuid;

    public string $userId;

    public string $name;

    public string $description;

    public int $groupId;

    public ?string $testApiKeySapi3;

    public ?string $liveApiKeySapi3;

    public string $testClientId;

    public string $liveClientId;

    public string $state;

    public function __construct(
        string $platformUuid,
        string $userId,
        string $name,
        string $description,
        int $groupId,
        ?string $testApiKeySapi3,
        ?string $liveApiKeySapi3,
        string $testClientId,
        string $liveClientId,
        string $state
    ) {
        $this->platformUuid = $platformUuid;
        $this->userId = $userId;
        $this->name = $name;
        $this->description = $description;
        $this->groupId = $groupId;
        $this->testApiKeySapi3 = $testApiKeySapi3;
        $this->liveApiKeySapi3 = $liveApiKeySapi3;
        $this->testClientId = $testClientId;
        $this->liveClientId = $liveClientId;
        $this->state = $state;
    }
}
