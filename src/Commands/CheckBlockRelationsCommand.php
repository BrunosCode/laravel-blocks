<?php

namespace BrunosCode\Blocks\Commands;

use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Support\BlockModel;
use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\Support\BlockRelationLoader;
use BrunosCode\Blocks\Support\BlockRelations;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lists the blocks whose #[FromRelation] keys point to models that no longer
 * exist (deleted, or hidden by a global scope such as soft deletes).
 */
class CheckBlockRelationsCommand extends Command
{
    protected $signature = 'blocks:check-relations {--type=* : Check only these block types}';

    protected $description = 'List the blocks that reference missing models';

    public function handle(BlockRegistry $registry): int
    {
        $types = array_keys(array_filter(
            $registry->all(),
            fn (string $class, string $key): bool => BlockRelations::for($class) !== []
                && ($this->option('type') === [] || in_array($key, (array) $this->option('type'), true)),
            ARRAY_FILTER_USE_BOTH,
        ));

        /** @var list<list<string>> $rows */
        $rows = [];

        if ($types !== []) {
            BlockModel::className()::query()
                ->whereIn('type', $types)
                ->chunkById(200, function (Collection $blocks) use (&$rows): void {
                    $rows = [...$rows, ...$this->missingIn($blocks)];
                });
        }

        if ($rows === []) {
            $this->components->info('Every block relation points to an existing model.');

            return self::SUCCESS;
        }

        usort($rows, fn (array $a, array $b): int => [(int) $a[0], $a[3]] <=> [(int) $b[0], $b[3]]);
        $this->table(['Block', 'Type', 'Owner', 'Property', 'Missing keys'], $rows);

        $blocks = count(array_unique(array_column($rows, 0)));
        $this->components->error("{$blocks} ".str('block')->plural($blocks).' reference missing models.');

        return self::FAILURE;
    }

    /**
     * @param  Collection<int, Block>  $blocks
     * @return list<list<string>>
     */
    private function missingIn(Collection $blocks): array
    {
        $rows = [];

        foreach (BlockRelationLoader::group($blocks) as $group) {
            $relation = $group['relation'];
            $model = new ($relation->model);
            $existing = $group['keys'] === []
                ? []
                : array_map('strval', $relation->model::query()->whereKey($group['keys'])->pluck($model->getKeyName())->all());

            foreach ($group['blocks'] as [$block, $value]) {
                $missing = array_values(array_filter(
                    $relation->keysFrom($value),
                    fn (int|string $key): bool => ! in_array((string) $key, $existing, true),
                ));

                if ($missing !== []) {
                    $rows[] = [
                        (string) $block->getKey(),
                        (string) $block->getAttribute('type'),
                        $block->getAttribute('blockable_type').' #'.$block->getAttribute('blockable_id'),
                        $relation->property,
                        implode(', ', $missing),
                    ];
                }
            }
        }

        return $rows;
    }
}
