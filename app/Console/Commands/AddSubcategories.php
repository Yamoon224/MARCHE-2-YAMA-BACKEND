<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Catalog\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class AddSubcategories extends Command
{
    protected $signature = 'catalog:add-subcategories {--dry-run : Affiche ce qui serait créé sans rien modifier}';

    protected $description = 'Ajoute les sous-catégories Hygiène et beauté (3) et Épicerie (Laits longue conservation) si elles manquent';

    /** @var array<string, list<string>> slug du rayon parent => sous-catégories */
    private const SUBCATEGORIES = [
        'hygiene-beaute' => ['Savons et gels douche', 'Cheveux', 'Visage et Corps'],
        'epicerie' => ['Laits longue conservation'],
    ];

    public function handle(): int
    {
        foreach (self::SUBCATEGORIES as $parentSlug => $names) {
            $parent = Category::query()->where('slug', $parentSlug)->first();

            if ($parent === null) {
                $this->error("Rayon parent « {$parentSlug} » introuvable : rien créé pour celui-ci.");

                return self::FAILURE;
            }

            foreach ($names as $position => $name) {
                $slug = Str::slug($name);
                $existing = Category::query()->where('slug', $slug)->first();

                if ($existing !== null) {
                    $this->line(sprintf('%-28s déjà présent (parent #%s)', $name, $existing->parent_id ?? '-'));

                    continue;
                }

                if (! $this->option('dry-run')) {
                    Category::create(['slug' => $slug, 'name' => $name, 'parent_id' => $parent->id, 'position' => $position]);
                }

                $this->info(sprintf('%-28s %s sous « %s »', $name, $this->option('dry-run') ? 'serait créé' : 'créé', $parent->name));
            }
        }

        return self::SUCCESS;
    }
}
