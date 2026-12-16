<?php

namespace Database\Seeders;

use App\Modules\Catalog\Enums\SaleUnit;
use App\Modules\Catalog\Models\Country;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Recipe;
use Illuminate\Database\Seeder;

/**
 * Recettes populaires par pays (fiches complètes : résumé, durée, difficulté, étapes, conseil). Sûr en production : ne
 * crée que les recettes manquantes (par adresse), donc rejouer le seeder n'écrase jamais ce que le backoffice a modifié.
 * Les ingrédients sont rattachés aux produits du catalogue dont le nom contient le mot-clé ; un ingrédient sans produit
 * correspondant est simplement ignoré (il suffit de l'ajouter ensuite depuis le backoffice). Un pays doit exister
 * (voir CountrySeeder), sinon la recette est créée sans pays.
 */
class RecipeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->recipes() as $position => $r) {
            if (Recipe::where('slug', $r['slug'])->exists()) {
                continue;
            }

            $recipe = Recipe::create([
                'name' => $r['name'],
                'slug' => $r['slug'],
                'country_id' => Country::where('slug', $r['country'])->value('id'),
                'icon' => $r['icon'],
                'summary' => $r['summary'],
                'difficulty' => $r['difficulty'],
                'duration_minutes' => $r['minutes'],
                'servings' => 4,
                'tip' => $r['tip'],
                'steps' => array_map(fn (array $s) => ['title' => $s[0], 'text' => $s[1], 'minutes' => $s[2]], $r['steps']),
                'position' => 100 + $position,
                'is_active' => true,
                'is_popular' => true,
            ]);

            // [mot-clé du produit, quantité en g ou ml pour un produit au poids, quantité pour un produit à la pièce, facultatif]
            foreach ($r['items'] as [$keyword, $weighed, $pieces, $optional]) {
                $product = Product::query()->where('is_active', true)->where('price_minor', '>', 0)->where('name', 'like', "%{$keyword}%")->orderBy('id')->first();
                if ($product === null || $recipe->items()->where('product_id', $product->id)->exists()) {
                    continue;
                }

                $recipe->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $product->sale_unit === SaleUnit::Piece ? $pieces : $weighed,
                    'is_optional' => $optional,
                ]);
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function recipes(): array
    {
        return [
            [
                'slug' => 'foutou-sauce-graine', 'name' => 'Foutou sauce graine', 'country' => 'cote-d-ivoire', 'icon' => '🍲', 'difficulty' => 'moyen', 'minutes' => 105,
                'summary' => 'Le grand classique ivoirien : un foutou de banane et de manioc pilés, servi avec une sauce graine parfumée à la viande fumée.',
                'tip' => "Laissez mijoter la sauce tout doucement : quand l'huile de palme remonte à la surface, elle est prête.",
                'items' => [['plantain', 1000, 4, false], ['manioc', 500, 1, false], ['graine', 500, 1, false], ['queue de b', 500, 1, false], ['escargot', 300, 1, true], ['oignon', 200, 2, false], ['piment', 50, 1, true]],
                'steps' => [
                    ['Cuire la viande', "Faites bouillir la queue de bœuf fumée dans une grande casserole d'eau pendant 20 minutes pour l'attendrir et la dessaler.", 20],
                    ['Préparer la pulpe de graine', 'Versez la pulpe de graine dans une marmite avec un peu d\'eau chaude et délayez-la à la cuillère.', 5],
                    ['Lancer la sauce', 'Ajoutez la viande, l\'oignon émincé, le piment entier et salez légèrement. Portez à frémissement.', 5],
                    ['Laisser mijoter', 'Couvrez et laissez cuire à feu doux environ 45 minutes, en remuant de temps en temps.', 45],
                    ['Cuire les bananes et le manioc', 'Épluchez le plantain et le manioc, coupez-les en morceaux et faites-les bouillir 25 minutes jusqu\'à ce qu\'ils soient tendres.', 25],
                    ['Piler le foutou', 'Pilez les morceaux ensemble dans un mortier, en mouillant la main, puis formez des boules lisses. Servez avec la sauce chaude.', 15],
                ],
            ],
            [
                'slug' => 'attieke-poisson-braise', 'name' => 'Attiéké poisson braisé', 'country' => 'cote-d-ivoire', 'icon' => '🐟', 'difficulty' => 'facile', 'minutes' => 50,
                'summary' => "Le classique des maquis d'Abidjan : un poisson braisé bien relevé, servi avec de l'attiéké, de l'alloco et une sauce crue.",
                'tip' => "Faites mariner le poisson une heure à l'avance : il sera plus parfumé et plus tendre.",
                'items' => [['poisson', 1000, 2, false], ['attiéké', 800, 4, false], ['plantain', 800, 3, false], ['oignon', 300, 3, false], ['tomate', 400, 4, false], ['piment', 50, 1, true]],
                'steps' => [
                    ['Mariner le poisson', 'Nettoyez le poisson, incisez-le et frottez-le avec oignon, piment, sel et un filet d\'huile.', 15],
                    ['Préparer la sauce crue', 'Émincez oignons et tomates, ajoutez piment, sel et un peu de jus de citron.', 10],
                    ['Braiser le poisson', 'Faites griller le poisson 10 minutes de chaque côté, au four, au barbecue ou sous le gril.', 20],
                    ['Réchauffer l\'attiéké', 'Réchauffez l\'attiéké à la vapeur ou au micro-ondes pendant quelques minutes pour qu\'il soit bien moelleux.', 5],
                    ['Frire l\'alloco', 'Coupez les plantains mûrs en rondelles et faites-les dorer à la poêle. Servez le tout ensemble.', 10],
                ],
            ],
            [
                'slug' => 'thieboudienne', 'name' => 'Thiéboudienne', 'country' => 'senegal', 'icon' => '🍚', 'difficulty' => 'difficile', 'minutes' => 120,
                'summary' => 'Le plat national du Sénégal : du riz cuit dans un bouillon de tomate parfumé, du poisson et des légumes fondants.',
                'tip' => 'Gardez le bouillon de cuisson des légumes : c\'est lui qui donne tout le goût au riz.',
                'items' => [['poisson', 1000, 2, false], ['riz', 800, 2, false], ['tomate', 400, 3, false], ['manioc', 500, 1, false], ['oignon', 300, 3, false], ['piment', 50, 1, true]],
                'steps' => [
                    ['Préparer le poisson', 'Farcissez le poisson d\'un mélange d\'ail, persil, piment et sel pilés.', 20],
                    ['Faire revenir', 'Faites dorer le poisson dans l\'huile, retirez-le, puis faites revenir oignons et tomates.', 20],
                    ['Cuire les légumes', 'Ajoutez de l\'eau, le manioc et les légumes, et laissez cuire 30 minutes.', 30],
                    ['Cuire le riz', 'Retirez les légumes et le poisson, puis cuisez le riz dans le bouillon pendant 25 minutes.', 25],
                    ['Dresser le plat', 'Servez le riz avec le poisson et les légumes disposés par-dessus.', 5],
                ],
            ],
            [
                'slug' => 'mafe-traditionnel', 'name' => 'Mafé traditionnel', 'country' => 'mali', 'icon' => '🥜', 'difficulty' => 'facile', 'minutes' => 90,
                'summary' => 'Un ragoût emblématique de l\'Afrique de l\'Ouest, à base de pâte d\'arachide, de viande et de légumes.',
                'tip' => 'Ajoutez la pâte d\'arachide délayée en plusieurs fois pour éviter les grumeaux.',
                'items' => [['arachide', 200, 1, false], ['boeuf', 800, 2, false], ['tomate', 300, 3, false], ['oignon', 200, 2, false], ['patate', 500, 3, false], ['piment', 50, 1, true]],
                'steps' => [
                    ['Dorer la viande', 'Faites revenir la viande coupée en morceaux avec l\'oignon jusqu\'à ce qu\'elle soit bien dorée.', 15],
                    ['Ajouter la tomate', 'Ajoutez les tomates et laissez réduire 10 minutes.', 10],
                    ['Incorporer l\'arachide', 'Délayez la pâte d\'arachide dans de l\'eau chaude et versez-la dans la marmite.', 5],
                    ['Mijoter', 'Ajoutez les légumes et laissez mijoter à feu doux 45 minutes, jusqu\'à ce que l\'huile remonte.', 45],
                    ['Servir', 'Servez bien chaud avec du riz blanc.', 5],
                ],
            ],
            [
                'slug' => 'saka-saka', 'name' => 'Saka-saka', 'country' => 'congo', 'icon' => '🌿', 'difficulty' => 'facile', 'minutes' => 90,
                'summary' => 'Les feuilles de manioc pilées et mijotées avec du poisson fumé et de l\'huile de palme, un plat du quotidien à Brazzaville.',
                'tip' => 'Plus la cuisson est longue et douce, plus les feuilles sont tendres et parfumées.',
                'items' => [['manioc', 500, 1, false], ['poisson', 500, 1, false], ['oignon', 200, 2, false], ['huile de palme', 100, 1, false], ['piment', 50, 1, true]],
                'steps' => [
                    ['Préparer les feuilles', 'Rincez les feuilles de manioc et faites-les bouillir 20 minutes, puis égouttez-les.', 20],
                    ['Préparer le poisson', 'Faites tremper le poisson fumé dans l\'eau chaude pour le nettoyer et enlever les arêtes.', 10],
                    ['Mijoter', 'Faites revenir l\'oignon dans l\'huile de palme, ajoutez les feuilles et le poisson, couvrez d\'eau et laissez cuire 45 minutes.', 45],
                    ['Assaisonner', 'Salez, ajoutez le piment et servez avec du riz ou de la chikwangue.', 5],
                ],
            ],
            [
                'slug' => 'poulet-moambe', 'name' => 'Poulet moambé', 'country' => 'rdc', 'icon' => '🍗', 'difficulty' => 'moyen', 'minutes' => 100,
                'summary' => 'Un poulet mijoté dans une sauce onctueuse à la noix de palme, plat de fête à Kinshasa.',
                'tip' => 'Servez avec du riz ou de la chikwangue et quelques feuilles de manioc pour un repas complet.',
                'items' => [['poulet', 1200, 1, false], ['palme', 400, 1, false], ['oignon', 200, 2, false], ['tomate', 300, 3, false], ['piment', 50, 1, true]],
                'steps' => [
                    ['Dorer le poulet', 'Découpez le poulet et faites-le dorer avec les oignons.', 15],
                    ['Préparer la sauce', 'Délayez la pulpe de noix de palme dans de l\'eau chaude et filtrez-la.', 10],
                    ['Mijoter', 'Versez la sauce sur le poulet, ajoutez la tomate et laissez cuire à feu doux 60 minutes.', 60],
                    ['Rectifier', 'Goûtez, ajoutez le piment et le sel, puis servez chaud.', 5],
                ],
            ],
        ];
    }
}
