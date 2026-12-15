<?php

namespace BrunosCode\Blocks\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\InputOption;

/**
 * Creates a block class: `make:block Hero` → App\Blocks\HeroBlock with key
 * `hero`. With --translatable it extends TranslatableBlockData.
 */
class MakeBlockCommand extends GeneratorCommand
{
    protected $name = 'make:block';

    protected $description = 'Create a new block class';

    protected $type = 'Block';

    protected function getStub(): string
    {
        $stub = $this->option('translatable') ? 'translatable-block.stub' : 'block.stub';

        return __DIR__.'/../../stubs/'.$stub;
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\\Blocks';
    }

    protected function getNameInput(): string
    {
        $name = trim(parent::getNameInput());

        return Str::endsWith($name, 'Block') ? $name : $name.'Block';
    }

    protected function buildClass($name): string
    {
        $baseName = Str::beforeLast(class_basename($name), 'Block');

        return str_replace(
            ['{{ key }}', '{{ label }}'],
            [Str::snake($baseName), Str::headline($baseName)],
            parent::buildClass($name),
        );
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    protected function getOptions(): array
    {
        return [
            ['translatable', 't', InputOption::VALUE_NONE, 'Extend TranslatableBlockData, with a translated title'],
            ['force', 'f', InputOption::VALUE_NONE, 'Create the class even if it already exists'],
        ];
    }
}
