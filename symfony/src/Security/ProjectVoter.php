<?php

namespace App\Security;

use App\Entity\Project;
use App\Platform\PlatformClientInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Port of the Silex CultuurNet\ProjectAanvraag\Voter\ProjectVoter.
 */
final class ProjectVoter extends Voter
{
    public const VIEW = 'view';
    public const EDIT = 'edit';
    public const ACTIVATE = 'activate';
    public const BLOCK = 'block';

    private PlatformClientInterface $platformClient;

    private RequestStack $requestStack;

    private bool $checkAccessOnPlatform;

    public function __construct(
        PlatformClientInterface $platformClient,
        RequestStack $requestStack,
        bool $checkAccessOnPlatform
    ) {
        $this->platformClient = $platformClient;
        $this->requestStack = $requestStack;
        $this->checkAccessOnPlatform = $checkAccessOnPlatform;
    }

    protected function supports(string $attribute, $subject): bool
    {
        return $subject instanceof Project
            && in_array($attribute, [self::VIEW, self::EDIT, self::ACTIVATE, self::BLOCK], true);
    }

    /**
     * @param Project $subject
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        // Administrators can do everything.
        if ($user->isAdmin()) {
            return true;
        }

        // Users can view and edit their own projects.
        if (in_array($attribute, [self::VIEW, self::EDIT], true) && $subject->getUserId() === $user->getId()) {
            return true;
        }

        $platformUuid = $subject->getPlatformUuid();
        if (!$this->checkAccessOnPlatform || $platformUuid === null) {
            return false;
        }

        $session = $this->requestStack->getSession();
        $idToken = $session->get(SessionUserLoader::ID_TOKEN);

        return $this->platformClient->hasAccessOnIntegration(is_string($idToken) ? $idToken : '', $platformUuid);
    }
}
