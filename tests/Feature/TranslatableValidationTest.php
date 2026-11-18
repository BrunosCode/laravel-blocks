<?php

use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TableBlock;
use Illuminate\Validation\ValidationException;

function validationErrors(string $class, array $payload): array
{
    try {
        $class::validateAndCreate($payload);
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

it('accepts a plain string or an array of allowed locales', function (mixed $title) {
    expect(HeroBlock::validateAndCreate(['title' => $title])->title)->toBe($title);
})->with([
    'string' => 'Prago',
    'every locale' => [['it' => 'Città', 'en' => 'City']],
    'fallback only' => [['it' => 'Città']],
]);

it('rejects invalid translatable values', function (mixed $title, string $message) {
    expect(validationErrors(HeroBlock::class, ['title' => $title]))
        ->toHaveKey('title')
        ->and(validationErrors(HeroBlock::class, ['title' => $title])['title'][0])->toContain($message);
})->with([
    'locale not allowed' => [['it' => 'Città', 'de' => 'Stadt'], 'not allowed: de'],
    'list instead of locale map' => [['Città', 'City'], 'array of translations keyed by locale'],
    'non-string translation' => [['it' => ['Città']], 'must be a string'],
    'missing fallback on a required field' => [['en' => 'City'], 'fallback locale [it]'],
    'missing required field' => [null, 'required'],
]);

it('does not require the fallback locale on a nullable field', function () {
    $hero = HeroBlock::validateAndCreate(['title' => 'Prago', 'subtitle' => ['en' => 'Wines']]);

    expect($hero->subtitle)->toBe(['en' => 'Wines']);
});

it('validates translatable fields inside nested data', function () {
    $errors = validationErrors(TableBlock::class, [
        'rows' => [
            ['label' => ['it' => 'Uve']],
            ['label' => ['fr' => 'Raisins']],
        ],
    ]);

    expect($errors)->toHaveKey('rows.1.label')->not->toHaveKey('rows.0.label');
});

it('keeps the other validation attributes of the block', function () {
    expect(validationErrors(HeroBlock::class, ['title' => 'Prago', 'link' => str_repeat('a', 256)]))
        ->toHaveKey('link');
});
