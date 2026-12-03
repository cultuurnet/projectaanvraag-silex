<?php

namespace App\Controller;

use App\Exception\MissingRequiredFieldsException;
use App\Project\ImportProject;
use App\Project\ProjectImporter;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Port of the Silex CultuurNet\ProjectAanvraag\Project\Controller\ImportProjectController.
 *
 * publiq-platform calls this server-to-server whenever a widgets integration changes.
 */
final class ImportProjectController
{
    private const REQUIRED_FIELDS = ['userId', 'name', 'summary', 'groupId', 'testClientId', 'liveClientId', 'state'];

    private ProjectImporter $projectImporter;

    public function __construct(ProjectImporter $projectImporter)
    {
        $this->projectImporter = $projectImporter;
    }

    public function importProject(string $uuid, Request $request): JsonResponse
    {
        $posted = json_decode((string) $request->getContent());
        $posted = $posted instanceof \stdClass ? $posted : new \stdClass();

        // Like Silex: empty() decides, so "", 0 and "0" count as missing.
        $missing = array_values(array_filter(
            self::REQUIRED_FIELDS,
            static function (string $field) use ($posted): bool {
                return empty($posted->$field);
            }
        ));
        if ($missing !== []) {
            throw MissingRequiredFieldsException::forFields($missing);
        }

        if (filter_var($posted->groupId, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException('groupId must be an integer');
        }

        $this->projectImporter->import(new ImportProject(
            $uuid,
            (string) $posted->userId,
            (string) $posted->name,
            (string) $posted->summary,
            (int) $posted->groupId,
            self::optionalString($posted->testApiKeySapi3 ?? null),
            self::optionalString($posted->liveApiKeySapi3 ?? null),
            (string) $posted->testClientId,
            (string) $posted->liveClientId,
            (string) $posted->state
        ));

        return new JsonResponse();
    }

    /**
     * @param mixed $value
     */
    private static function optionalString($value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
