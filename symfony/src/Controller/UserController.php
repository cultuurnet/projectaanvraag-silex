<?php

namespace App\Controller;

use App\Security\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Security;

/**
 * Port of CultuurNet\UiTIDProvider\User\UserController (silex-uitid-provider).
 */
final class UserController
{
    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    public function getUser(): JsonResponse
    {
        /** @var User $user The firewall only lets logged-in users through. */
        $user = $this->security->getUser();

        return (new JsonResponse($user))->setPrivate();
    }

    public function logout(Request $request): Response
    {
        $request->getSession()->invalidate();

        return new Response();
    }
}
