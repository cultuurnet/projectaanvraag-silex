<?php

namespace App\Tests\IntegrationType;

use App\IntegrationType\IntegrationTypeStorage;
use PHPUnit\Framework\TestCase;

final class IntegrationTypeStorageTest extends TestCase
{
    public function testItAppliesTheSilexDefaults(): void
    {
        $storage = new IntegrationTypeStorage(__DIR__ . '/../Fixtures/integration_types.yml');

        $type = $storage->load(1);

        $this->assertNotNull($type);
        $this->assertSame('', $type->getActionButton());
        $this->assertSame('2', $type->getSapiVersion());
        $this->assertSame(
            '{"id":1,"name":"Minimal","sapiVersion":"2","selfService":true,"type":"output","enableActivation":true}',
            json_encode($type)
        );
    }

    public function testItReturnsNullForAnUnknownType(): void
    {
        $storage = new IntegrationTypeStorage(__DIR__ . '/../Fixtures/integration_types.yml');

        $this->assertNull($storage->load(12345));
        $this->assertNull($storage->load(null));
    }
}
