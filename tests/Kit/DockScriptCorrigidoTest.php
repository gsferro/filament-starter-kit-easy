<?php

use App\Support\DockDeAtalhos;
use Filament\Support\Facades\FilamentAsset;

/*
 * O bundle do dock mede a altura pela área visível, e o kit o serve sem cópia.
 *
 * Até o `hoceineel/filament-quick-action-dock` 0.2.0 o pacote media `height: window.innerHeight`, e
 * o dock `bottom-center` nascia fora da tela no desktop; o kit servia uma cópia do `dist/` com uma
 * substituição (wiki `wikis/specs/fix/dock-altura-do-viewport/`). O 0.2.1 já mede pelo
 * `clientHeight` (issue upstream HoceineEl/filament-quick-action-dock#2), e a cópia saiu. Estes casos travam as duas pontas: o
 * `dist/` instalado mede pelo `clientHeight`, e o asset registrado é o do pacote, uma vez só.
 */

it('[CT-01] o dist instalado do pacote mede a altura pela área visível, como a largura', function (): void {
    $dist = (string) file_get_contents(base_path('vendor/hoceineel/filament-quick-action-dock/dist/quick-action-dock.js'));

    expect($dist)
        ->toContain('height:document.documentElement.clientHeight||window.innerHeight}')
        ->not->toContain('height:window.innerHeight}');
});

it('[CT-02] o asset do dock é o do pacote, uma vez só', function (): void {
    $scripts = collect(FilamentAsset::getScripts([DockDeAtalhos::PACOTE]))
        ->filter(fn ($script): bool => $script->getId() === 'quick-action-dock');

    expect($scripts)->toHaveCount(1);

    expect($scripts->first()->getHtml()->toHtml())
        ->toContain('hoceineel/filament-quick-action-dock/quick-action-dock.js')
        ->not->toContain('js/kit/quick-action-dock.js');
});
