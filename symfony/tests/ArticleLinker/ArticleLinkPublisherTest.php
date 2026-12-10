<?php

namespace App\Tests\ArticleLinker;

use App\ArticleLinker\ArticleLinkPublisher;
use App\Tests\Fixtures\RecordingAmqpChannel;
use PHPUnit\Framework\TestCase;

final class ArticleLinkPublisherTest extends TestCase
{
    /**
     * @dataProvider silexRecordings
     */
    public function testItSendsWhatSilexSent(string $fixture, bool $disableDelay): void
    {
        $channel = new RecordingAmqpChannel();
        $publisher = new ArticleLinkPublisher($channel, 'main_exchange', $disableDelay);

        // The request of the recording: one tips embed with two cdbids.
        $url = 'https://www.example.com/agenda?cdbid=abc&taal=fr';
        $publisher->publish($url, 'a1b2-c3');
        $publisher->publish($url, 'd4e5-f6');

        /** @var list<array{0: string, 1: mixed}> $silexCalls */
        $silexCalls = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/article_links/' . $fixture),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $calls = json_decode((string) json_encode($channel->getCalls()), true);
        $this->assertSame($this->withExchangeFirst($silexCalls), $calls);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public function silexRecordings(): array
    {
        return [
            'delayed-message exchange' => ['silex_delayed.json', false],
            'topic exchange without delay' => ['silex_no_delay.json', true],
        ];
    }

    /**
     * Silex bound the queue of failed messages before it declared the exchange; Symfony declares the exchange first.
     *
     * @param list<array{0: string, 1: mixed}> $calls
     *
     * @return list<array{0: string, 1: mixed}>
     */
    private function withExchangeFirst(array $calls): array
    {
        $exchange = array_values(array_filter($calls, static function (array $call): bool {
            return $call[0] === 'exchange_declare';
        }));
        $others = array_values(array_filter($calls, static function (array $call): bool {
            return $call[0] !== 'exchange_declare';
        }));

        return array_merge($exchange, $others);
    }
}
