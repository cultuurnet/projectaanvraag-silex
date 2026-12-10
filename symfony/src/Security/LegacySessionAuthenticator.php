<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Authenticates every request with the login in the session that is shared with Silex.
 *
 * Responds like the Silex UiTIDListener when there is no valid login.
 */
final class LegacySessionAuthenticator extends AbstractAuthenticator
{
    private SessionUserLoader $sessionUserLoader;

    public function __construct(SessionUserLoader $sessionUserLoader)
    {
        $this->sessionUserLoader = $sessionUserLoader;
    }

    public function supports(Request $request): ?bool
    {
        return true;
    }

    public function authenticate(Request $request): Passport
    {
        $user = $this->sessionUserLoader->load($request->getSession());
        if ($user === null) {
            throw new UserNotFoundException('No valid login in the session.');
        }

        return new SelfValidatingPassport(
            new UserBadge(
                $user->getUserIdentifier(),
                static function () use ($user): User {
                    return $user;
                }
            )
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
    }
}
