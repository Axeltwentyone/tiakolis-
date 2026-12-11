<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['slug', 'capsule', 'type', 'nom', 'couleur', 'prix', 'prix_promo', 'promo_fin', 'image_face', 'image_dos', 'actif', 'ordre'])]
class Produit extends Model
{
    public const TAILLES = ['S', 'M', 'L', 'XL', 'XXL'];

    /** Capsules, dans l'ordre d'apparition sur le site. */
    public const CAPSULES = ['warning' => 'Capsule Warning', 'tracklist' => 'Capsule Tracklist'];

    /** Ordre du site : par capsule (Warning puis Tracklist), puis par position. */
    public function scopeOrdreSite($query)
    {
        return $query->orderByRaw("CASE capsule WHEN 'warning' THEN 0 WHEN 'tracklist' THEN 1 ELSE 2 END")->orderBy('ordre');
    }

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'prix' => 'integer', 'prix_promo' => 'integer', 'promo_fin' => 'datetime'];
    }

    /** Promo en cours : prix promo plus bas que le prix normal, et heure de fin pas encore passée. */
    public function getEnPromoAttribute(): bool
    {
        return $this->prix_promo !== null && $this->prix_promo < $this->prix && $this->promo_fin?->isFuture();
    }

    /** Prix payé aujourd'hui : le prix promo pendant la promo, sinon le prix normal. */
    public function getPrixActuelAttribute(): int
    {
        return $this->en_promo ? $this->prix_promo : $this->prix;
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class)->orderBy('ordre');
    }

    /** Chemin du fichier image sur le disque (pour l'intégrer dans les e-mails). */
    public static function fichierImage(?string $chemin): ?string
    {
        if (! $chemin || Str::startsWith($chemin, ['http://', 'https://'])) {
            return null;
        }
        $fichier = Str::startsWith($chemin, 'assets/') ? public_path($chemin) : Storage::disk('public')->path($chemin);

        return is_file($fichier) ? $fichier : null;
    }

    public function getLibelleAttribute(): string
    {
        return "{$this->nom} · {$this->couleur}";
    }

    /**
     * Images d'origine : fichiers livrés avec le site (public/assets/…).
     * Images envoyées depuis le back office : disque public (storage/app/public/produits/…).
     */
    public static function urlImage(?string $chemin): ?string
    {
        if (! $chemin || Str::startsWith($chemin, ['http://', 'https://'])) {
            return $chemin;
        }
        if (Str::startsWith($chemin, 'assets/')) {
            return asset($chemin);
        }

        return Storage::disk('public')->url($chemin);
    }
}
