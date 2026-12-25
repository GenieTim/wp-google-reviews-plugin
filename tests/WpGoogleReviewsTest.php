<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use SKAgarwal\GoogleApi\PlacesApi;

/**
 * Renders the shortcode through the real Places client; only its HTTP handler is replaced.
 */
final class WpGoogleReviewsTest extends TestCase
{
    private const PLACE = [
        'name' => 'Café "Zürich"',
        'icon' => 'https://maps.gstatic.com/icon.png',
        'rating' => 4.5,
        'url' => 'https://maps.google.com/?cid=1',
        'reviews' => [['author_name' => 'Maria', 'rating' => 5, 'text' => 'Great']],
    ];

    /** @var array<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    protected function setUp(): void
    {
        $GLOBALS['wp_transients'] = [];
    }

    public function testShortcodeRendersPlaceDetails(): void
    {
        $html = $this->createPlugin(['status' => 'OK', 'result' => self::PLACE])
            ->output_google_reviews(['place-id' => 'some-place']);

        $this->assertSame(self::PLACE, $this->parseReviews($html)['result']);

        $this->assertCount(1, $this->history);
        $uri = $this->history[0]['request']->getUri();
        $this->assertSame('maps.googleapis.com', $uri->getHost());
        $this->assertSame('/maps/api/place/details/json', $uri->getPath());
        parse_str($uri->getQuery(), $query);
        $this->assertSame('test-key', $query['key']);
        $this->assertSame('some-place', $query['placeid']);
        $this->assertSame('de_CH', $query['language']);
        $this->assertSame('name,icon,photo,url,rating,reviews', $query['fields']);
    }

    public function testDetailsAreCached(): void
    {
        $plugin = $this->createPlugin(['status' => 'OK', 'result' => self::PLACE]);

        $first = $plugin->output_google_reviews(['place-id' => 'some-place']);
        $second = $plugin->output_google_reviews(['place-id' => 'some-place']);

        $this->assertSame($first, $second);
        $this->assertCount(1, $this->history);
    }

    public function testApiErrorsAreShownAndNotCached(): void
    {
        $html = $this->createPlugin(['status' => 'REQUEST_DENIED', 'error_message' => 'The API key is invalid.'])
            ->output_google_reviews(['place-id' => 'some-place']);

        $this->assertStringContainsString('Error: The API key is invalid.', $html);
        $this->assertSame([], $GLOBALS['wp_transients']);
    }

    public function testPlaceIdIsRequired(): void
    {
        $html = $this->createPlugin([])->output_google_reviews([]);

        $this->assertStringContainsString('Please enter a Google Place', $html);
        $this->assertCount(0, $this->history);
    }

    private function parseReviews(string $html): array
    {
        $this->assertSame(1, preg_match('/ data-reviews="([^"]*)"/', $html, $matches), $html);

        return json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, 512, JSON_THROW_ON_ERROR);
    }

    private function createPlugin(array $response): WpGoogleReviews
    {
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], json_encode($response))]));
        $stack->push(Middleware::history($this->history));
        $client = new Client(['handler' => $stack, 'base_uri' => PlacesApi::BASE_URL]);

        return new class ($client) extends WpGoogleReviews {
            public function __construct(private Client $client)
            {
                parent::__construct();
            }

            protected function create_places_api(string $api_key): PlacesApi
            {
                $api = parent::create_places_api($api_key);
                (new ReflectionProperty(PlacesApi::class, 'client'))->setValue($api, $this->client);

                return $api;
            }
        };
    }
}
