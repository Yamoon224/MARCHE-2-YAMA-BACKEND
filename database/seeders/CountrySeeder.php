<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Country;
use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Pays d'Afrique de l'Ouest de la section « Spécialités par pays » de l'accueil. Sûr en production : ne crée que les pays
 * manquants (par adresse), donc rejouer le seeder n'écrase jamais ce que le backoffice a modifié. Un pays sans produit
 * actif n'apparaît pas sur la vitrine : il suffit ensuite de rattacher des produits à chaque pays.
 */
class CountrySeeder extends Seeder
{
    public function run(): void
    {
        // [adresse, nom, code ISO du drapeau, accroche, titre, sous-titre]
        $countries = [
            ['cote-d-ivoire', "Côte d'Ivoire", 'ci', 'Akwaba !', "Les saveurs de la Côte d'Ivoire", "Attiéké, alloco, garba : tout le goût d'Abidjan, livré chez vous."],
            ['senegal', 'Sénégal', 'sn', 'Teranga !', 'Les saveurs du Sénégal', 'Thiéboudienne, yassa, bissap : la teranga sénégalaise dans votre cuisine.'],
            ['mali', 'Mali', 'ml', 'Aw ni ce !', 'Les saveurs du Mali', 'Tô, sauce feuilles, fonio : les classiques de Bamako.'],
            ['nigeria', 'Nigeria', 'ng', 'Welcome !', 'Les saveurs du Nigeria', 'Jollof, egusi, plantain : la cuisine de Lagos à portée de main.'],
            ['ghana', 'Ghana', 'gh', 'Akwaaba !', 'Les saveurs du Ghana', 'Waakye, kenkey, fufu : le goût d\'Accra, livré chez vous.'],
            ['benin', 'Bénin', 'bj', 'Byenvini !', 'Les saveurs du Bénin', 'Pâte rouge, igname pilée, piment : la table de Cotonou.'],
            ['togo', 'Togo', 'tg', 'Bienvenue !', 'Les saveurs du Togo', 'Akoumé, fufu, sauce graine : les plats de Lomé.'],
            ['burkina-faso', 'Burkina Faso', 'bf', 'Bienvenue !', 'Les saveurs du Burkina Faso', 'Riz gras, babenda, zoom-koom : la cuisine de Ouagadougou.'],
            ['guinee', 'Guinée', 'gn', 'Bienvenue !', 'Les saveurs de la Guinée', 'Riz sauce feuilles, poulet yassa, fonio : le goût de Conakry.'],
            ['niger', 'Niger', 'ne', 'Bienvenue !', 'Les saveurs du Niger', 'Dambou, fura, kilishi : les spécialités de Niamey.'],
            ['mauritanie', 'Mauritanie', 'mr', 'Marhaba !', 'Les saveurs de la Mauritanie', 'Thieb, méchoui, dattes : la cuisine de Nouakchott.'],
            ['sierra-leone', 'Sierra Leone', 'sl', 'Welcome !', 'Les saveurs de la Sierra Leone', 'Cassava leaf, jollof, plantain : la cuisine de Freetown.'],
            ['liberia', 'Liberia', 'lr', 'Welcome !', 'Les saveurs du Liberia', 'Jollof, palm butter, fufu : les plats de Monrovia.'],
            ['guinee-bissau', 'Guinée-Bissau', 'gw', 'Bienvenue !', 'Les saveurs de la Guinée-Bissau', 'Caldo de mancarra, arroz de peixe : le goût de Bissau.'],
            ['gambie', 'Gambie', 'gm', 'Welcome !', 'Les saveurs de la Gambie', 'Domoda, benachin, poisson fumé : la cuisine de Banjul.'],
            ['cap-vert', 'Cap-Vert', 'cv', 'Bem-vindo !', 'Les saveurs du Cap-Vert', 'Cachupa, pastéis, grogue : les îles dans votre assiette.'],
        ];

        foreach ($countries as $position => [$slug, $name, $iso, $eyebrow, $title, $subtitle]) {
            Country::firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'flag_url' => "https://flagcdn.com/w160/{$iso}.png",
                'eyebrow' => $eyebrow,
                'title' => $title,
                'subtitle' => $subtitle,
                'position' => $position,
                'is_active' => true,
            ]);
        }

        // Par défaut, tout produit sans pays est rattaché à la Côte d'Ivoire (corbeille comprise). Les produits déjà
        // rattachés à un autre pays ne sont jamais déplacés.
        $default = Country::where('slug', Product::DEFAULT_COUNTRY_SLUG)->value('id');
        if ($default !== null) {
            Product::withTrashed()->whereNull('country_id')->update(['country_id' => $default]);
        }
    }
}
