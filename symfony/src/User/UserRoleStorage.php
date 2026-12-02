<?php

namespace App\User;

use Symfony\Component\Yaml\Yaml;

/**
 * Reads the user roles from the user_roles.yml that is shared with the Silex app.
 */
final class UserRoleStorage
{
    private string $configFilePath;

    /**
     * @var array<string, string[]>|null
     */
    private ?array $userRoles = null;

    public function __construct(string $configFilePath)
    {
        $this->configFilePath = $configFilePath;
    }

    /**
     * @return string[]
     */
    public function getRolesByUserId(string $userId): array
    {
        $roles = [];
        foreach ($this->getUserRoles() as $role => $ids) {
            if (in_array($userId, $ids, true)) {
                $roles[] = $role;
            }
        }

        return $roles;
    }

    /**
     * @return array<string, string[]>
     */
    private function getUserRoles(): array
    {
        if ($this->userRoles === null) {
            $this->userRoles = [];

            $config = is_file($this->configFilePath) ? Yaml::parseFile($this->configFilePath) : null;
            foreach ($config['user_roles'] ?? [] as $role => $ids) {
                $this->userRoles[(string) $role] = array_map('strval', (array) $ids);
            }
        }

        return $this->userRoles;
    }
}
