<?php

namespace CultuurNet\ProjectAanvraag\Widget\Twig;

use CultuurNet\ProjectAanvraag\Curatoren\CuratorenClient;
use CultuurNet\ProjectAanvraag\Uitpas\UitpasClient;
use CultuurNet\ProjectAanvraag\Widget\Translation\Service\FilterForKeyWithFallback;
use CultuurNet\ProjectAanvraag\Widget\Translation\Service\TranslateTerm;
use CultuurNet\SearchV3\ValueObjects\BookingAvailability;
use CultuurNet\SearchV3\ValueObjects\BookingInfo;
use CultuurNet\SearchV3\ValueObjects\Event;
use CultuurNet\SearchV3\ValueObjects\TranslatedString;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

class TwigPreprocessorBookingInfoTest extends TestCase
{
    /**
     * @var TwigPreprocessor
     */
    private $twigPreprocessor;

    public function setUp()
    {
        $translator = new Translator('nl');
        $translator->addLoader('yaml', new YamlFileLoader());
        $translator->addResource('yaml', __DIR__ . '/../../../locales/nl.yml', 'nl', 'messages');
        $translator->addResource('yaml', __DIR__ . '/../../../locales/when/nl.yml', 'nl', 'when');

        $this->twigPreprocessor = new TwigPreprocessor(
            $this->createMock(\Twig_Environment::class),
            new RequestStack(),
            $this->createMock(\CultureFeed::class),
            'https://social.example',
            new FilterForKeyWithFallback('nl'),
            $this->createMock(TranslateTerm::class),
            $translator,
            $this->createMock(CuratorenClient::class),
            $this->createMock(UitpasClient::class),
            false
        );
    }

    public function testShowsAWaitingListPerSoldOutDate()
    {
        $subEvents = [
            $this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Unavailable', 'https://waitinglist-1.example'),
            $this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', 'https://waitinglist-2.example'),
            $this->createSubEvent('2026-07-20T00:00', '2026-07-20T23:59', 'Unavailable', null),
        ];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertSame('https://tickets.example', $variables['booking_info']['url']['url']);
        $this->assertSame(
            [['date' => 'Maandag 6 juli 2026', 'url' => 'https://waitinglist-1.example']],
            $variables['booking_info']['waiting_lists']
        );
    }

    public function testHidesTheTicketLinkWhenEveryDateIsSoldOut()
    {
        $subEvents = [$this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Unavailable', 'https://waitinglist-1.example')];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertArrayNotHasKey('url', $variables['booking_info']);
        $this->assertCount(1, $variables['booking_info']['waiting_lists']);
    }

    public function testShowsAReservationLinkPerDateWhenTheLinksDiffer()
    {
        $subEvents = [
            $this->withBookingUrl($this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null), 'https://tickets-1.example', 'Reserveer plaatsen'),
            $this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', null),
            $this->withBookingUrl($this->createSubEvent('2026-07-20T00:00', '2026-07-20T23:59', 'Unavailable', null), 'https://tickets-3.example'),
        ];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertArrayNotHasKey('url', $variables['booking_info']);
        $bookingDates = $variables['booking_info']['booking_dates'];
        $this->assertSame('Reserveer plaatsen', $bookingDates['link_text']);
        $this->assertSame(['Maandag 6 juli 2026', 'Maandag 13 juli 2026'], array_column($bookingDates['dates'], 'date'));
        $this->assertSame(['https://tickets-1.example', 'https://tickets.example'], array_column($bookingDates['dates'], 'url'));
    }

    public function testAlwaysUsesTheLinkTextOfTheEvent()
    {
        $subEvents = [];
        foreach (['Koop tickets', 'Schrijf je in'] as $index => $linkText) {
            $subEvent = $this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null);
            $subEvents[] = $this->withBookingUrl($subEvent, 'https://tickets-' . $index . '.example', $linkText);
        }
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertSame('Reserveer plaatsen', $variables['booking_info']['booking_dates']['link_text']);
    }

    public function testUsesTheDefaultLinkTextForDatesWhenTheEventHasNoBookingInfo()
    {
        $subEvents = [
            $this->withBookingUrl($this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null), 'https://tickets-1.example', 'Koop tickets'),
            $this->withBookingUrl($this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', null), 'https://tickets-2.example', 'Koop tickets'),
        ];
        $event = new Event();
        $event->setSubEvents($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertSame('Reserveer plaatsen', $variables['booking_info']['booking_dates']['link_text']);
    }

    public function testUsesTheDefaultLinkTextWhenTheEventLinkHasNoText()
    {
        $bookingInfo = new BookingInfo();
        $bookingInfo->setUrl('https://tickets.example');
        $event = new Event();
        $event->setBookingInfo($bookingInfo);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertSame(['url' => 'https://tickets.example', 'label' => 'Reserveer plaatsen'], $variables['booking_info']['url']);
    }

    public function testHidesDatesWithoutALinkWhenTheEventHasNoLink()
    {
        $subEvents = [
            $this->withBookingUrl($this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null), 'https://tickets-1.example', 'Koop tickets'),
            $this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', null),
        ];
        $event = new Event();
        $event->setSubEvents($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertArrayNotHasKey('url', $variables['booking_info']);
        $this->assertSame(['Maandag 6 juli 2026'], array_column($variables['booking_info']['booking_dates']['dates'], 'date'));
    }

    public function testPrefersTheDateLinkOverTheEventLink()
    {
        $subEvents = [
            $this->withBookingUrl($this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null), 'https://tickets-1.example', 'Koop tickets'),
            $this->withBookingUrl($this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', null), 'https://tickets-1.example', 'Koop tickets'),
        ];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertSame(['url' => 'https://tickets-1.example', 'label' => 'Reserveer plaatsen'], $variables['booking_info']['url']);
        $this->assertArrayNotHasKey('booking_dates', $variables['booking_info']);
    }

    public function testFallsBackToTheEventLinkWhenNoDateHasALink()
    {
        $subEvents = [
            $this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null),
            $this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', null),
        ];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertSame(['url' => 'https://tickets.example', 'label' => 'Reserveer plaatsen'], $variables['booking_info']['url']);
        $this->assertArrayNotHasKey('booking_dates', $variables['booking_info']);
    }

    public function testCardShowsOnlyTheFirstDateLinkWithoutDates()
    {
        $subEvents = [
            $this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null),
            $this->withBookingUrl($this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', null), 'https://tickets-2.example'),
            $this->withBookingUrl($this->createSubEvent('2026-07-20T00:00', '2026-07-20T23:59', 'Unavailable', 'https://waitinglist.example'), 'https://tickets-3.example'),
        ];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingCardInfo($event, 'nl', $variables);

        $this->assertSame(['url' => ['url' => 'https://tickets-2.example', 'label' => 'Reserveer plaatsen']], $variables['booking_info']);
    }

    public function testCardSkipsSoldOutDates()
    {
        $subEvents = [
            $this->withBookingUrl($this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Unavailable', null), 'https://tickets-1.example'),
            $this->withBookingUrl($this->createSubEvent('2026-07-13T00:00', '2026-07-13T23:59', 'Available', null), 'https://tickets-2.example'),
        ];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingCardInfo($event, 'nl', $variables);

        $this->assertSame('https://tickets-2.example', $variables['booking_info']['url']['url']);
    }

    public function testCardShowsNoLinkWhenEveryDateIsSoldOut()
    {
        $subEvents = [$this->withBookingUrl($this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Unavailable', null), 'https://tickets-1.example')];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingCardInfo($event, 'nl', $variables);

        $this->assertArrayNotHasKey('url', $variables['booking_info']);
    }

    public function testCardShowsTheEventLinkWhenTheEventHasNoDates()
    {
        $event = $this->createEvent([]);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingCardInfo($event, 'nl', $variables);

        $this->assertSame(['url' => 'https://tickets.example', 'label' => 'Reserveer plaatsen'], $variables['booking_info']['url']);
    }

    public function testCardFallsBackToTheEventLink()
    {
        $subEvents = [$this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null)];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingCardInfo($event, 'nl', $variables);

        $this->assertSame(['url' => 'https://tickets.example', 'label' => 'Reserveer plaatsen'], $variables['booking_info']['url']);
    }

    public function testCardShowsNoLinkWhenThereIsNone()
    {
        $bookingInfo = new BookingInfo();
        $bookingInfo->setPhone('012 34 56 78');
        $event = new Event();
        $event->setBookingInfo($bookingInfo);
        $event->setSubEvents([$this->createSubEvent('2026-07-06T00:00', '2026-07-06T23:59', 'Available', null)]);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingCardInfo($event, 'nl', $variables);

        $this->assertSame(['phone' => '012 34 56 78'], $variables['booking_info']);
    }

    /**
     * @dataProvider dateProvider
     */
    public function testWaitingListDate(string $start, string $end, string $expectedDate)
    {
        $subEvents = [$this->createSubEvent($start, $end, 'Unavailable', 'https://waitinglist.example')];
        $event = $this->createEvent($subEvents);

        $variables = [];
        $this->twigPreprocessor->preprocessBookingInfo($event, 'nl', $variables);

        $this->assertSame($expectedDate, $variables['booking_info']['waiting_lists'][0]['date']);
    }

    public function dateProvider(): array
    {
        return [
            'whole day' => [
                '2026-12-05T00:00',
                '2026-12-05T23:59',
                'Zaterdag 5 december 2026',
            ],
            'one day with hours' => [
                '2026-12-05T10:00',
                '2026-12-05T16:00',
                'Zaterdag 5 december 2026 van 10:00 tot 16:00',
            ],
            'several whole days' => [
                '2026-11-30T00:00',
                '2026-12-06T23:59',
                'Van maandag 30 november 2026 tot en met zondag 6 december 2026',
            ],
            'several days with hours' => [
                '2026-11-30T09:00',
                '2026-12-04T16:00',
                'Van maandag 30 november 2026 om 09:00 tot en met vrijdag 4 december 2026 om 16:00',
            ],
        ];
    }

    private function createEvent(array $subEvents): Event
    {
        $bookingInfo = new BookingInfo();
        $bookingInfo->setUrl('https://tickets.example');
        $bookingInfo->setUrlLabel(new TranslatedString(['nl' => 'Reserveer plaatsen']));

        $event = new Event();
        $event->setBookingInfo($bookingInfo);
        $event->setSubEvents($subEvents);

        return $event;
    }

    private function createSubEvent(string $start, string $end, string $availability, ?string $waitingListUrl): Event
    {
        $brussels = new \DateTimeZone('Europe/Brussels');

        $subEvent = new Event();
        $subEvent->setStartDate(new \DateTime($start, $brussels));
        $subEvent->setEndDate(new \DateTime($end, $brussels));
        $subEvent->setBookingAvailability(new BookingAvailability($availability, $waitingListUrl));

        return $subEvent;
    }

    private function withBookingUrl(Event $subEvent, string $url, ?string $label = null): Event
    {
        $bookingInfo = new BookingInfo();
        $bookingInfo->setUrl($url);
        if ($label) {
            $bookingInfo->setUrlLabel(new TranslatedString(['nl' => $label]));
        }
        $subEvent->setBookingInfo($bookingInfo);

        return $subEvent;
    }
}
