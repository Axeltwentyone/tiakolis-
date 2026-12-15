<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Le site en ligne est une vitrine statique : public/index.html + images, sans PHP ni base de données.
 * Cette commande, lancée sur le Mac, fabrique cette page à partir de vitrine/contenu.json (pièces et photos du site).
 *
 *   php artisan vitrine:generer                       → régénère public/index.html depuis vitrine/contenu.json
 *   php artisan vitrine:generer --import=dossier      → importe d'abord un export du serveur (export.json + public/…)
 */
class GenererVitrine extends Command
{
    protected $signature = 'vitrine:generer {--import= : dossier d\'un export du serveur (export.json et les photos)}';

    protected $description = 'Génère la vitrine statique (public/index.html et public/images)';

    private const RACINE = 'https://vitrine.invalid';

    public function handle(): int
    {
        if ($dossier = $this->option('import')) {
            $this->importer(rtrim($dossier, '/'));
        }

        // rendu de la page avec des adresses relatives (/build/…, /assets/…, /images/…)
        config(['filesystems.disks.public.url' => self::RACINE.'/images']);
        Storage::forgetDisk('public');
        URL::forceRootUrl(self::RACINE);
        $html = str_replace(
            ['https://vitrine.invalid/', 'http://vitrine.invalid/', 'https:\\/\\/vitrine.invalid\\/', 'http:\\/\\/vitrine.invalid\\/'],
            ['/', '/', '\\/', '\\/'],
            view('site')->render(),
        );
        File::put(public_path('index.html'), $html);

        $contenu = json_decode(File::get(base_path('vitrine/contenu.json')), true);
        $pieces = collect($contenu['produits'] ?? [])->where('actif', true)->count();
        $this->info("Vitrine générée : public/index.html ({$pieces} pièces en ligne).");

        return self::SUCCESS;
    }

    /**
     * Export du serveur → vitrine/contenu.json (pièces et médias) ; ses photos (dossiers produits et site)
     * sont copiées dans public/images, servies telles quelles par la vitrine.
     */
    private function importer(string $dossier): void
    {
        $json = json_decode((string) @file_get_contents("{$dossier}/export.json"), true);
        if (! is_array($json) || ! isset($json['produits'])) {
            $this->fail("Pas d'export.json lisible dans {$dossier}");
        }
        $garde = fn (array $lignes, array $champs) => array_map(fn ($l) => array_intersect_key($l, array_flip($champs)), $lignes);
        $contenu = [
            'produits' => $garde($json['produits'], ['slug', 'capsule', 'type', 'nom', 'couleur', 'prix', 'image_face', 'image_dos', 'actif', 'ordre']),
            'medias' => $garde($json['medias'] ?? [], ['zone', 'ordre', 'fichier', 'poster', 'legende']),
        ];
        File::put(base_path('vitrine/contenu.json'), json_encode($contenu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

        foreach (['produits', 'site'] as $sous) {
            $source = collect(["{$dossier}/public/{$sous}", "{$dossier}/{$sous}"])->first(fn ($d) => is_dir($d));
            if ($source) {
                File::copyDirectory($source, public_path("images/{$sous}"));
            }
        }
        $this->info(count($contenu['produits']).' pièces et '.count($contenu['medias']).' médias importés.');
    }
}
