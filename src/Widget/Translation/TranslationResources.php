<?php

namespace CultuurNet\ProjectAanvraag\Widget\Translation;

use Symfony\Component\Translation\Loader\YamlFileLoader;

/**
 * The translation files of the widgets. Both the Silex and the Symfony app register them.
 */
final class TranslationResources
{
    /**
     * File (relative to the locales directory), locale and domain.
     */
    private const RESOURCES = [
        ['en.yml', 'en', 'messages'],
        ['fr.yml', 'fr', 'messages'],
        ['nl.yml', 'nl', 'messages'],
        ['de.yml', 'de', 'messages'],
        ['eventtype/fr.yml', 'fr', 'eventtype'],
        ['eventtype/en.yml', 'en', 'eventtype'],
        ['eventtype/nl.yml', 'nl', 'eventtype'],
        ['eventtype/de.yml', 'de', 'eventtype'],
        ['facets/fr.yml', 'fr', 'facets'],
        ['facets/en.yml', 'en', 'facets'],
        ['facets/nl.yml', 'nl', 'facets'],
        ['facets/de.yml', 'de', 'facets'],
        ['region/fr.yml', 'fr', 'region'],
        ['region/en.yml', 'en', 'region'],
        ['region/de.yml', 'de', 'region'],
        ['theme/fr.yml', 'fr', 'theme'],
        ['theme/en.yml', 'en', 'theme'],
        ['theme/nl.yml', 'nl', 'theme'],
        ['theme/de.yml', 'de', 'theme'],
        ['when/fr.yml', 'fr', 'when'],
        ['when/nl.yml', 'nl', 'when'],
        ['when/en.yml', 'en', 'when'],
        ['when/de.yml', 'de', 'when'],
        ['language-icons/fr.yml', 'fr', 'language-icons'],
        ['language-icons/nl.yml', 'nl', 'language-icons'],
        ['language-icons/en.yml', 'en', 'language-icons'],
    ];

    /**
     * @param \Symfony\Component\Translation\Translator $translator
     */
    public static function register($translator, string $localesDirectory)
    {
        $translator->addLoader('yaml', new YamlFileLoader());
        foreach (self::RESOURCES as list($file, $locale, $domain)) {
            $translator->addResource('yaml', $localesDirectory . '/' . $file, $locale, $domain);
        }
    }
}
