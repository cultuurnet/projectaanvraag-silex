<?php

namespace App\Security;

use App\Platform\PlatformClientInterface;
use App\User\UserRoleStorage;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Loads the user of the PHP session that Symfony shares with the Silex app.
 *
 * Port of the Silex UiTIDListener + CultuurNet\ProjectAanvraag\User\UserService: a user is logged in when the
 * session holds the minimal UiTID user, and its id token is still valid on publiq-platform.
 */
final class SessionUserLoader
{
    /**
     * Session keys written by the Silex app (UserSessionService and PlatformClient).
     */
    public const MINIMAL_USER = 'culturefeed_minimal_user';
    public const ID_TOKEN = 'id_token';

    private const ROLE_UITID_USER = 'uitid_user';

    private PlatformClientInterface $platformClient;

    private UserRoleStorage $userRoleStorage;

    public function __construct(PlatformClientInterface $platformClient, UserRoleStorage $userRoleStorage)
    {
        $this->platformClient = $platformClient;
        $this->userRoleStorage = $userRoleStorage;
    }

    public function load(SessionInterface $session): ?User
    {
        // The value is an object of a Silex class, so it can't be used here. Only its presence matters.
        if ($session->get(self::MINIMAL_USER) === null) {
            return null;
        }

        $idToken = $session->get(self::ID_TOKEN);
        $platformUser = $this->platformClient->getUserForToken(is_string($idToken) ? $idToken : '');
        if ($platformUser === null) {
            return null;
        }

        $id = (string) ($platformUser['sub'] ?? '');
        if ($id === '') {
            return null;
        }

        return new User(
            $id,
            (string) ($platformUser['nickname'] ?? ''),
            array_merge($this->userRoleStorage->getRolesByUserId($id), [self::ROLE_UITID_USER])
        );
    }
}
