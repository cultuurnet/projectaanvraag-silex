<?php declare(strict_types=1);

namespace CultuurNet\ProjectAanvraag\Widget\Translation\Service;

use CultuurNet\SearchV3\ValueObjects\Term;
use Symfony\Component\Translation\TranslatorInterface;

class TranslateTerm
{
    /**
     * @var TranslatorInterface
     */
    private $translator;

    /**
     * @param TranslatorInterface|\Symfony\Contracts\Translation\TranslatorInterface $translator
     *   Untyped, because Silex (Symfony 3.4) and Symfony 5.4 use different translator interfaces.
     */
    public function __construct(
        $translator
    ) {
        $this->translator = $translator;
    }

    public function __invoke(Term $term, $preferredLanguage)
    {
        $translation = $this->translator->trans($term->getId(), [], $term->getDomain(), $preferredLanguage);
        // fallback logic -> return the original label if no translation
        // if found (translator returns input it was given)
        if ($translation === $term->getId()) {
            return $term->getLabel();
        }

        return $translation;
    }
}
