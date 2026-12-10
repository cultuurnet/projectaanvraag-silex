<?php

namespace App\Security;

use JsonSerializable;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A user that logged in through publiq-platform.
 *
 * The JSON matches the Silex CultuurNet\ProjectAanvraag\User\User, which only contains the non-empty values.
 */
final class User implements UserInterface, JsonSerializable
{
    public const ROLE_ADMINISTRATOR = 'administrator';

    private string $id;

    private string $nick;

    /**
     * @var string[]
     */
    private array $legacyRoles;

    /**
     * @param string[] $legacyRoles Roles from user_roles.yml plus "uitid_user", as in Silex.
     */
    public function __construct(string $id, string $nick, array $legacyRoles)
    {
        $this->id = $id;
        $this->nick = $nick;
        $this->legacyRoles = $legacyRoles;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getNick(): string
    {
        return $this->nick;
    }

    /**
     * @return string[]
     */
    public function getLegacyRoles(): array
    {
        return $this->legacyRoles;
    }

    public function isAdmin(): bool
    {
        return in_array(self::ROLE_ADMINISTRATOR, $this->legacyRoles, true);
    }

    /**
     * @return string[]
     */
    public function getRoles(): array
    {
        return $this->isAdmin() ? ['ROLE_USER', 'ROLE_ADMIN'] : ['ROLE_USER'];
    }

    public function getPassword(): ?string
    {
        return null;
    }

    public function getSalt(): ?string
    {
        return null;
    }

    public function eraseCredentials(): void
    {
    }

    public function getUsername(): string
    {
        return $this->getUserIdentifier();
    }

    public function getUserIdentifier(): string
    {
        return $this->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return array_filter(
            [
                'roles' => $this->legacyRoles,
                'isAdmin' => $this->isAdmin(),
                'id' => $this->id,
                'nick' => $this->nick,
            ],
            static function ($value): bool {
                return !empty($value);
            }
        );
    }
}
