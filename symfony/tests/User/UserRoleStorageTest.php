<?php

namespace App\Tests\User;

use App\User\UserRoleStorage;
use PHPUnit\Framework\TestCase;

final class UserRoleStorageTest extends TestCase
{
    public function testItReturnsTheRolesOfAUser(): void
    {
        $storage = new UserRoleStorage(__DIR__ . '/../Fixtures/user_roles.yml');

        $this->assertSame(['administrator', 'editor'], $storage->getRolesByUserId('auth0|admin'));
        $this->assertSame(['editor'], $storage->getRolesByUserId('auth0|editor'));
        $this->assertSame([], $storage->getRolesByUserId('auth0|someone'));
    }

    public function testAMissingFileMeansNoRoles(): void
    {
        $storage = new UserRoleStorage(__DIR__ . '/does-not-exist.yml');

        $this->assertSame([], $storage->getRolesByUserId('auth0|admin'));
    }
}
