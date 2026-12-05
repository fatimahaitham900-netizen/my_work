<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\SystemPages;

it('keeps every data-page-cards strip in sync with the card registry', function (): void {
    $admin = User::factory()->admin()->create();

    foreach (SystemPages::all() as $key => $page) {
        $html = $this->actingAs($admin)->get(route($page['route']))->assertOk()->getContent();

        $document = new DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $sections = (new DOMXPath($document))->query('//*[@data-page-cards]');
        $expected = count(SystemPages::cards()[$key]);

        if ($expected === 0) {
            expect($sections->length)->toBe(0, "[$key] must not declare data-page-cards");

            continue;
        }

        expect($sections->length)->toBe(1, "[$key] must declare exactly one data-page-cards strip");

        $children = 0;
        foreach ($sections->item(0)->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                $children++;
            }
        }

        expect($children)->toBe($expected, "[$key] renders $children cards but the registry declares $expected");
    }
});
