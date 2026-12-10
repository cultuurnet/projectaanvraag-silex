<?php

namespace App\Tests\Security;

use App\Platform\PlatformClientInterface;
use App\Security\SessionUserLoader;
use App\User\UserRoleStorage;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class SessionUserLoaderTest extends TestCase
{
    /**
     * @var array<string, array<string, string>|null>
     */
    private array $platformUsers = [];

    private SessionUserLoader $loader;

    protected function setUp(): void
    {
        $platformUsers = &$this->platformUsers;
        $platformClient = new class ($platformUsers) implements PlatformClientInterface {
            /**
             * @var array<string, array<string, string>|null>
             */
            private array $users;

            /**
             * @param array<string, array<string, string>|null> $users
             */
            public function __construct(array &$users)
            {
                $this->users = &$users;
            }

            public function getUserForToken(string $idToken): ?array
            {
                return $this->users[$idToken] ?? null;
            }

            public function isValidToken(string $idToken): bool
            {
                return isset($this->users[$idToken]);
            }

            public function hasAccessOnIntegration(string $idToken, string $integrationId): bool
            {
                return false;
            }
        };

        $this->loader = new SessionUserLoader(
            $platformClient,
            new UserRoleStorage(__DIR__ . '/../Fixtures/user_roles.yml')
        );
    }

    public function testItLoadsTheUserOfAValidLogin(): void
    {
        $this->platformUsers['token-123'] = ['sub' => 'auth0|editor', 'nickname' => 'jane'];

        $user = $this->loader->load($this->session('token-123'));

        $this->assertNotNull($user);
        $this->assertSame('auth0|editor', $user->getId());
        $this->assertSame('jane', $user->getNick());
        $this->assertSame(['editor', 'uitid_user'], $user->getLegacyRoles());
        $this->assertFalse($user->isAdmin());
    }

    public function testItMarksAdministrators(): void
    {
        $this->platformUsers['token-123'] = ['sub' => 'auth0|admin', 'nickname' => 'admin'];

        $user = $this->loader->load($this->session('token-123'));

        $this->assertNotNull($user);
        $this->assertSame(['administrator', 'editor', 'uitid_user'], $user->getLegacyRoles());
        $this->assertTrue($user->isAdmin());
    }

    public function testItNeedsTheMinimalUserInTheSession(): void
    {
        $this->platformUsers['token-123'] = ['sub' => 'auth0|editor', 'nickname' => 'jane'];
        $session = $this->session('token-123');
        $session->remove(SessionUserLoader::MINIMAL_USER);

        $this->assertNull($this->loader->load($session));
    }

    public function testItNeedsATokenThatPlatformAccepts(): void
    {
        $this->assertNull($this->loader->load($this->session('expired-token')));
    }

    public function testItNeedsAToken(): void
    {
        $session = $this->session('token-123');
        $session->remove(SessionUserLoader::ID_TOKEN);

        $this->assertNull($this->loader->load($session));
    }

    private function session(string $idToken): Session
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set(SessionUserLoader::MINIMAL_USER, new stdClass());
        $session->set(SessionUserLoader::ID_TOKEN, $idToken);

        return $session;
    }
}
