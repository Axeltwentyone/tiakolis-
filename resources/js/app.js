/* =========================================================
   Site Tiakolisé et fière
   Vitrine statique : les pièces sont écrites dans la page (php artisan vitrine:generer).
   ========================================================= */
/* Vitrine : les pièces et leurs prix sont écrits dans la page (window.CATALOGUE), sans serveur ni commande. */
let PIECES = [];               // [{id, type, nom, couleur, prix, capsule, capsuleNom, face, dos}]
const fcfa = n => n.toLocaleString("fr-FR").replace(/\s/g," ")+" FCFA";

/* Écrans des télés : remplacer par des captures du clip « Mélo Décalé » (images .jpg ou vidéos .mp4).
   En attendant, ce sont des images du shooting. */
// écrans du mur de télés : back office « Photos du site », fournis par la page (window.MEDIAS)
const CLIP_SOURCES = window.MEDIAS?.tv?.length ? window.MEDIAS.tv : Array.from({length:14},(_,i)=>`/assets/tv/still-${String(i+1).padStart(2,"0")}.jpg`);
const TV_VIDEOS = window.MEDIAS?.tvVideos?.length ? window.MEDIAS.tvVideos : [{src:"/assets/shoot-6569.mp4",poster:"/assets/shoot-6569.jpg"},{src:"/assets/shoot-6570.mp4",poster:"/assets/shoot-6570.jpg"}]; // télés qui jouent en vidéo
const FILM_WORDS = ["Mélo","Décalé","Fait","par","nous","pour","nous","Parce","que","notre","voix","compte","Monétisez","les","clips","Afro","Francophones"];
const RED = new Set(["Décalé","Afro","voix"]), OCRE = new Set(["Monétisez"]);

const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;

/* ---------- 0. Chargement : les mots montent, pause, puis le rideau glisse vers le haut ---------- */
(function intro(){
  const el=document.getElementById("intro"), html=document.documentElement;
  if(!html.classList.contains("intro-on")){ el.remove(); return; }
  try{ sessionStorage.setItem("tk-intro","1"); }catch{}
  let parti=false;
  const fin=()=>{ html.classList.remove("intro-on","intro-part"); el.remove(); };
  const part=()=>{
    if(parti) return; parti=true;
    html.classList.add("intro-part"); el.classList.add("is-out");
    el.addEventListener("transitionend",fin,{once:true});
    setTimeout(fin,1500); // filet de sécurité si transitionend ne vient pas
  };
  setTimeout(part, reduce?500:2100);
  el.addEventListener("pointerdown",part); // toucher/cliquer = passer
  addEventListener("keydown",part,{once:true});
})();

/* ---------- 1. Marquee : duplique le contenu pour une boucle sans couture ---------- */
document.querySelectorAll("[data-repeat]").forEach(t=>{ const h=t.innerHTML; t.innerHTML=h.repeat(4); });

/* ---------- Catalogue : écrit dans la page ---------- */
const catalogue = (function(){
  const ecouteurs=[];
  return {
    charge(){ PIECES=window.CATALOGUE||[]; if(!PIECES.length) throw new Error("catalogue vide"); ecouteurs.forEach(f=>f()); },
    surChange(f){ ecouteurs.push(f); },
  };
})();

/* ---------- 2. Collection : 1 t-shirt au centre, change au scroll, se retourne au survol ---------- */
const collection = (function(){
  const section=document.getElementById("collection"), slides=document.getElementById("slides"),
        names=document.getElementById("names"), dots=document.getElementById("dots"),
        count=document.getElementById("count"), detail=document.getElementById("detail"), hint=document.getElementById("hint"),
        prix=document.getElementById("prix"),
        scrollHint=document.getElementById("scroll-hint"), capsuleNom=document.getElementById("capsule-nom"), scrollTexte=document.getElementById("scroll-texte"), scrollNum=document.getElementById("scroll-num");
  const touch=matchMedia("(hover: none)").matches;
  const HINT=touch?"↻ Touche le t-shirt pour voir le dos":hint.textContent;
  hint.textContent=HINT;
  // mobile : carrousel horizontal (défile tout seul de droite à gauche, flèches, glisser) ; ordinateur : la pièce change au scroll
  const ecranMobile=matchMedia("(max-width: 760px)");
  let carrousel=ecranMobile.matches;
  let S=[], cur=-1;

  function construit(){
    slides.innerHTML=names.innerHTML=dots.innerHTML="";
    placeDots();
    S=PIECES.map((p,k)=>{
      const f=document.createElement("figure"); f.className="slide";
      f.innerHTML=`<button class="tee" type="button" aria-label="Retourner le t-shirt ${p.nom} ${p.couleur}">
        <span class="tee__inner"><span class="tee__face"><img src="${p.face}" alt="${p.nom} ${p.couleur}, face"></span>
        <span class="tee__face tee__face--dos"><img src="${p.dos}" alt="${p.nom} ${p.couleur}, dos : Warning, monétisez les clips afro francophones"></span></span></button>`;
      f.querySelector(".tee").addEventListener("click",e=>{
        const dos=e.currentTarget.classList.toggle("is-flipped"); // 1er toucher : le dos, 2e : la face
        if(!carrousel) return;
        if(dos) hint.textContent="↻ Touche encore pour voir la face";
        else hint.classList.add("is-compris"); // aller-retour fait : l'étiquette s'efface
      });
      slides.appendChild(f);
      const n=document.createElement("div"); n.className="rack__name"; n.textContent=p.nom; names.appendChild(n);
      const d=document.createElement("span"); dots.appendChild(d);
      d.addEventListener("click",()=>{ if(!carrousel || k===cur) return; geste(); set(k,k>cur?1:-1); });
      return {f,n,d};
    });
    cur=-1; if(carrousel) set(0); else onScroll();
  }

  /** dir : +1 = pièce suivante (arrive par la droite), -1 = précédente (arrive par la gauche), 0 = scroll (ordinateur) */
  function set(i,dir=0){
    if(i===cur) return; cur=i;
    if(carrousel && dir){
      // la pièce qui arrive est d'abord placée, sans animation, du côté d'où elle doit entrer
      for(const el of [S[i].f,S[i].n]){ el.style.transition="none"; el.classList.remove("is-active"); el.classList.toggle("is-before",dir<0); }
      void S[i].f.offsetWidth;
      for(const el of [S[i].f,S[i].n]) el.style.transition="";
    }
    S.forEach((o,k)=>{
      // carrousel : toutes les autres pièces sortent du côté opposé ; scroll : celles d'avant au-dessus, celles d'après en dessous
      const avant = carrousel ? (dir ? dir>0 : k<i) : k<i;
      for(const el of [o.f,o.n]){ el.classList.toggle("is-active",k===i); el.classList.toggle("is-before",k!==i && avant); }
      o.d.classList.toggle("is-active",k===i);
      if(k!==i) o.f.querySelector(".tee").classList.remove("is-flipped");
      if(k!==i && carrousel && !hint.classList.contains("is-compris")) hint.textContent=HINT; // nouvelle pièce, de face
    });
    const p=PIECES[i];
    count.innerHTML=`${String(i+1).padStart(2,"0")}<small> / ${String(PIECES.length).padStart(2,"0")}</small>`;
    detail.textContent=`${p.type} · ${p.nom} · ${p.couleur}`;
    // plusieurs capsules en vente (Warning, Tracklist) : le titre affiche celle de la pièce
    if(capsuleNom && new Set(PIECES.map(x=>x.capsule)).size>1 && capsuleNom.textContent!==p.capsuleNom){
      capsuleNom.textContent=p.capsuleNom; capsuleNom.classList.remove("is-change"); void capsuleNom.offsetWidth; capsuleNom.classList.add("is-change");
    }
    // repère de scroll : « pièce suivante » jusqu'à la dernière, puis rappel du retournement
    const fin=i===PIECES.length-1;
    scrollTexte.textContent= carrousel
      ? (touch?"Glisse ou touche les flèches":"Clique sur les flèches")
      : fin ? (touch?"Touche le t-shirt : le dos":"Survole le t-shirt : le dos") : "Défile pour la pièce suivante";
    scrollHint.classList.toggle("is-fin",fin && !carrousel);
    scrollNum.textContent=`${i+1}/${PIECES.length}`;
    prix.textContent=fcfa(p.prix);
  }
  function onScroll(){
    if(!PIECES.length || carrousel) return;
    const r=section.getBoundingClientRect(), span=section.offsetHeight-innerHeight;
    const prog=Math.min(.9999,Math.max(0,-r.top/span));
    set(Math.floor(prog*PIECES.length));
  }
  addEventListener("scroll",onScroll,{passive:true}); addEventListener("resize",onScroll);

  /* ----- carrousel mobile ----- */
  // mobile : les points passent en bas à droite, sur la ligne du compteur (dans le pied) ; ordinateur : à droite de l'écran
  // l'indication « Touche le t-shirt » devient une étiquette posée sur le t-shirt
  const foot=section.querySelector(".rack__foot"), placeOrigine=dots.nextElementSibling, info=hint.parentElement;
  function placeDots(){
    section.classList.toggle("rack--carrousel",carrousel);
    section.style.height=carrousel?"":(N()+1)*100+"vh";
    if(carrousel){ foot.prepend(dots); slides.after(hint); } else { placeOrigine.before(dots); info.append(hint); }
  }
  const N=()=>PIECES.length;
  const suivante=()=>set((cur+1)%N(),1), precedente=()=>set((cur-1+N())%N(),-1);
  // défilement auto : en pause quand le client agit (8 s), retourne un t-shirt, ou ne voit pas la collection
  let dernierGeste=0, visible=false;
  const geste=()=>{ dernierGeste=Date.now(); };
  new IntersectionObserver(([e])=>{ visible=e.isIntersecting; },{threshold:.6}).observe(section);
  if(!reduce) setInterval(()=>{
    if(!carrousel || !N() || !visible || document.hidden) return;
    if(Date.now()-dernierGeste<8000 || S[cur]?.f.querySelector(".tee").classList.contains("is-flipped")) return;
    suivante();
  },4500);
  document.getElementById("suivante").addEventListener("click",()=>{ geste(); suivante(); });
  document.getElementById("precedente").addEventListener("click",()=>{ geste(); precedente(); });
  // glisser du doigt (horizontalement) pour changer de pièce
  const stage=section.querySelector(".rack__stage");
  let x0=null, y0=0;
  stage.addEventListener("touchstart",e=>{ geste(); if(!carrousel) return; x0=e.touches[0].clientX; y0=e.touches[0].clientY; },{passive:true});
  stage.addEventListener("touchend",e=>{
    if(x0===null) return;
    const dx=e.changedTouches[0].clientX-x0, dy=e.changedTouches[0].clientY-y0; x0=null;
    if(Math.abs(dx)>45 && Math.abs(dx)>Math.abs(dy)*1.3){ geste(); dx<0?suivante():precedente(); }
  },{passive:true});
  // passage ordinateur ↔ mobile (rotation, fenêtre redimensionnée)
  ecranMobile.addEventListener("change",e=>{
    carrousel=e.matches; if(!N()) return;
    placeDots();
    const i=Math.max(0,cur); cur=-1; if(carrousel) set(i); else onScroll();
  });

  let construite=false;
  catalogue.surChange(()=>{ if(!construite){ construite=true; construit(); } });
  return {
    erreur(){ detail.textContent="La collection arrive bientôt."; },
  };
})();

try{ catalogue.charge(); }catch{ collection.erreur(); }

/* ---------- 3. Mur de télés ---------- */
(function tvs(){
  // bruit statique généré une fois
  const c=document.createElement("canvas"); c.width=c.height=160; const x=c.getContext("2d"), d=x.createImageData(160,160);
  for(let i=0;i<d.data.length;i+=4){const v=Math.random()*255|0; d.data[i]=d.data[i+1]=d.data[i+2]=v; d.data[i+3]=255;}
  x.putImageData(d,0,0); document.documentElement.style.setProperty("--noise",`url(${c.toDataURL()})`);

  const wall=document.getElementById("wall"), N=9, withPanel=[0,2,5,7], withAnt=[1,3];
  let k=0; const next=()=>CLIP_SOURCES[(k++)%CLIP_SOURCES.length];
  const tvs=[];
  for(let i=0;i<N;i++){
    const tv=document.createElement("div"); tv.className="tv"+(withPanel.includes(i)?" tv--side":"");
    const vid = i===2 ? TV_VIDEOS[0] : i===6 ? TV_VIDEOS[1] : null;
    const media = vid ? `<video src="${vid.src}" ${vid.poster?`poster="${vid.poster}"`:""} autoplay muted loop playsinline></video>` : `<img src="${next()}" alt="" loading="lazy">`;
    tv.innerHTML = (withAnt.includes(i)?'<span class="tv__ant"></span>':'') +
      `<div class="tv__screen">${media}<span class="tv__static"></span><span class="tv__osd">CH ${String(i+2).padStart(2,"0")}</span></div>` +
      (withPanel.includes(i)?'<div class="tv__panel"><span class="tv__knob"></span><span class="tv__knob"></span><span class="tv__grill"></span></div>':'');
    wall.appendChild(tv); tvs.push(tv);
  }
  if(reduce) return;
  // zapping aléatoire
  setInterval(()=>{
    const tv=tvs[Math.random()*N|0], img=tv.querySelector("img"); if(!img) return;
    tv.classList.add("is-switching");
    setTimeout(()=>{ img.src=next(); const o=tv.querySelector(".tv__osd"); o.textContent="CH "+String(Math.random()*90+10|0); },160);
    setTimeout(()=>tv.classList.remove("is-switching"),340);
  },650);
})();

/* ---------- Pellicule : les mots avancent image par image, sans jamais s'arrêter ---------- */
(function film(){
  const t=document.getElementById("film");
  const words=[...FILM_WORDS,...FILM_WORDS];
  t.innerHTML=words.map(w=>`<div class="film__frame${RED.has(w)?" is-red":OCRE.has(w)?" is-ocre":""}">${w}</div>`).join("");
  if(reduce) return;
  setInterval(()=>{
    const f=t.firstElementChild, step=f.getBoundingClientRect().width;
    t.style.transition="transform .22s cubic-bezier(.7,0,.3,1)"; t.style.transform=`translateX(${-step}px)`;
    setTimeout(()=>{ t.style.transition="none"; t.appendChild(f); t.style.transform="translateX(0)"; },240);
  },520);
})();
