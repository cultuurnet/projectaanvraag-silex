<?php

namespace App\Controller;

use App\LegacyWidget\LegacyWidgetContainer;
use CultuurNet\ProjectAanvraag\ShareProxy\Converter\OfferCbidConverter;
use CultuurNet\SearchV3\ValueObjects\Offer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Port of the Silex ShareProxyController: the page that social media show for a shared event. It has the
 * Open Graph tags of the event and sends visitors on to the page in ?origin.
 *
 * The event is looked up by the shared Silex OfferCbidConverter, the page is the Silex template.
 */
final class ShareProxyController
{
    private LegacyWidgetContainer $legacyWidgets;

    private bool $disableSocialSharing;

    public function __construct(LegacyWidgetContainer $legacyWidgets, bool $disableSocialSharing)
    {
        $this->legacyWidgets = $legacyWidgets;
        $this->disableSocialSharing = $disableSocialSharing;
    }

    public function socialShareProxy(Request $request, string $offer): Response
    {
        // Like the Silex route converter, the event is looked up first: an unknown event is a 404.
        /** @var Offer $event */
        $event = (new OfferCbidConverter($this->legacyWidgets->get('search_api')))->convert($offer);

        if ($this->disableSocialSharing) {
            return new Response('', 404);
        }

        $langcode = 'nl';
        $origin = $request->query->get('origin');

        /** @var Environment $twig */
        $twig = $this->legacyWidgets->get('twig');

        return new Response($twig->render(
            'share-proxy/share-proxy.html.twig',
            [
                // Events always have a name; without one Silex failed with an error.
                'name' => $event->getName() !== null ? $event->getName()->getValueForLanguage($langcode) : '',
                'description' => $event->getDescription() !== null
                    ? $event->getDescription()->getValueForLanguage($langcode)
                    : '',
                'image' => $event->getImage(),
                'url' => $origin ?: '',
                'request_url' => $request->getUri(),
            ]
        ));
    }
}
