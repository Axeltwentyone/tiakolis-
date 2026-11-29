<?php

namespace Tests\Feature;

use App\Models\Precommande;
use App\Models\Produit;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local'); // captures de paiement des commandes de test
    }

    public function test_le_back_office_demande_une_connexion(): void
    {
        $this->get('/admin')->assertRedirect('/admin/connexion');
        $this->get('/admin/connexion')->assertOk()->assertSee('Back office');
    }

    public function test_connexion_et_pages(): void
    {
        $user = User::factory()->create(['password' => 'secret-de-test']);
        $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'secret-de-test'])->assertRedirect('/admin');

        $this->precommander([['piece' => 'melo-noir', 'taille' => 'S', 'quantite' => 1]], ['nom' => 'Awa', 'telephone' => '0700000001', 'email' => 'awa@example.test', 'quartier' => 'Riviera'])->assertCreated();
        $ref = Precommande::first()->reference;

        $this->get('/admin')->assertOk()->assertSee($ref);
        $this->get('/admin/precommandes?statut=a_verifier&q=awa')->assertOk()->assertSee('Awa');
        $this->get('/admin/precommandes?q='.$ref)->assertOk()->assertSee($ref);
        $this->get('/admin/precommandes/1')->assertOk()->assertSee('Mélo Décalé · Noir')->assertSee('Paiement reçu');
        $this->get('/admin/precommandes/1/capture')->assertOk(); // la capture du paiement, visible une fois connecté
        $this->get('/admin/precommandes/export')->assertOk()->assertDownload();
        $this->get('/admin/pieces')->assertOk()->assertSee('Tiakolisé');
        $this->get('/admin/pieces/1/edit')->assertOk();
    }

    public function test_le_stock_modifie_tient_compte_des_precommandes_passees_entre_temps(): void
    {
        $this->actingAs(User::factory()->create());
        $p = Produit::where('slug', 'melo-noir')->first();
        // l'admin ouvre la fiche (M = 40) ; pendant ce temps un client prend 2 M (→ 38)
        Stock::where('produit_id', $p->id)->where('taille', 'M')->update(['quantite' => 38]);

        $this->put("/admin/pieces/{$p->id}", [
            'nom' => $p->nom, 'couleur' => $p->couleur, 'type' => $p->type, 'prix' => 15000, 'slug' => $p->slug, 'actif' => 1,
            'stock' => ['S' => 20, 'M' => 50, 'L' => 40, 'XL' => 20],
            'stock_initial' => ['S' => 20, 'M' => 40, 'L' => 40, 'XL' => 20],
        ])->assertRedirect('/admin/pieces');

        // +10 ajoutés par l'admin, les 2 du client restent vendus ; la photo d'origine est gardée
        $this->assertSame(48, Stock::where('produit_id', $p->id)->where('taille', 'M')->value('quantite'));
        $this->assertSame(15000, $p->fresh()->prix);
        $this->assertSame('assets/noir-melo-front.webp', $p->fresh()->image_face);
    }

    public function test_nouvelle_piece_avec_photos(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post('/admin/pieces', [
            'nom' => 'Mélo Décalé', 'couleur' => 'Rouge', 'type' => 'T-shirt oversize', 'prix' => 12500, 'slug' => 'melo-rouge', 'actif' => 1,
            'stock' => ['S' => 5, 'M' => 10, 'L' => 10, 'XL' => 5],
            'image_face' => UploadedFile::fake()->image('face.png', 800, 800),
            'image_dos' => UploadedFile::fake()->image('dos.png', 800, 800),
        ])->assertRedirect('/admin/pieces');

        $piece = Produit::where('slug', 'melo-rouge')->first();
        Storage::disk('public')->assertExists($piece->image_face);
        $this->assertSame(30, $piece->stocks()->sum('quantite'));
        $this->getJson('/api/catalogue')->assertJsonPath('pieces.4.id', 'melo-rouge');
    }

    public function test_une_piece_deja_precommandee_ne_se_supprime_pas(): void
    {
        $this->actingAs(User::factory()->create());
        $this->precommander([['piece' => 'melo-noir', 'taille' => 'S', 'quantite' => 1]], ['nom' => 'Awa', 'telephone' => '0700000001', 'email' => 'awa@example.test', 'quartier' => 'Riviera']);

        $this->delete('/admin/pieces/1');
        $this->assertNotNull(Produit::find(1));
        $this->assertSame(1, Precommande::count());
    }

    public function test_commande_pour_ajouter_un_admin(): void
    {
        $this->artisan('admin:ajouter')
            ->expectsQuestion('E-mail', 'awa@example.test')
            ->expectsQuestion('Prénom', 'Awa')
            ->expectsQuestion('Mot de passe (10 caractères minimum)', 'un-long-secret')
            ->expectsQuestion('Confirme le mot de passe', 'un-long-secret')
            ->expectsConfirmation('Recevoir les e-mails de commandes et de paiements ?', 'yes')
            ->assertSuccessful();

        $this->assertContains('awa@example.test', \App\Support\Courrier::equipe());

        $this->post('/admin/connexion', ['email' => 'awa@example.test', 'password' => 'un-long-secret'])->assertRedirect('/admin');
    }

    public function test_relancer_les_clients_en_attente_de_paiement(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->actingAs(User::factory()->create());
        // commandes passées avec l'ancien parcours (avant que le paiement soit obligatoire) : en attente, sans capture
        $commande = fn (string $email) => $this->precommander([['piece' => 'melo-noir', 'taille' => 'S', 'quantite' => 1]], ['nom' => 'Awa Koné', 'telephone' => '0700000001', 'email' => $email, 'quartier' => 'Riviera'])->assertCreated();
        $commande('awa@example.test');
        $commande('ancien@example.test');
        Precommande::query()->update(['statut' => 'en_attente', 'capture' => null, 'capture_le' => null]);
        Precommande::where('email', 'ancien@example.test')->update(['email' => null]);

        $this->get('/admin')->assertOk()->assertSee('Anciennes commandes non payées')->assertSee('Relancer tout le monde par e-mail (1)')->assertSee('wa.me/2250700000001', false);

        $this->post('/admin/precommandes/relancer')->assertRedirect()->assertSessionHas('ok', fn ($m) => str_contains($m, '1 relance(s) envoyée(s)'));
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RelancePaiement::class, 1);
        $p = Precommande::whereNotNull('email')->first();
        $this->assertSame(1, $p->relances);

        // relancée il y a moins de 24 h : pas de nouvel envoi groupé…
        $this->post('/admin/precommandes/relancer');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RelancePaiement::class, 1);
        // …mais la relance à l'unité reste possible
        $this->post("/admin/precommandes/{$p->id}/relancer")->assertRedirect();
        $this->assertSame(2, $p->fresh()->relances);
    }

    public function test_les_capsules_warning_et_tracklist(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs(User::factory()->create());

        // les pièces existantes sont dans la capsule Warning ; Tracklist est vide au départ
        $this->assertSame(Produit::count(), Produit::where('capsule', 'warning')->count());
        $this->get('/admin/pieces')->assertOk()->assertSee('Capsule Warning')->assertSee('Capsule Tracklist est vide', false);
        $this->get('/admin/pieces/create?capsule=tracklist')->assertOk()->assertSee('<option value="tracklist" selected', false);

        $this->post('/admin/pieces', [
            'capsule' => 'tracklist', 'nom' => 'Tracklist', 'couleur' => 'Noir', 'type' => 'T-shirt oversize', 'prix' => 15000, 'slug' => 'tracklist-noir', 'actif' => 1, 'ordre' => 0,
            'stock' => ['S' => 5, 'M' => 5, 'L' => 5, 'XL' => 5, 'XXL' => 2],
            'image_face' => UploadedFile::fake()->image('face.png', 800, 800), 'image_dos' => UploadedFile::fake()->image('dos.png', 800, 800),
        ])->assertRedirect('/admin/pieces');

        // sur le site : Warning d'abord, puis Tracklist (même avec une position plus petite)
        $pieces = $this->getJson('/api/catalogue')->json('pieces');
        $this->assertSame('warning', $pieces[0]['capsule']);
        $this->assertSame(['tracklist-noir', 'tracklist', 'Capsule Tracklist'], [end($pieces)['id'], end($pieces)['capsule'], end($pieces)['capsuleNom']]);
        $this->get('/admin/pieces')->assertDontSee('Capsule Tracklist est vide', false);
    }
}
