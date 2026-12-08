<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\ArabicToEnglishTranslator;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAppLocale
{
    public function __construct(
        private readonly ArabicToEnglishTranslator $translator,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->session()->get('app_locale', 'ar');
        if (! in_array($locale, ['ar', 'en'], true)) {
            $locale = 'ar';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        /** @var Response $response */
        $response = $next($request);

        if ($locale === 'en') {
            $contentType = (string) $response->headers->get('Content-Type', '');
            if (str_contains($contentType, 'text/html') && ! $response->headers->has('Content-Disposition')) {
                $content = $response->getContent();
                if (is_string($content) && $content !== '') {
                    $response->setContent($this->translator->translateHtml($content));
                }
            }
        }

        return $response;
    }
}

