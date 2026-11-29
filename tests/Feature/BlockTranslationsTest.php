<?php

use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Models\BlockTranslation;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TableRowData;
use Illuminate\Support\Facades\DB;

function translationsOf(Block $block): array
{
    return BlockTranslation::query()
        ->where('block_id', $block->id)
        ->orderBy('locale')
        ->pluck('data', 'locale')
        ->all();
}

function createHero(array $data = ['title' => 'Benvenuti', 'subtitle' => 'Vini della Valpolicella', 'link' => '/contatti']): Block
{
    return Block::create(['blockable_type' => 'page', 'blockable_id' => 1, 'type' => 'hero', 'data' => $data]);
}

it('stores the translatable fields in block_translations for the block locale', function () {
    $block = createHero();

    expect(translationsOf($block))->toBe([
        'it' => ['title' => 'Benvenuti', 'subtitle' => 'Vini della Valpolicella'],
    ]);
});

it('reads a locale and falls back to the fallback locale field by field', function () {
    $block = createHero()->putTranslation('en', ['title' => 'Welcome']);
    $block->save();

    $hero = Block::query()->sole()->setBlockLocale('en')->data;

    expect($hero)->toBeInstanceOf(HeroBlock::class)
        ->and($hero->title)->toBe('Welcome')
        ->and($hero->subtitle)->toBe('Vini della Valpolicella')
        ->and($hero->link)->toBe('/contatti');
});

it('loads only the requested and the fallback locale', function () {
    foreach (range(1, 3) as $index) {
        createHero()
            ->putTranslation('en', ['title' => "Welcome {$index}"])
            ->putTranslation('de', ['title' => "Willkommen {$index}"])
            ->save();
    }

    DB::enableQueryLog();
    $blocks = Block::query()->withTranslations('en')->get();
    $titles = $blocks->map(fn (Block $block) => $block->data->title)->all();

    expect($titles)->toBe(['Welcome 1', 'Welcome 2', 'Welcome 3'])
        ->and(DB::getQueryLog())->toHaveCount(2)
        ->and($blocks->flatMap->blockTranslations->pluck('locale')->unique()->sort()->values()->all())->toBe(['en', 'it']);
});

it('reads a locale that was not eager loaded', function () {
    createHero()->putTranslation('de', ['title' => 'Willkommen'])->save();

    $block = Block::query()->withTranslations('en')->sole();

    expect($block->dataFor('de')->title)->toBe('Willkommen')
        ->and($block->data->title)->toBe('Benvenuti');
});

it('merges a partial translation into the existing one', function () {
    $block = createHero();
    $block->putTranslation('en', ['title' => 'Welcome'])->save();
    $block->putTranslation('en', ['subtitle' => 'Valpolicella wines'])->save();

    expect(translationsOf($block)['en'])->toBe(['title' => 'Welcome', 'subtitle' => 'Valpolicella wines']);
});

it('refuses invalid translations', function (string $locale, array $data, string $message) {
    createHero()->putTranslation($locale, $data);
})->throws(InvalidBlockData::class)->with([
    'shared field' => ['en', ['link' => '/en/contact'], 'not #[Translatable]'],
    'locale not allowed' => ['fr', ['title' => 'Bienvenue'], 'not allowed'],
]);

it('does not copy fallback values into a locale that was only read', function () {
    $block = createHero()->setBlockLocale('en');
    $block->data;
    $block->sort_order = 5;
    $block->save();

    expect(translationsOf($block))->toHaveKeys(['it'])->not->toHaveKey('en');
});

it('writes only the changed fields when data is edited in another locale', function () {
    $block = createHero()->setBlockLocale('en');
    $block->data = HeroBlock::from([...$block->data->toArray(), 'title' => 'Welcome']);
    $block->save();

    expect(translationsOf($block)['en'])->toBe(['title' => 'Welcome']);
});

it('translates a collection as a whole', function () {
    $block = Block::create([
        'blockable_type' => 'page',
        'blockable_id' => 1,
        'type' => 'table',
        'data' => ['rows' => [['label' => 'Uve', 'value' => 'Corvina']]],
    ]);
    $block->putTranslation('en', ['rows' => [['label' => 'Grapes', 'value' => 'Corvina']]])->save();

    expect(DB::table('blocks')->value('data'))->toBe('[]')
        ->and($block->fresh()->setBlockLocale('en')->data->rows[0])->toBeInstanceOf(TableRowData::class)
        ->and($block->fresh()->setBlockLocale('en')->data->rows[0]->label)->toBe('Grapes')
        ->and($block->fresh()->data->rows[0]->label)->toBe('Uve');
});

it('never touches block_translations for blocks without translations', function () {
    DB::enableQueryLog();
    $block = Block::create(['blockable_type' => 'page', 'blockable_id' => 1, 'type' => 'spacer', 'data' => ['height' => 80]]);
    $block->fresh()->data;

    $queries = collect(DB::getQueryLog())->pluck('query')->implode(' ');

    expect($queries)->not->toContain('block_translations')
        ->and(fn () => $block->putTranslation('en', ['height' => 10]))->toThrow(InvalidBlockData::class, 'have no translations');
});

it('deletes the translations with the block', function () {
    createHero()->delete();

    expect(BlockTranslation::query()->count())->toBe(0);
});
