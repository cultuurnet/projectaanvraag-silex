<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Logs a publiq-platform user in, by storing the session values that PlatformClient::validateToken() of
 * Silex stored, so both apps recognize the login (see SessionUserLoader).
 */
final class SessionLogin
{
    public function logIn(SessionInterface $session, string $idToken): void
    {
        $session->set(SessionUserLoader::MINIMAL_USER, $this->createMinimalUser($idToken));
        $session->set(SessionUserLoader::ID_TOKEN, $idToken);
    }

    /**
     * new CultuurNet\Auth\User($idToken, new TokenCredentials('token', 'secret')) of Silex.
     *
     * That class is not installed here, so this is its serialized form, read without loading any class.
     * PHP writes such an incomplete object back to the session as the original class.
     */
    private function createMinimalUser(string $idToken): object
    {
        $credentials = 'O:32:"CultuurNet\Auth\TokenCredentials":2:{'
            . $this->serializedProperty('token') . 's:5:"token";'
            . $this->serializedProperty('secret') . 's:6:"secret";}';

        $user = 'O:20:"CultuurNet\Auth\User":2:{'
            . $this->serializedProperty('id') . serialize($idToken)
            . $this->serializedProperty('tokenCredentials') . $credentials . '}';

        /** @var object $minimalUser */
        $minimalUser = unserialize($user, ['allowed_classes' => false]);

        return $minimalUser;
    }

    /**
     * The serialized name of a protected property.
     */
    private function serializedProperty(string $name): string
    {
        return serialize("\0*\0" . $name);
    }
}
