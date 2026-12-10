<?php

namespace App\Entity;

use App\IntegrationType\IntegrationType;
use DateTime;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use JsonSerializable;

/**
 * Port of the Silex CultuurNet\ProjectAanvraag\Entity\Project.
 *
 * Silex owns the "project" table and its schema.
 *
 * @ORM\Entity
 * @ORM\HasLifecycleCallbacks
 * @ORM\Table(name="project")
 */
class Project implements JsonSerializable
{
    /**
     * @ORM\Column(type="integer")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private ?int $id = null;

    /**
     * @ORM\Column(name="live_uid", type="string", length=255, nullable=true)
     */
    private ?string $userId = null;

    /**
     * @ORM\Column(name="test_uid", type="string", length=255, nullable=true)
     */
    private ?string $testUserId = null;

    /**
     * @ORM\Column(name="insightly_project_id", type="integer", nullable=true)
     */
    private ?int $insightlyProjectId = null;

    /**
     * @ORM\Column(name="project_id_insightly", type="integer", nullable=true)
     */
    private ?int $projectIdInsightly = null;

    /**
     * @ORM\Column(name="opportunity_id_insightly", type="integer", nullable=true)
     */
    private ?int $opportunityIdInsightly = null;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $name = null;

    /**
     * @ORM\Column(name="test_consumer_key", type="string", length=255, nullable=true)
     */
    private ?string $testConsumerKey = null;

    /**
     * @ORM\Column(name="live_consumer_key", type="string", length=255, nullable=true)
     */
    private ?string $liveConsumerKey = null;

    /**
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $groupId = null;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private string $status = '';

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $coupon = null;

    /**
     * @ORM\Column(type="datetime")
     */
    private DateTimeInterface $created;

    /**
     * @ORM\Column(type="datetime")
     */
    private DateTimeInterface $updated;

    /**
     * @ORM\Column(name="live_search_api3_key", type="string", length=255, nullable=true)
     */
    private ?string $liveApiKeySapi3 = null;

    /**
     * @ORM\Column(name="test_search_api3_key", type="string", length=255, nullable=true)
     */
    private ?string $testApiKeySapi3 = null;

    /**
     * @ORM\Column(name="live_client_id", type="string", length=255, nullable=true)
     */
    private ?string $liveClientId = null;

    /**
     * @ORM\Column(name="test_client_id", type="string", length=255, nullable=true)
     */
    private ?string $testClientId = null;

    /**
     * @ORM\Column(name="description", type="string", length=255, nullable=true)
     */
    private ?string $description = null;

    /**
     * @ORM\Column(name="platform_uuid", type="string", length=255, nullable=true)
     */
    private ?string $platformUuid = null;

    /**
     * Not stored: the integration type of the groupId, from integration_types.yml.
     */
    private ?IntegrationType $group = null;

    /**
     * Not stored: the number of widget pages of a widgets project.
     */
    private ?int $totalWidgets = null;

    /**
     * Not stored: the search API version of the integration type, as written in integration_types.yml.
     *
     * @var int|string|null
     */
    private $sapiVersion = null;

    private function __construct()
    {
        $this->created = new DateTime();
        $this->updated = new DateTime();
    }

    /**
     * A project for an integration on publiq-platform, see ProjectImporter.
     */
    public static function forPlatformIntegration(string $platformUuid, string $userId, int $groupId): self
    {
        $project = new self();
        $project->platformUuid = $platformUuid;
        $project->userId = $userId;
        $project->groupId = $groupId;

        return $project;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function setTestClientId(string $testClientId): void
    {
        $this->testClientId = $testClientId;
    }

    public function setLiveClientId(string $liveClientId): void
    {
        $this->liveClientId = $liveClientId;
    }

    public function setTestApiKeySapi3(string $testApiKeySapi3): void
    {
        $this->testApiKeySapi3 = $testApiKeySapi3;
    }

    public function setLiveApiKeySapi3(string $liveApiKeySapi3): void
    {
        $this->liveApiKeySapi3 = $liveApiKeySapi3;
    }

    /**
     * @ORM\PreUpdate
     */
    public function touch(): void
    {
        $this->updated = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    public function getGroupId(): ?int
    {
        return $this->groupId;
    }

    public function getPlatformUuid(): ?string
    {
        return $this->platformUuid;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getLiveConsumerKey(): ?string
    {
        return $this->liveConsumerKey;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getLiveApiKeySapi3(): ?string
    {
        return $this->liveApiKeySapi3;
    }

    public function getTestApiKeySapi3(): ?string
    {
        return $this->testApiKeySapi3;
    }

    public function getLiveClientId(): ?string
    {
        return $this->liveClientId;
    }

    public function getTestClientId(): ?string
    {
        return $this->testClientId;
    }

    public function setGroup(IntegrationType $group): void
    {
        $this->group = $group;
    }

    public function setTotalWidgets(int $totalWidgets): void
    {
        $this->totalWidgets = $totalWidgets;
    }

    /**
     * @param int|string $sapiVersion
     */
    public function setSapiVersion($sapiVersion): void
    {
        $this->sapiVersion = $sapiVersion;
    }

    /**
     * The UI requires an insightlyProjectId, so Silex falls back to the newer Insightly ids.
     */
    public function fillInsightlyProjectId(): void
    {
        if (!$this->insightlyProjectId && $this->opportunityIdInsightly) {
            $this->insightlyProjectId = $this->opportunityIdInsightly;
        }
        if (!$this->insightlyProjectId && $this->projectIdInsightly) {
            $this->insightlyProjectId = $this->projectIdInsightly;
        }
    }

    /**
     * Same keys, order and "leave out empty values" rule as the Silex entity, minus the values that Silex
     * copied from UiTiD v1 (CultureFeed) consumers: consumer secrets, logo, domain and contentFilter.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $json = array_filter(
            [
                'id' => $this->id,
                'userId' => $this->userId,
                'testUserId' => $this->testUserId,
                'insightlyProjectId' => $this->insightlyProjectId,
                'projectIdInsightly' => $this->projectIdInsightly,
                'opportunityIdInsightly' => $this->opportunityIdInsightly,
                'name' => $this->name,
                'testConsumerKey' => $this->testConsumerKey,
                'liveConsumerKey' => $this->liveConsumerKey,
                'status' => $this->status,
                'coupon' => $this->coupon,
                'created' => $this->created->getTimestamp(),
                'updated' => $this->updated->getTimestamp(),
                'liveApiKeySapi3' => $this->liveApiKeySapi3,
                'testApiKeySapi3' => $this->testApiKeySapi3,
                'liveClientId' => $this->liveClientId,
                'testClientId' => $this->testClientId,
                'description' => $this->description,
                'platformUuid' => $this->platformUuid,
                'group' => $this->group,
                'totalWidgets' => $this->totalWidgets,
                'sapiVersion' => $this->sapiVersion,
            ],
            static function ($value): bool {
                return !empty($value);
            }
        );

        // Silex always sends the timestamps, also when they are 0.
        $json['created'] = $this->created->getTimestamp();
        $json['updated'] = $this->updated->getTimestamp();

        return $json;
    }
}
