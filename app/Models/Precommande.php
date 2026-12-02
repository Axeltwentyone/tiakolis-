<?php

namespace App\Models;

use App\Enums\Statut;
use App\Mail\PaiementValide;
use App\Mail\PaiementValideEquipe;
use App\Support\Courrier;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['reference', 'jeton', 'nom', 'telephone', 'email', 'commune', 'quartier', 'note_client', 'livraison', 'total', 'frais_paiement', 'frais_jeko', 'statut', 'paiement', 'capture', 'capture_le', 'relance_le', 'relances', 'note'])]
#[Hidden(['jeton'])]
class Precommande extends Model
{
    /** Livraison Yango : Abidjan uniquement. */
    public const COMMUNES = ['Abobo', 'Adjamé', 'Anyama', 'Attécoubé', 'Bingerville', 'Cocody', 'Koumassi', 'Marcory', 'Plateau', 'Port-Bouët', 'Songon', 'Treichville', 'Yopougon'];

    protected function casts(): array
    {
        return ['statut' => Statut::class, 'total' => 'integer', 'frais_paiement' => 'integer', 'frais_jeko' => 'integer', 'capture_le' => 'datetime', 'relance_le' => 'datetime', 'relances' => 'integer'];
    }

    /** Ce que le client a payé : les pièces + les frais de paiement en ligne éventuels. */
    public function getPayeAttribute(): int
    {
        return $this->total + $this->frais_paiement;
    }

    /** Ce qui arrive réellement sur le compte : payé moins les frais retenus par Jeko. */
    public function getNetAttribute(): int
    {
        return $this->paye - (int) $this->frais_jeko;
    }

    /** TEF- + 5 lettres sans ambiguïté (ni I, ni O), unique. */
    public static function nouvelleReference(): string
    {
        do {
            $ref = 'TEF-'.collect(range(1, 5))->map(fn () => 'ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 23)])->implode('');
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public function jetonValide(?string $jeton): bool
    {
        return is_string($jeton) && hash_equals($this->jeton, hash('sha256', $jeton));
    }

    /** Le client peut encore modifier sa commande tant qu'il n'a pas envoyé de capture. */
    public function modifiable(): bool
    {
        return $this->statut === Statut::EnAttente && ! $this->capture;
    }

    /** En attente de paiement : commande passée, pas encore de capture Wave. */
    public function scopeAttentePaiement($query)
    {
        return $query->where('statut', Statut::EnAttente)->whereNull('capture');
    }

    /** Lien WhatsApp vers le client avec un message de relance déjà écrit. */
    public function getWhatsappRelanceAttribute(): string
    {
        $prenom = explode(' ', $this->nom)[0];
        $wave = config('services.precommandes.wave_numero');
        $texte = "Bonjour {$prenom} ! C'est Tiakolisé et fière 👋 Ta précommande {$this->reference} (".fcfa($this->total).') est réservée, mais on n\'a pas encore reçu ton paiement Wave.'
            .($wave ? " Envoie ".fcfa($this->total)." au {$wave}, puis envoie-nous la capture ici avec ta référence {$this->reference}." : '')
            .' Merci !';

        return 'https://wa.me/'.$this->whatsapp.'?text='.rawurlencode($texte);
    }

    public function getAdresseAttribute(): string
    {
        return "{$this->quartier}, {$this->commune} (Abidjan)";
    }

    public function getWhatsappAttribute(): string
    {
        // 07 00 00 00 00 (Côte d'Ivoire, 10 chiffres) → 2250700000000
        $chiffres = preg_replace('/\D/', '', $this->telephone);

        return strlen($chiffres) === 10 ? '225'.$chiffres : $chiffres;
    }

    protected static function booted(): void
    {
        // Annuler rend les pièces au stock ; réactiver une précommande annulée les reprend.
        static::updating(function (Precommande $p) {
            if (! $p->isDirty('statut')) {
                return;
            }
            $avant = Statut::tryFrom((string) $p->getRawOriginal('statut'));
            $apres = $p->statut;
            if ($avant !== Statut::Annulee && $apres === Statut::Annulee) {
                $p->ajusterStock(+1);
            } elseif ($avant === Statut::Annulee && $apres !== Statut::Annulee) {
                $p->ajusterStock(-1);
            }
        });

        // paiement validé (passage en « Payée ») : e-mail au client et à l'équipe
        static::updated(function (Precommande $p) {
            if ($p->wasChanged('statut') && $p->statut === Statut::Payee) {
                if ($p->email) {
                    Courrier::envoyer($p->email, new PaiementValide($p), $p->reference);
                }
                Courrier::envoyerEquipe(new PaiementValideEquipe($p, auth()->user()?->name), $p->reference);
            }
        });

        // supprimer une précommande encore active rend aussi ses pièces au stock
        static::deleting(function (Precommande $p) {
            if ($p->statut !== Statut::Annulee) {
                $p->ajusterStock(+1);
            }
        });
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(Ligne::class);
    }

    public function getNombrePiecesAttribute(): int
    {
        return $this->lignes->sum('quantite');
    }

    /** +1 : remet les pièces en stock, -1 : les reprend (sans descendre sous zéro). */
    public function ajusterStock(int $sens): void
    {
        DB::transaction(function () use ($sens) {
            foreach ($this->lignes as $l) {
                $stock = Stock::where('produit_id', $l->produit_id)->where('taille', $l->taille)->lockForUpdate()->first();
                if ($stock) {
                    $stock->update(['quantite' => max(0, $stock->quantite + $sens * $l->quantite)]);
                }
            }
        });
    }
}
