<?php

namespace CultuurNet\ProjectAanvraag\Widget\Twig;

use CultuurNet\ProjectAanvraag\Utility\TextProcessingTrait;
use CultuurNet\ProjectAanvraag\Widget\Translation\Service\TranslateTerm;
use CultuurNet\ProjectAanvraag\Widget\Translation\Service\FilterForKeyWithFallback;
use CultuurNet\ProjectAanvraag\Curatoren\CuratorenClient;
use CultuurNet\ProjectAanvraag\Uitpas\UitpasClient;
use CultuurNet\ProjectAanvraag\Widget\AgeFilter\AgeFilterSelection;
use CultuurNet\SearchV3\ValueObjects\CalendarSummaryFormat;
use CultuurNet\SearchV3\ValueObjects\CalendarSummaryLanguage;
use CultuurNet\SearchV3\ValueObjects\Event;
use CultuurNet\SearchV3\ValueObjects\FacetResult;
use CultuurNet\SearchV3\ValueObjects\FacetResultItem;
use CultuurNet\SearchV3\ValueObjects\Faq;
use CultuurNet\SearchV3\ValueObjects\Offer;
use CultuurNet\SearchV3\ValueObjects\Place;
use CultuurNet\SearchV3\ValueObjects\Term;
use CultuurNet\SearchV3\ValueObjects\TranslatedAddress;
use CultuurNet\SearchV3\ValueObjects\TranslatedFaqs;
use CultuurNet\SearchV3\ValueObjects\TranslatedString;
use Guzzle\Http\Url;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Translation\TranslatorInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * A preproccesor service for widget twig templates.
 */
class TwigPreprocessor
{

    use TextProcessingTrait;

    /**
     * @var \Twig_Environment
     */
    protected $twig;

    /**
     * @var null|\Symfony\Component\HttpFoundation\Request
     */
    protected $request;

    /**
     * @var \CultureFeed
     */
    protected $cultureFeed;

    /**
     * @var string
     */
    protected $socialHost;

    /**
     * @var FilterForKeyWithFallback
     */
    private $filterForKeyWithFallback;

    /**
     * @var TranslateTerm
     */
    private $translateTerm;
    /**
     * @var TranslatorInterface
     */
    private $translator;

    /**
     * @var CuratorenClient
     */
    protected $curatorenClient;

    /**
     * @var UitpasClient
     */
    protected $uitpasClient;


    /**
     * @var array
     */
    private $fallbackImages;

    /**
     * bool
     */
    private $disableSocialSharing;

    /**
     * TwigPreprocessor constructor.
     * @param \Twig_Environment $twig
     * @param RequestContext $requestContext
     */
    public function __construct(
        \Twig_Environment $twig,
        RequestStack $requestStack,
        \CultureFeed $cultureFeed,
        string $socialHost,
        FilterForKeyWithFallback $translateWithFallback,
        TranslateTerm $translateTerm,
        TranslatorInterface $translator,
        CuratorenClient $curatorenClient,
        UitpasClient $uitpasClient,
        bool $disableSocialSharing
    ) {
        $this->twig = $twig;
        $this->request = $requestStack->getCurrentRequest();
        $this->cultureFeed = $cultureFeed;
        $this->socialHost = $socialHost;
        $this->filterForKeyWithFallback = $translateWithFallback;
        $this->translateTerm = $translateTerm;
        $this->translator = $translator;
        $this->curatorenClient = $curatorenClient;
        $this->uitpasClient = $uitpasClient;
        $this->disableSocialSharing = $disableSocialSharing;
        $this->fallbackImages = [];
    }



    /**
     * @param array $events
     *   List of events to preprocess.
     * @param $preferredLanguage
     *   Langcode of the result to show
     * @param array $detail_link_settings
     *   Settings for the links to a detail of every event.
     * @param AgeFilterSelection|null $ageFilter
     *   Ages or birth years selected in the age filter of the search form.
     * @return array
     */
    public function preprocessEventList(array $events, $preferredLanguage, array $settings, ?AgeFilterSelection $ageFilter = null)
    {
        $preprocessedEvents = [];
        foreach ($events as $event) {
            $preprocessedEvent = $this->preprocessEvent($event, $preferredLanguage, $settings['items']);
            $preprocessedEvent['partial_age_match'] = $ageFilter ? $this->formatPartialAgeMatch($event, $ageFilter, $preferredLanguage) : null;

            $linkType = 'query';
            $detailUrl = $this->request->query->get('origin', '');
            if (isset($settings['general']['detail_link'])) {
                $detailUrl = $settings['general']['detail_link']['url'] ?? $detailUrl;
                $linkType = $settings['general']['detail_link']['cdbid'] ?? $linkType;
            }

            $url = Url::factory($detailUrl);
            if ($linkType === 'url') {
                $url->addPath($preprocessedEvent['id']);
            } else {
                $query = $url->getQuery();
                $query['cdbid'] = $preprocessedEvent['id'];
                $url->setQuery($query);
            }

            $referer = parse_url($this->request->server->get('HTTP_REFERER'), PHP_URL_HOST);
            $query = $url->getQuery();
            $query['utm_source'] = urlencode($referer);
            $query['utm_medium'] = 'referral';
            $query['utm_campaign'] = 'widgets';

            $url->setQuery($query);

            $preprocessedEvent['detail_link'] = $url->__toString();

            $preprocessedEvents[] = $preprocessedEvent;
        }

        return $preprocessedEvents;
    }

    /**
     * Preprocess event data for twig templates..
     *
     * @param \CultuurNet\SearchV3\ValueObjects\Event $event
     * @param string $langcode
     * @param array $settings
     *   Settings for the event display
     * @return array
     */
    public function preprocessEvent(Event $event, string $langcode, array $settings)
    {
        $variables = [
            'id' => $event->getCdbid(),
            'name' => $this->translateStringWithFallback($event->getName(), $langcode, $event->getMainLanguage()),
            'description' => $this->translateStringWithFallback($event->getDescription(), $langcode, $event->getMainLanguage()),
            'where' => $event->getLocation() ? $this->preprocessPlace($event->getLocation(), $langcode) : null,
            'attendanceMode' => $event->getAttendanceMode(),
            'onlineUrl' => $event->getOnlineUrl(),
            'when_summary' => $this->formatEventDatesSummary($event, $langcode),
            'expired' => ($event->getEndDate() ? $event->getEndDate()->format('Y-m-d H:i:s') < date('Y-m-d H:i:s') : false),
            'organizer' => $this->translateOrganizerName($event, $langcode),
            'age_range' => ($event->getTypicalAgeRange() ? $this->formatAgeRange($event->getTypicalAgeRange(), $langcode) : null),
            'audience' => ($event->getAudience() ? $event->getAudience()->getAudienceType() : null),
            'children_only' => $event->isChildrenOnly(),
            'overnight_stay' => $this->formatOvernightStay($event, $langcode),
            'practical_hours' => $this->formatPracticalHours($event, $langcode),
            'themes' => $this->translateTerms($langcode, $event->getTermsByDomain('theme')),
            'labels' => $event->getLabels() ?? [],
            'hidden_labels' => $event->getHiddenLabels() ?? [],
            'vlieg' => $this->isVliegEvent($event),
            'uitpas' => $this->isUitpasEvent($event),
            'uitx' => $this->isUitxEvent($event),
            'museumpas' => $this->isMuseumpasEvent($event),
            'facilities' => $this->getFacilitiesWithPresentInformation($event),
            'typeId' => (count($event->getTermsByDomain('eventtype')) > 0) ? $event->getTermsByDomain('eventtype')[0]->getId() : null,
        ];
        $defaultImage = $this->getDefaultImage($settings['image']['default_image'], $variables['typeId']);
        $image = $event->getImage() ?? $defaultImage;
        if (!empty($image)) {
            $image = str_replace("http://", "https://", $image);
            $url = Url::factory($image);
            $query = $url->getQuery();
            $query['crop'] = $image === $defaultImage ? 'auto' : 'edges';
            $query['scale'] = 'both';
            $query['height'] = $settings['image']['height'];
            $query['width'] = $settings['image']['width'];
            $variables['image'] = $url->__toString();
        }

        $variables['image_description'] = 'Default UiT image';
        $variables['copyright'] = null;
        if ($event->getMainMediaObject()) {
            $variables['image_description'] = $event->getMainMediaObject()->getDescription();
            $variables['copyright'] = $event->getMainMediaObject()->getCopyrightHolder();
        }

        $variables['videos'] = [];
        if ($event->getVideos() && count($event->getVideos()) > 0) {
            $variables['videos'] = $event->getVideos();
        }

        $variables['summary'] = strip_tags($variables['description']);
        if (!empty($settings['description']['characters'])) {
            $originalSummary = $variables['summary'];
            $variables['summary'] = $this->createSummary($variables['summary'], $settings['description']['characters']);
            if (strlen($variables['summary']) < strlen($originalSummary)) {
                $variables['summary'] .= substr($variables['summary'], -1) === '.' ? '..' : '...';
            }
        }

        $variables['description'] = str_replace("\n", "<br/>", $variables['description']);
        $variables['description'] = $this->filterXss($variables['description']);

        $languageIconKeywords = [
            'één taalicoon' => 1,
            'twee taaliconen' => 2,
            'drie taaliconen' => 3,
            'vier taaliconen' => 4,
        ];

        // Search for language keywords.
        $totalLanguageIcons = [];
        $mergedLabels = array_merge($variables['labels'], $variables['hidden_labels']);
        if (!empty($mergedLabels)) {
            foreach ($languageIconKeywords as $keyword => $value) {
                if (in_array($keyword, $mergedLabels)) {
                    $totalLanguageIcons[] = $value;
                }
            }
        }

        $variables['language_icons'] = '';
        if ($totalLanguageIcons) {
            $variables['language_icons'] = $this->twig->render('widgets/search-results-widget/language-icons.html.twig', ['languageIcons' => $totalLanguageIcons, 'preferredLanguage' => $langcode]);
        }

        // Strip not allowed types.
        if (!empty($variables['labels']) && !empty($settings['labels']['limit_labels']) && $settings['labels']['limit_labels']['enabled']) {
            $allowedLabels = explode(', ', $settings['labels']['limit_labels']['labels']);
            $variables['labels'] = array_intersect($variables['labels'], $allowedLabels);
        }

        // Add types as first labels, if enabled.
        if (!empty($settings['type']['enabled'])) {
            $variables['type'] = $this->translateLabels($event->getTermsByDomain('eventtype'), $langcode);
        }

        if (!empty($settings['price_information'])) {
            $this->preprocessPriceInfo($event, $variables, $langcode);
        }

        $reservationInformation = $settings['reservation_information'] ?? null;
        if (is_array($reservationInformation) && !empty($reservationInformation['enabled'])) {
            $this->preprocessBookingCardInfo($event, $langcode, $variables);
        }

        if (!empty($settings['editorial_label']) && $settings['editorial_label']['enabled']) {
            $variables['editorial_label'] = $this->preprocessEditorialLabel($event->getCdbid(), $settings['editorial_label']);
        }

        return $variables;
    }

    /**
     * Preprocess an event detail page.
     *
     * @param Event $event
     * @param string $langcode
     * @param array $settings
     */
    public function preprocessEventDetail(Event $event, string $langcode, array $settings)
    {
        $variables = $this->preprocessEvent($event, $langcode, $settings);

        $variables['summary'] = '';
        if (!empty($settings['description']['characters'])) {
            $variables['summary'] = $this->createHtmlSummary($variables['description'], $settings['description']['characters']);
            if (strlen($variables['summary']) === strlen($variables['description'])) {
                $variables['summary'] = '';
            }
        }

        $variables['when_details'] = $this->formatEventDatesDetail($event, $langcode);

        // Directions are done via direct link too google.
        if ($event->getLocation()) {
            $directionData = '';
            if ($event->getLocation()->getGeo()) {
                $geoInfo = $event->getLocation()->getGeo();
                $directionData = $geoInfo->getLatitude() . ',' . $geoInfo->getLongitude();
            } else {
                $address = $event->getLocation()->getAddress();
                if ($translatedAddress = $address->getAddressForLanguage($langcode)) {
                    $directionData = $translatedAddress->getStreetAddress() . ' ' . $translatedAddress->getPostalCode() . ' ' . $translatedAddress->getAddressLocality();
                }
            }

            $variables['directions_link'] = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($directionData);
        }

        // Booking information.
        $this->preprocessBookingInfo($event, $langcode, $variables);

        // Frequently asked questions.
        $variables['faqs'] = $this->preprocessFaqs($event, $langcode);

        // Contact info.
        $variables['contact_info'] = [];
        $variables['links'] = [];
        if ($event->getContactPoint()) {
            $contactPoint = $event->getContactPoint();
            $variables['contact_info']['emails'] = $contactPoint->getEmails();
            $variables['contact_info']['phone_numbers'] = $contactPoint->getPhoneNumbers();
            $variables['links'] = $contactPoint->getUrls();
        }

        // Language links.
        $variables['language_switcher'] = [];
        $variables['share_links'] = [];
        if (!empty($_SERVER['HTTP_REFERER'])) {
            $url = Url::factory($_SERVER['HTTP_REFERER']);

            $query = $url->getQuery();
            $langcodes = array_keys($event->getName()->getValues());
            // Language switch links are based on the languages available for the title.
            foreach ($langcodes as $langcodeItem) {
                $query['langcode'] = $langcodeItem;
                $variables['language_switcher'][$langcodeItem] = '<a href="' . $url->__toString() . '">' . strtoupper($langcodeItem) . '</a>';
            }

            // Share links
            $shareUrl = Url::factory($this->socialHost . '/event/' . $event->getCdbid());
            $shareQuery = $shareUrl->getQuery();
            if (isset($_GET['origin'])) {
                $shareQuery['origin'] = $_GET['origin'];
            }

            if (!$this->disableSocialSharing) {
                $variables['share_links'] = [
                    'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($shareUrl->__toString()),
                    'twitter' => 'https://twitter.com/intent/tweet?text=' . urlencode($shareUrl->__toString()),
                ];
            }
        }

        $variables['uitpas_promotions'] = '';
        if ($variables['uitpas'] && !empty($settings['uitpas_benefits']) && $event->getOrganizer()) {
            $organizerName = $this->translateOrganizerName($event, $langcode);

            $organizerId = $event->getOrganizer()->getCdbid();

            try {
                $uitpasPromotions = $this->uitpasClient->searchRewards($organizerId, 4);
                $variables['uitpas_promotions'] = $this->twig->render(
                    'widgets/search-results-widget/uitpas-promotions.html.twig',
                    [
                        'promotions' => $this->preprocessUitpasPromotions($uitpasPromotions['member']),
                        'organizerName' => $organizerName,
                        'organizerUrlName' => $this->formatOrganizerUrlName($organizerName),
                        'organizerId' => $organizerId,
                    ]
                );
            } catch (\Exception $e) {
               // Silent fail.
            }
        }

        if ($variables['uitx'] && !empty($settings['icon_uitx'])) {
            $referer = parse_url($this->request->server->get('HTTP_REFERER'), PHP_URL_HOST);
            $utmSource= urlencode($referer);

                $variables['uitx_disclaimer'] = $this->twig->render(
                    'widgets/search-results-widget/uitx-disclaimer.html.twig',
                    [
                        'utmSource' => $utmSource,
                    ]
                );
        }

        // Load 'kansentarief' via culturefeed.
        if (!empty($settings['price_information'])) {
            $this->preprocessPriceInfo($event, $variables, $langcode);
        }

        if (!empty($settings['back_button']['url'])) {
            $variables['back_link'] = $settings['back_button']['url'];
        } else {
            $variables['back_link'] = 'javascript:history.go(-1);';
        }

        return $variables;
    }

    /**
     * Get the default image
     *
     * @param array $settings
     * @param string $eventTypeId
     * @return string $defaultImage
     */
    public function getDefaultImage($settings, $eventTypeId)
    {
        if (!$settings['enabled']) {
            return '';
        }

        if ($settings['type'] === 'uit') {
            return $this->request->getScheme() . '://media.uitdatabank.be/static/uit-placeholder.png';
        }

        if ($settings['type'] === 'theme') {
            if (empty($this->fallbackImages)) {
                $this->fallbackImages = Yaml::parse(file_get_contents(__DIR__ . '/../../../fallback_images.yml'));
            }

            foreach ($this->fallbackImages as $fallbackImage) {
                if ($fallbackImage['eventtype_id'] === $eventTypeId) {
                    return $fallbackImage['image'];
                }
            }
        }
        return '';
    }

    /**
     * Preprocess event articles
     *
     * @param array $articles
     * @param array $settings
     * @return array $articles
     */
    public function preprocessArticles($linkedArticles, $settings)
    {

        $articles = [];
        if (!empty($linkedArticles['hydra:member'])) {
            foreach ($linkedArticles['hydra:member'] as $article) {
                // Reduce text to max allowed characters
                $ellipsis = true;
                $maxChars = 200;
                $referer = parse_url($this->request->server->get('HTTP_REFERER'), PHP_URL_HOST);
                $utmParams = '?utm_source=' . urlencode($referer) . '&utm_medium=referral&utm_campaign=editorial-tools';
                $article['campaign_url'] = $article['url'] . $utmParams;
                $article['text'] =  $this->createSummary($article['text'], $maxChars, $ellipsis);
                $publisher = $this->formatPublisherLabel($article['publisher']);
                $showPublisher = in_array($publisher, $settings['publishers']);
                if (!$settings['limit_publishers'] || ($settings['limit_publishers'] && $showPublisher)) {
                   // only add articles of allowed publishers to array
                    $articles[] = $article;
                }
            }
        }
        return $articles;
    }

    /**
     * Preprocess the editorial label for search results
     * @param string $cdbid
     * @param string $settings
     * @return string|null
     */
    public function preprocessEditorialLabel($cdbid, $settings)
    {
        $articles = $this->curatorenClient->searchArticles($cdbid);

        if (empty($articles['hydra:member'])) {
            return null;
        }

        $publishers = [];
        $limitPublishers = $settings['limit_publishers'];

        foreach ($articles['hydra:member'] as $article) {
            $publisher = $article['publisher'];
            $showPublisher = in_array($publisher, $settings['publishers']);
            $publisherInArray = in_array($publisher, $publishers);
            if (!$limitPublishers || $showPublisher) {
                $publishers[] = $this->formatPublisherLabel($publisher);
            }
        }
        $publishers = array_unique($publishers);

        if (empty($publishers)) {
            return null;
        }

        $editorialLabelText = 'UiT-tip van ';
        $label = $editorialLabelText . implode(", ", $publishers);

        if (count($publishers) > 1) {
            $lastPublisher = array_pop($publishers);
            $label = $editorialLabelText . implode(", ", $publishers);
            $label .= ' en ' . $lastPublisher;
        }

        return $label;
    }

    /**
     * Format the publisher name for the UI
     * @param string $publisher
     * @return string
     */
    public function formatPublisherLabel($publisher)
    {
        switch (strtolower($publisher)) {
            case 'uit':
                return 'UiTinVlaanderen';
            case 'uitmetvlieg':
                return 'Vlieg';
            default:
                return $publisher;
        }
    }

    /**
     * Preprocess the uitpas promotions.
     * @param array $rawPromotions
     */
    public function preprocessUitpasPromotions($rawPromotions)
    {
        $promotions = [];

        foreach ($rawPromotions as $promotion) {
            $promotions[] = [
                'title' => $promotion['title'],
                'points' => $promotion['points'],
                'benefitURL' => 'https://www.uitpas.be/voordelen-zoeken#/voordelen/' . $promotion['id'],
            ];
        }

        return $promotions;
    }

    public function formatOrganizerUrlName($organizerName)
    {
        return str_replace(' ', '-', strtolower($organizerName));
    }

    /**
     * Preprocess the price information.
     *
     * @param Event $event
     * @param $variables
     * @param $preferredLanguage
     */
    public function preprocessPriceInfo(Event $event, &$variables, $preferredLanguage)
    {
        $variables['price'] = '';

        $prices = [];
        if ($event->getPriceInfo()) {
            $priceInfos = $event->getPriceInfo();
            foreach ($priceInfos as $priceInfo) {
                /** @var TranslatedString $priceName */
                $priceName = $priceInfo->getName();
                $translatedPriceName = $this->translateStringWithFallback($priceName, $preferredLanguage, $event->getMainLanguage());
                $priceAmount = $priceInfo->getPrice() > 0 ? '&euro; ' . (float) $priceInfo->getPrice() : $this->translator->trans('event_price_free', [], 'messages', $preferredLanguage);
                $priceAmount = str_replace('.', ',', $priceAmount);
                if ($priceInfo->getCategory() !== 'base') {
                    $prices[] = $translatedPriceName . ': ' . $priceAmount;
                } else {
                    $prices[] = $priceAmount;
                }
            }
        }

        if (count($prices)) {
            $variables['price'] = '<p>' . implode('</p><p>', array_unique($prices)) . '</p>';
        }
    }

    /**
     * Preprocess the booking information.
     *
     * @param Event $event
     * @param string $langcode
     * @param $variables
     */
    public function preprocessBookingInfo(Event $event, string $langcode, &$variables)
    {
        $this->preprocessBookingContactInfo($event, $variables);

        if (empty($event->getSubEvents())) {
            $this->setBookingUrl($this->getBookingUrl($event), $event, $langcode, $variables);
            return;
        }

        $this->preprocessBookingDates($event, $langcode, $variables);

        $waitingLists = $this->getWaitingLists($event, $langcode);
        if (!empty($waitingLists)) {
            $variables['booking_info']['waiting_lists'] = $waitingLists;
        }
    }

    public function preprocessBookingCardInfo(Event $event, string $langcode, array &$variables): void
    {
        $this->preprocessBookingContactInfo($event, $variables);

        $availableSubEvents = $this->getAvailableSubEvents($event);
        if (!empty($event->getSubEvents()) && empty($availableSubEvents)) {
            return;
        }

        $url = $this->getFirstBookingUrl($availableSubEvents) ?? $this->getBookingUrl($event);
        $this->setBookingUrl($url, $event, $langcode, $variables);
    }

    private function getAvailableSubEvents(Event $event): array
    {
        $availableSubEvents = [];
        foreach ($event->getSubEvents() ?? [] as $subEvent) {
            if (!$this->isSoldOut($subEvent)) {
                $availableSubEvents[] = $subEvent;
            }
        }

        return $availableSubEvents;
    }

    private function getFirstBookingUrl(array $events): ?string
    {
        foreach ($events as $event) {
            $url = $this->getBookingUrl($event);
            if ($url) {
                return $url;
            }
        }

        return null;
    }

    private function preprocessBookingContactInfo(Event $event, array &$variables): void
    {
        $variables['booking_info'] = [];
        $bookingInfo = $event->getBookingInfo();
        if (!$bookingInfo) {
            return;
        }

        if ($bookingInfo->getEmail()) {
            $variables['booking_info']['email'] = $bookingInfo->getEmail();
        }
        if ($bookingInfo->getPhone()) {
            $variables['booking_info']['phone'] = $bookingInfo->getPhone();
        }
    }

    private function setBookingUrl(?string $url, Event $event, string $langcode, array &$variables): void
    {
        if (!$url) {
            return;
        }

        $variables['booking_info']['url'] = [
            'url' => $url,
            'label' => $this->getLinkText($event, $langcode),
        ];
    }

    private function preprocessBookingDates(Event $event, string $langcode, array &$variables): void
    {
        $availableSubEvents = $this->getAvailableSubEvents($event);
        $bookingDates = [];
        foreach ($availableSubEvents as $subEvent) {
            $url = $this->getBookingUrl($subEvent) ?? $this->getBookingUrl($event);
            if (!$url) {
                continue;
            }

            $bookingDates[] = [
                'date' => $this->formatLocalDateRange($subEvent, $langcode),
                'url' => $url,
            ];
        }

        if (empty($bookingDates)) {
            return;
        }

        $urls = array_unique(array_column($bookingDates, 'url'));
        $everyDateHasTheSameUrl = count($urls) === 1 && count($bookingDates) === count($availableSubEvents);
        if ($everyDateHasTheSameUrl) {
            $this->setBookingUrl($bookingDates[0]['url'], $event, $langcode, $variables);
            return;
        }

        $variables['booking_info']['booking_dates'] = [
            'link_text' => $this->getLinkText($event, $langcode),
            'dates' => $bookingDates,
        ];
    }

    private function getBookingUrl(Event $event): ?string
    {
        $bookingInfo = $event->getBookingInfo();

        return $bookingInfo && $bookingInfo->getUrl() ? $bookingInfo->getUrl() : null;
    }

    private function getLinkText(Event $event, string $langcode): string
    {
        $bookingInfo = $event->getBookingInfo();
        $linkText = $bookingInfo ? $this->translateStringWithFallback($bookingInfo->getUrlLabel(), $langcode, $event->getMainLanguage()) : '';

        return $linkText ?: $this->translateLabel('event_booking_link', 'messages', $langcode);
    }

    private function getWaitingLists(Event $event, string $langcode): array
    {
        $waitingLists = [];
        foreach ($event->getSubEvents() as $subEvent) {
            if (!$this->isSoldOut($subEvent)) {
                continue;
            }

            $waitingListUrl = $subEvent->getBookingAvailability()->getWaitingListUrl();
            if (!$waitingListUrl) {
                continue;
            }

            $waitingLists[] = [
                'date' => $this->formatLocalDateRange($subEvent, $langcode),
                'url' => $waitingListUrl,
            ];
        }

        return $waitingLists;
    }

    private function isSoldOut(Event $event): bool
    {
        return $event->getBookingAvailability() !== null
            && $event->getBookingAvailability()->getType() === 'Unavailable';
    }

    /**
     * Preprocess the departure places for sending to a template.
     *
     * @param Place[] $departurePlaces
     */
    public function preprocessDeparturePlaces(array $departurePlaces, string $langcode): array
    {
        $places = [];
        foreach ($departurePlaces as $departurePlace) {
            $places[] = $this->preprocessPlace($departurePlace, $langcode);
        }

        return $places;
    }

    /**
     * Preprocess the frequently asked questions for sending to a template.
     *
     * @param Event $event
     * @return array
     */
    public function preprocessFaqs(Event $event, string $langcode)
    {
        $faqs = [];
        foreach ($event->getFaqs() as $translatedFaqs) {
            $faq = $this->translateFaqs($translatedFaqs, $langcode, $event->getMainLanguage());
            if (!$faq instanceof Faq || !$faq->getQuestion() || !$faq->getAnswer()) {
                continue;
            }

            $faqs[] = [
                'question' => strip_tags($faq->getQuestion()),
                'answer' => $this->filterXss(str_replace("\n", "<br/>", $faq->getAnswer())),
            ];
        }

        return $faqs;
    }

    /**
     * Preprocess facet for sending to a template (and check if one is active).
     *
     * @param FacetResult $facetResult
     * @param $type
     * @param $label
     * @param $activeValue
     * @param $preferredLanguage
     * @return array
     */
    public function preprocessFacet(FacetResult $facetResult, $type, $label, $activeValue, $preferredLanguage, bool $isRegionType = false)
    {
        $facet = [
            'type' => $type,
            'label' => $label,
            'count' => count($facetResult->getResults()),
        ];

        $facet += $this->getFacetOptions($facetResult->getResults(), $activeValue, $preferredLanguage, $isRegionType);

        return $facet;
    }

    /**
     * Get the list of facet options based on the given facet items.
     */
    private function getFacetOptions($facetItems, $activeValue, $preferredLanguage, bool $isRegionType = false)
    {
        $hasActive = false;
        $options = [];
        /** @var FacetResultItem $result */
        foreach ($facetItems as $result) {
            /** Ugly hack -> if it's region type than translate it */
            if ($isRegionType) {
                $name = $this->translateRegionFacetResultItemName($preferredLanguage, $result);
            } else {
                $name = $result->getName()->getValueForLanguage($preferredLanguage);
            }

            $option = [
                'value' => $result->getValue(),
                'count' => $result->getCount(),
                'name' => $name,
                'active' => isset($activeValue[$result->getValue()]),
                'children' => [],
            ];

            if ($option['active']) {
                $hasActive = true;
            }

            if ($result->getChildren()) {
                $option['children'] = $this->getFacetOptions($result->getChildren(), $activeValue, $preferredLanguage, $isRegionType);
                if ($option['children']['hasActive']) {
                    $hasActive = true;
                }
            }

            $options[] = $option;

            if ($isRegionType) {
                usort(
                    $options,
                    function ($a, $b) {
                        return $a['name'] <=> $b['name'];
                    }
                );
            }
        }

        return [
            'options' => $options,
            'hasActive' => $hasActive,
        ];
    }

    /**
     * Preprocess a custom facet (group filter) for sending to a template (and check which options are active)
     *
     * @param $filter
     * @param $index
     * @param $actives
     * @return array
     */
    public function preprocessCustomFacet($filter, $index, $actives)
    {
        $facet = [
            'type' => 'custom',
            'label' => $filter['label'] ?? '',
            'id' => $index,
            'count' => count($filter['options']),
            'options' => [],
        ];

        foreach ($filter['options'] as $i => $option) {
            $facet['options'][] = [
                'value' => $option['query'],
                'name' => $option['label'] ?? '',
                'active' => (isset($actives[$i]) ? true : false),
                'children' => [],
            ];
        }

        return $facet;
    }

    /**
     * Preprocess a place.
     * @param Place $place
     * @param $langcode
     */
    public function preprocessPlace(Place $place, $langcode)
    {
        $variables = [];
        $variables['name'] = $this->translateStringWithFallback($place->getName(), $langcode, $place->getMainLanguage());
        $variables['address'] = [];

        if ($address = $place->getAddress()) {
            /** @var TranslatedAddress $address */
            $translatedAddress = $this->translateAddress($address, $langcode, $place->getMainLanguage());
                $variables['address']['street'] = $translatedAddress->getStreetAddress() ?? '';
                $variables['address']['postalcode'] = $translatedAddress->getPostalCode() ?? '';
                $variables['address']['city'] = $translatedAddress->getAddressLocality() ?? '';
        }

        return $variables;
    }

    /**
     * Return fixed values for date facet (and check if one is active).
     *
     * @param $active
     * @return array
     */
    public function getDateFacet($active, $preferredLanguage = 'nl')
    {
        $facet = [
            'type' => 'when',
            'label' => 'Wanneer',
            'count' => 6,
            'options' => [],
        ];

        $options = [
            'today',
            'tomorrow',
            'thisweekend',
            'next7days',
            'next14days',
            'next30days',
        ];

        foreach ($options as $value) {
            $facet['options'][] = [
                'value' => $value,
                'name' =>  $this->translator->trans($value, [], 'when', $preferredLanguage),
                'active' => ($active == $value ? true : false),
                'children' => [],
            ];
        }

        return $facet;
    }

    protected function formatEventDatesSummary(Event $event, string $langcode): string
    {
        if ($event->getCalendarSummary() === null) {
            return '';
        }

        if ($event->getCalendarType() === Offer::CALENDAR_TYPE_MULTIPLE) {
            return $event->getCalendarSummary()->getSummary(
                new CalendarSummaryLanguage($langcode),
                new CalendarSummaryFormat('text', 'sm')
            );
        }

        return $event->getCalendarSummary()->getSummary(
            new CalendarSummaryLanguage($langcode),
            new CalendarSummaryFormat('text', 'md')
        );
    }

    protected function formatEventDatesDetail(Event $event, string $langcode): string
    {
        if ($event->getCalendarSummary() === null) {
            return '';
        }

        return $event->getCalendarSummary()->getSummary(
            new CalendarSummaryLanguage($langcode),
            new CalendarSummaryFormat('html', 'xl')
        );
    }

    /**
     * Format an age range value according to langcode.
     *
     * @param string $range
     * @param string $langcode
     * @return string
     */
    protected function formatAgeRange($range, string $langcode)
    {
        // Check for empty range values.
        if ($range == '-') {
            return null;
        }
        // Explode range on dash.
        $explRange = explode('-', $range);

        if (empty($explRange[1]) || $explRange[0] === $explRange[1]) {
            return $this->translator->trans('event_age_range_min', ['%min_age%'=>$explRange[0]], 'messages', $langcode);
        }

        if (empty($explRange[0])) {
            return $this->translator->trans('event_age_range_no_min', ['%max_age%'=>$explRange[1]], 'messages', $langcode);
        }

        // Build range string according to language.
        return $this->translator->trans('event_age_range', ['%min_age%'=>$explRange[0], '%max_age%'=>$explRange[1]], 'messages', $langcode);
    }

    protected function formatPartialAgeMatch(Event $event, AgeFilterSelection $ageFilter, string $langcode): ?string
    {
        $currentYear = (int) (new \DateTime('now', new \DateTimeZone('CET')))->format('Y');
        $suitableValues = $ageFilter->findPartialMatch($event, $currentYear);

        if (empty($suitableValues)) {
            return null;
        }

        $translationKey = $ageFilter->isBirthYears() ? 'event_partial_age_match_birth_year' : 'event_partial_age_match_age';

        return $this->translator->transChoice(
            $translationKey,
            count($suitableValues),
            ['%values%' => $this->formatNumberList($suitableValues)],
            'messages',
            $langcode
        );
    }

    /**
     * @param int[] $sortedNumbers
     */
    private function formatNumberList(array $sortedNumbers): string
    {
        $first = reset($sortedNumbers);
        $last = end($sortedNumbers);
        $isConsecutive = count($sortedNumbers) > 1 && $sortedNumbers === range($first, $last);

        return $isConsecutive ? $first . ' - ' . $last : implode(', ', $sortedNumbers);
    }

    /**
     * Check if event is considered a "Vlieg" event and return either
     * the minimum age or a boolean value.
     *
     * @param string $range
     * @param array $labels
     * @return bool|string
     */
    protected function isVliegEvent(Event $event)
    {
        $range = $event->getTypicalAgeRange();
        $labels = array_merge($event->getLabels(), $event->getHiddenLabels());
        $hasVliegLabel = count(array_intersect($labels, ['ook voor kinderen'])) > 0;

        // Check age range if there is one.
        if ($range) {
            // Return false if allAges
            if ($range === '0-' && !$hasVliegLabel) {
                return false;
            }
            // Check for empty range values.
            if ($range !== '-') {
                // Explode range on dash.
                $expRange = explode('-', $range);
                // Max age should be lower than 12
                if (isset($expRange[1]) && $expRange[0] > 11) {
                    return false;
                }
                // Min age should be lower than 12
                if ($expRange[0] < 12) {
                    return "$expRange[0]+";
                }
            }
        }

        // Check for certain labels that also determine "Vlieg" events.
        return  $hasVliegLabel ? '0+' : false;
    }

    protected function formatOvernightStay(Event $event, string $langcode): ?string
    {
        $values = [];
        foreach ($event->getSubEvents() ?: [$event] as $subEvent) {
            $values[] = $subEvent->hasOvernightStay();
        }

        $key = $this->getOvernightStayKey($values);
        if ($key === null) {
            return null;
        }

        return $this->translator->trans($key, [], 'messages', $langcode);
    }

    private function getOvernightStayKey(array $values): ?string
    {
        $withOvernightStay = in_array(true, $values, true);
        $withoutOvernightStay = in_array(false, $values, true);
        $notSet = in_array(null, $values, true);

        if (!$withOvernightStay && !$withoutOvernightStay) {
            return null;
        }

        if ($withOvernightStay) {
            return !$withoutOvernightStay && !$notSet
                ? 'event_overnight_stay_with'
                : 'event_overnight_stay_partly_with';
        }

        return !$notSet
            ? 'event_overnight_stay_without'
            : 'event_overnight_stay_partly_without';
    }

    protected function formatPracticalHours(Event $event, string $langcode): array
    {
        if (!in_array($event->getCalendarType(), [Offer::CALENDAR_TYPE_SINGLE, Offer::CALENDAR_TYPE_MULTIPLE], true)) {
            return [
                'activity' => null,
                'childcare' => null,
            ];
        }

        $subEvents = $event->getSubEvents() ?: [$event];
        $activityRanges = [];
        $childcareStarts = [];
        $childcareEnds = [];
        foreach ($subEvents as $subEvent) {
            if ($subEvent->getStartDate() && $subEvent->getEndDate()) {
                $activityRanges[] = [
                    $this->formatLocalTime($subEvent->getStartDate()),
                    $this->formatLocalTime($subEvent->getEndDate()),
                    $subEvent->getEndDate()->getTimestamp() - $subEvent->getStartDate()->getTimestamp() < 86400,
                ];
            }

            $childcare = $subEvent->getChildcare();
            if ($childcare && $childcare->getStart()) {
                $childcareStarts[] = $childcare->getStart();
            }

            if ($childcare && $childcare->getEnd()) {
                $childcareEnds[] = $childcare->getEnd();
            }
        }

        $isSeveralDays = $event->getCalendarType() === Offer::CALENDAR_TYPE_SINGLE
            && count($activityRanges) === 1
            && !$activityRanges[0][2];

        return [
            'activity' => $isSeveralDays
                ? $this->formatSeveralDaysHours($subEvents[0], $langcode)
                : $this->formatActivityHours($activityRanges, $langcode),
            'childcare' => $this->formatChildcareHours($childcareStarts, $childcareEnds, $langcode),
        ];
    }

    private function formatSeveralDaysHours(Event $subEvent, string $langcode): ?string
    {
        $start = $this->formatLocalTime($subEvent->getStartDate());
        $end = $this->formatLocalTime($subEvent->getEndDate());
        if ($start === '00:00' && $end === '23:59') {
            return null;
        }

        return $this->formatLocalWeekday($subEvent->getStartDate(), $langcode) . ' ' . $start
            . ' - ' . $this->formatLocalWeekday($subEvent->getEndDate(), $langcode) . ' ' . $end;
    }

    private function formatActivityHours(array $ranges, string $langcode): ?string
    {
        $starts = [];
        $sameDayEnds = [];
        $nextDayEnds = [];
        foreach ($ranges as [$start, $end, $withinADay]) {
            if ($end >= $start) {
                $starts[] = $start;
                $sameDayEnds[] = $end;
            } elseif ($withinADay) {
                $starts[] = $start;
                $nextDayEnds[] = $end;
            }
        }

        if (!$starts) {
            return null;
        }

        $start = min($starts);
        $end = max($nextDayEnds ?: $sameDayEnds);
        if ($start === '00:00' && $end === '23:59') {
            return null;
        }

        if ($start === $end) {
            return $this->translator->trans('event_hours_at', ['%time%' => $start], 'messages', $langcode);
        }

        return $start . ' - ' . $end;
    }

    private function formatChildcareHours(array $starts, array $ends, string $langcode): ?array
    {
        if ($starts && $ends) {
            return [
                'label' => 'event_hours_childcare',
                'hours' => min($starts) . ' - ' . max($ends),
            ];
        }

        if ($starts) {
            return [
                'label' => 'event_hours_childcare_before',
                'hours' => $this->translator->trans('event_hours_from', ['%time%' => min($starts)], 'messages', $langcode),
            ];
        }

        if ($ends) {
            return [
                'label' => 'event_hours_childcare_after',
                'hours' => $this->translator->trans('event_hours_until', ['%time%' => max($ends)], 'messages', $langcode),
            ];
        }

        return null;
    }

    private function formatLocalTime(\DateTime $date): string
    {
        return (clone $date)->setTimezone(new \DateTimeZone('Europe/Brussels'))->format('H:i');
    }

    private function formatLocalDate(\DateTime $date, string $langcode): string
    {
        $localDate = (clone $date)->setTimezone(new \DateTimeZone('Europe/Brussels'));
        $weekday = $this->translateLabel(strtolower($localDate->format('l')), 'when', $langcode);
        $month = $this->translateLabel(strtolower($localDate->format('F')), 'when', $langcode);

        return $weekday . ' ' . $localDate->format('j') . ' ' . $month . ' ' . $localDate->format('Y');
    }

    private function formatLocalDateRange(Event $subEvent, string $langcode): string
    {
        $startDate = $this->formatLocalDate($subEvent->getStartDate(), $langcode);
        $endDate = $this->formatLocalDate($subEvent->getEndDate(), $langcode);
        $startTime = $this->formatLocalTime($subEvent->getStartDate());
        $endTime = $this->formatLocalTime($subEvent->getEndDate());
        $isWholeDay = $startTime === '00:00' && $endTime === '23:59';
        $isOneDay = $startDate === $endDate;

        if ($isOneDay && $isWholeDay) {
            return $startDate;
        }

        if ($isOneDay) {
            return $startDate . ' ' . $this->translateLabel('time_range', 'when', $langcode, ['%start%' => $startTime, '%end%' => $endTime]);
        }

        if (!$isWholeDay) {
            $startDate = $this->translateLabel('date_at_time', 'when', $langcode, ['%date%' => $startDate, '%time%' => $startTime]);
            $endDate = $this->translateLabel('date_at_time', 'when', $langcode, ['%date%' => $endDate, '%time%' => $endTime]);
        }

        $dates = [
            '%start%' => $this->lowercaseWeekday($startDate, $langcode),
            '%end%' => $this->lowercaseWeekday($endDate, $langcode),
        ];

        return $this->translateLabel('date_range', 'when', $langcode, $dates);
    }

    private function lowercaseWeekday(string $date, string $langcode): string
    {
        if (!in_array($langcode, ['nl', 'fr'])) {
            return $date;
        }

        return mb_strtolower(mb_substr($date, 0, 1)) . mb_substr($date, 1);
    }

    private function formatLocalWeekday(\DateTime $date, string $langcode): string
    {
        $weekday = strtolower((clone $date)->setTimezone(new \DateTimeZone('Europe/Brussels'))->format('l'));

        return $this->translator->trans($weekday . '_short', [], 'when', $langcode);
    }

    /**
     * Check if event is considered an "Uitpas" event.
     *
     * @param \CultuurNet\SearchV3\ValueObjects\Event $event
     * @return bool
     */
    protected function isUitpasEvent(Event $event)
    {

        $labels = $event->getLabels();
        $labels = array_merge($labels, $event->getHiddenLabels());

        // Check for label values containing "Uitpas".
        if ($labels) {
            foreach ($labels as $label) {
                if (stripos($label, 'uitpas') !== false || stripos($label, 'paspartoe') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if event is considered an "UiTX" event.
     *
     * @param \CultuurNet\SearchV3\ValueObjects\Event $event
     * @return bool
     */
    protected function isUitxEvent(Event $event)
    {

        $labels = array_merge($event->getLabels(), $event->getHiddenLabels());

        // Check for label values containing "jongerentip".
        if ($labels) {
            foreach ($labels as $label) {
                if (stripos($label, 'jongerentip') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if event is considered an "Museumpas" event.
     *
     * @param \CultuurNet\SearchV3\ValueObjects\Event $event
     * @return bool
     */
    protected function isMuseumpasEvent(Event $event)
    {

        $labels = $event->getLabels();
        $labels = array_merge($labels, $event->getHiddenLabels());
        $museumPassLabels = ['museumPASSmusees', 'museumpassmusées', 'Museumpas'];

        if ($labels) {
            foreach ($labels as $label) {
                foreach ($museumPassLabels as $museumPassLabel) {
                    if (stripos($label, $museumPassLabel) !== false) {
                        return true;
                    }
                }
            }
        }
        return false;
    }


    /**
     * Return array of facilities enriched with present information
     *
     * @param \CultuurNet\SearchV3\ValueObjects\Event $event
     * @return array
     */
    protected function getFacilitiesWithPresentInformation(Event $event)
    {
        $presentFacilityIds = [];
        $hasFacilities = false;
        $facilities = $event->getTermsByDomain('facility');

        foreach ($facilities as $facility) {
            $presentFacilityIds[] = $facility->getId();
        }

        $allFacilities = Yaml::parse(file_get_contents(__DIR__ . '/../../../facilities.yml'));
        $enrichedFacilities = [];

        foreach ($allFacilities as $facility) {
            if (in_array($facility['id'], $presentFacilityIds)) {
                $facility['present'] = true;
                $hasFacilities = true;
            } else {
                $facility['present'] = false;
            }

            $enrichedFacilities[] = $facility;
        }

        if ($hasFacilities) {
            return $enrichedFacilities;
        } else {
            return [];
        }
    }

    protected function translateStringWithFallback(?TranslatedString $translatedString, $preferredLanguage, $mainLanguage = 'nl')
    {
        if ($translatedString === null) {
            return '';
        }
        return $this->filterForKeyWithFallback->__invoke($translatedString->getValues(), $preferredLanguage, $mainLanguage);
    }

    protected function translateFaqs(TranslatedFaqs $translatedFaqs, string $preferredLanguage, $mainLanguage = 'nl')
    {
        return $this->filterForKeyWithFallback->__invoke($translatedFaqs->getFaqs(), $preferredLanguage, $mainLanguage);
    }

    protected function translateAddress(TranslatedAddress $translatedAddress, string $prefferedLanguage, $mainLanguage = 'nl')
    {
        $invoke = $this->filterForKeyWithFallback->__invoke($translatedAddress->getAddresses(), $prefferedLanguage, $mainLanguage);
        return $invoke;
    }

    private function translateTerms($preferredLanguage, array $themes): array
    {
        $translatedThemes = [];
        foreach ($themes as $term) {
            $translatedThemes[] = $this->translateTerm->__invoke($term, $preferredLanguage);
        }
        return $translatedThemes;
    }

    private function translateLabels(array $terms, $preferredLanguage): array
    {
        $typeLabels = [];
        /** @var Term $term */
        foreach ($terms as $term) {
            $typeLabels[] = $this->translateTerm($preferredLanguage, $term);
        }

        return $typeLabels;
    }

    private function translateOrganizerName(Event $event, $preferredLanguage): ?string
    {
        if ($event->getOrganizer() === null || $event->getOrganizer()->getName() === null) {
            return null;
        }

        return $this->filterForKeyWithFallback->__invoke(
            $event->getOrganizer()->getName()->getValues(),
            $preferredLanguage
        );
    }

    private function translateTerm($preferredLanguage, Term $term): string
    {
        return $this->translateTerm->__invoke($term, $preferredLanguage);
    }

    /**
     * @param $preferredLanguage
     * @param FacetResultItem $result
     * @return mixed|string
     */
    private function translateRegionFacetResultItemName($preferredLanguage, FacetResultItem $result)
    {
        $translation = $this->translator->trans($result->getValue(), [], 'region', $preferredLanguage);

        if ($translation === $result->getValue()) {
            return $result->getName()->getValueForLanguage($preferredLanguage);
        }

        return $translation;
    }

    public function translateLabel(string $label, string $type, $preferredLanguage = 'nl', array $parameters = []): string
    {
        return $this->translator->trans($label, $parameters, $type, $preferredLanguage);
    }
}
