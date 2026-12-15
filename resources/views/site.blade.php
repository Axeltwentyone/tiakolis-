<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Tiakolisé et fière</title>
@php
    // contenu de la vitrine : vitrine/contenu.json (pièces et photos du site), sans base de données
    $contenu = json_decode(file_get_contents(base_path('vitrine/contenu.json')), true);
    $medias = collect($contenu['medias'] ?? [])->map(fn ($m) => (new \App\Models\Media)->forceFill($m))
        ->sortBy([['zone', 'asc'], ['ordre', 'asc']])->groupBy('zone');
    $site = rtrim(config('app.url_public', 'https://tiakoliseetfier.com'), '/');
    $absolu = fn ($u) => \Illuminate\Support\Str::startsWith($u, ['http://', 'https://']) ? $u : $site.'/'.ltrim($u, '/');
    // collection affichée : pièces en ligne, avec leur prix (vitrine, sans commande)
    $ordreCapsule = array_flip(array_keys(\App\Models\Produit::CAPSULES));
    $catalogue = collect($contenu['produits'] ?? [])->map(fn ($p) => (new \App\Models\Produit)->forceFill($p))->filter->actif
        ->sortBy([fn ($a, $b) => ($ordreCapsule[$a->capsule] ?? 9) <=> ($ordreCapsule[$b->capsule] ?? 9), ['ordre', 'asc']])->map(fn ($p) => [
        'id' => $p->slug, 'type' => $p->type, 'nom' => $p->nom, 'couleur' => $p->couleur, 'prix' => $p->prix,
        'capsule' => $p->capsule, 'capsuleNom' => \App\Models\Produit::CAPSULES[$p->capsule] ?? $p->capsule,
        'face' => \App\Models\Produit::urlImage($p->image_face), 'dos' => \App\Models\Produit::urlImage($p->image_dos),
    ])->values();
    $logo = \App\Models\Media::url($medias['logo'][0]->fichier ?? 'assets/logotiako.png');
    $partage = [
        'titre' => 'Tiakolisé et fière × Mélo Décalé',
        'texte' => 'T-shirts oversize en série limitée. Fait par nous, pour nous : monétisez les clips afro francophones.',
        'image' => \App\Models\Media::url($medias['partage'][0]->fichier ?? 'og-image.jpg'),
    ];
@endphp
<meta name="description" content="{{ $partage['texte'] }}">
<meta name="theme-color" content="#0d0907">
<link rel="canonical" href="{{ $site }}/">
{{-- aperçu du lien partagé (WhatsApp, Instagram, Facebook, X, iMessage…) --}}
<meta property="og:type" content="website">
<meta property="og:site_name" content="Tiakolisé et fière">
<meta property="og:locale" content="fr_FR">
<meta property="og:url" content="{{ $site }}/">
<meta property="og:title" content="{{ $partage['titre'] }}">
<meta property="og:description" content="{{ $partage['texte'] }}">
<meta property="og:image" content="{{ $absolu($partage['image']) }}">
<meta property="og:image:secure_url" content="{{ $absolu($partage['image']) }}">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Deux personnes portent le t-shirt Warning : Monétisez les clips afro francophones">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $partage['titre'] }}">
<meta name="twitter:description" content="{{ $partage['texte'] }}">
<meta name="twitter:image" content="{{ $absolu($partage['image']) }}">
@include('partials.icones')
<!-- écran de chargement : une seule fois par visite, et seulement si JS est actif -->
<script>try{if(!sessionStorage.getItem("tk-intro"))document.documentElement.classList.add("intro-on")}catch{}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&family=Archivo:ital,wdth,wght@0,62..125,400..800;1,62..125,400..800&display=swap">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-WJ59PX48"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
<body>

<!-- ============ 0. CHARGEMENT — le message, puis le rideau monte ============ -->
<div class="intro" id="intro" aria-hidden="true">
  <p class="intro__txt"><span class="intro__w is-ocre" style="--i:0"><span>Monétisez</span></span> <span class="intro__w" style="--i:1"><span>les</span></span> <span class="intro__w" style="--i:2"><span>clips</span></span> <span class="intro__w is-red" style="--i:3"><span>afro</span></span> <span class="intro__w" style="--i:4"><span>francophones</span></span></p>
</div>


<!-- ============ 1. HERO — la fille qui porte le t-shirt ============ -->
<header class="hero" id="top">
  <div class="hero__top">
    <img class="hero__logo" src="{{ $logo }}" alt="tiakolisé et fière">
  </div>
  <h1>Tiakolisé et fière — Mélo Décalé</h1>
  <div class="hero__cols">
    @foreach ($medias['hero'] ?? [] as $col)
      <figure class="hero__col" style="margin:0">
        @if ($col->est_video)
          <video src="{{ $col->url }}" @if ($col->poster) poster="{{ $col->poster_url }}" @endif autoplay muted loop playsinline preload="auto"></video>
        @else
          <img src="{{ $col->url }}" alt="{{ $col->legende }}">
        @endif
        @if ($col->legende)<figcaption>{{ $col->legende }}</figcaption>@endif
      </figure>
    @endforeach
  </div>
  <a href="#collection" class="hero__suite" aria-label="Voir la collection"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v15M5 12l7 7 7-7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
  <div class="marquee" aria-label="Fait par nous et pour nous. Parce que notre voix compte. Monétisez les clips afro francophones.">
    <div class="marquee__track" aria-hidden="true" data-repeat>
      <span>Fait par nous et pour nous</span><span>Parce que notre voix compte</span><span>Monétisez les clips afro francophones</span>
    </div>
  </div>
</header>

<main>
<!-- ============ 2. LES CINTRES — défilement horizontal piloté par le scroll ============ -->
<section class="rack" id="collection" aria-label="La collection">
  <div class="rack__stage">
    <div class="rack__head">
      <p id="capsule-nom">Tiakolisé et fièrs</p>
      <p>Fait par nous, pour nous !</p>
      <!-- repère de scroll : sinon, sur mobile, on ne devine pas qu'il faut défiler pour changer de pièce -->
      <p class="rack__scroll" id="scroll-hint" aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v15M5 12l7 7 7-7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg><span id="scroll-texte">Défile pour la pièce suivante</span><b id="scroll-num"></b></p>
    </div>
    <div class="rack__names" id="names" aria-hidden="true"></div>
    <div class="rack__slides" id="slides"></div>
    <div class="rack__dots" id="dots" aria-hidden="true"></div>
    <!-- flèches du carrousel (mobile uniquement) -->
    <button type="button" class="rack__fleche rack__fleche--prec" id="precedente" aria-label="Pièce précédente"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    <button type="button" class="rack__fleche rack__fleche--suiv" id="suivante" aria-label="Pièce suivante"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    <div class="rack__foot">
      <div class="rack__info">
        <span class="rack__count" id="count"></span>
        <span class="rack__detail" id="detail">Chargement de la collection…</span>
        <span class="rack__hint" id="hint">Passe la souris sur le t-shirt pour voir le dos</span>
      </div>
      <div class="rack__side">
        <span class="rack__price" id="prix"></span>
      </div>
    </div>
  </div>
</section>


<!-- ============ 3. MUR DE TÉLÉS — images du clip Mélo Décalé ============ -->
<section class="tvroom" id="clip" aria-label="Mélo Décalé, le clip">
  <div class="tvroom__head">
    <img src="{{ $logo }}" alt="Mélo Décalé">
    <p class="tvroom__accroche">Plus qu’une passion</p>
    <p>Une identité, un état d’esprit et une communauté réunie par la musique et l’univers de Tiakola.</p>
    <p class="tvroom__fier"><strong>Être Tiakolisé</strong>, c’est vibrer au même rythme, partager la même énergie et être fier de faire partie du mouvement. 🇨🇮🌍</p>
  </div>
  <div class="wall" id="wall" aria-hidden="true"></div>

  <div class="film" aria-label="Mélo Décalé. Fait par nous, pour nous. Parce que notre voix compte. Monétisez les clips afro francophones.">
    <div class="film__track" id="film" aria-hidden="true"></div>
  </div>
</section>

</main>

<footer class="foot">
    <img src="{{ $logo }}" alt="Mélo Décalé">
  <p>Pièces uniques en série limitée, en soutien à Tiakola.</p>
</footer>

@php
    $mediasJs = [
        'tv' => ($medias['tv_image'] ?? collect())->map(fn ($m) => $m->url)->values(),
        'tvVideos' => ($medias['tv_video'] ?? collect())->map(fn ($v) => ['src' => $v->url, 'poster' => $v->poster_url])->values(),
    ];
@endphp
<script>window.MEDIAS = @json($mediasJs); window.CATALOGUE = @json($catalogue);</script>




</body>
</html>
