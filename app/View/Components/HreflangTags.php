<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;
use LaravelLocalization;

class HreflangTags extends Component
{
    public array $languageUrls = [];

    public function __construct()
    {
        $this->generateLanguageUrls();
    }

    private function generateLanguageUrls(): void
    {
        $this->languageUrls['ru'] = LaravelLocalization::getLocalizedURL('ru');
        $this->languageUrls['en'] = LaravelLocalization::getLocalizedURL('en');
        $this->languageUrls['x-default'] = LaravelLocalization::getLocalizedURL('en');
    }

    public function render(): View
    {
        return view('components.hreflang_tags', ['languageUrls' => $this->languageUrls]);
    }
}
