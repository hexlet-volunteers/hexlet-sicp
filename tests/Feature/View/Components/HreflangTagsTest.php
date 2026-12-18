<?php

namespace Tests\Feature\View\Components;

use App\View\Components\HreflangTags;
use Illuminate\Http\Request;
use LaravelLocalization;
use Mcamara\LaravelLocalization\LaravelLocalization as LaravelLocalizationService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HreflangTagsTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function localizedPageProvider(): array
    {
        return [
            'home in Russian' => ['/ru', 'http://localhost/ru', 'http://localhost/'],
            'home in English' => ['/', 'http://localhost/ru', 'http://localhost/'],
            'exercise in Russian' => [
                '/ru/exercises/1',
                'http://localhost/ru/exercises/1',
                'http://localhost/exercises/1',
            ],
            'exercise in English' => [
                '/exercises/1',
                'http://localhost/ru/exercises/1',
                'http://localhost/exercises/1',
            ],
        ];
    }

    #[DataProvider('localizedPageProvider')]
    public function testPageListsEveryLocaleIncludingItself(
        string $requestPath,
        string $expectedRuUrl,
        string $expectedEnUrl
    ): void {
        $this->bindRequest($requestPath);

        $html = (string) (new HreflangTags())->render()->render();

        $this->assertSame([
            'ru' => $expectedRuUrl,
            'en' => $expectedEnUrl,
            'x-default' => $expectedEnUrl,
        ], $this->hreflangUrls($html));
    }

    private function bindRequest(string $path): void
    {
        $this->app->instance('request', Request::create('http://localhost' . $path));
        $this->app->forgetInstance(LaravelLocalizationService::class);
        LaravelLocalization::clearResolvedInstance('laravellocalization');
        LaravelLocalization::setLocale();
    }

    /**
     * @return array<string, string>
     */
    private function hreflangUrls(string $html): array
    {
        preg_match_all(
            '/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)" \/>/',
            $html,
            $matches,
            PREG_SET_ORDER
        );

        $urls = [];
        foreach ($matches as $match) {
            $urls[$match[1]] = $match[2];
        }

        return $urls;
    }
}
