<?php
$estPatient = !empty($_SESSION['patient_id']);
$images = $imagesHero ?? [];
// Cible du bouton "Prendre un rendez-vous" : la reservation si le patient est connecte, sinon la
// modale de connexion (attribut data-ouvrir-connexion gere en JS par le layout public).
$lienRdv = $estPatient ? e(url('/espace/rendez-vous/nouveau')) : '#';
$attrRdv = $estPatient ? '' : 'data-ouvrir-connexion';
?>
<!-- ===================== HERO (diaporama plein cadre) ===================== -->
<section class="portail-hero">
  <div class="portail-hero-media" id="hero-media">
    <?php if ($images === []): ?>
      <div class="portail-slide actif" style="background:linear-gradient(120deg,#0b3a52,#197EAD);"></div>
    <?php else: ?>
      <?php foreach ($images as $i => $img): ?>
        <div class="portail-slide <?= $i === 0 ? 'actif' : '' ?>" style="background-image:url('<?= e($img) ?>');"></div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="portail-hero-inner">
    <div class="portail-conteneur portail-hero-2col">
      <div class="portail-hero-contenu">
      <span class="portail-badge-etab"><?= sges_icone('batiment', 15) ?> CHU Novacare · Dakar</span>
      <h1>Vos soins à Fann, plus simples et plus rapides.</h1>
      <p class="sous">
        Le CHU Novacare met en ligne la prise de rendez-vous et
        l'achat de votre ticket de consultation. Réservez un créneau, payez avec Wave ou Orange Money,
        et présentez-vous à l'heure — sans faire la queue.
      </p>
      <div class="portail-hero-actions">
        <a href="<?= $lienRdv ?>" <?= $attrRdv ?> class="portail-btn portail-btn-primaire portail-btn-lg"><?= sges_icone('calendrier', 18) ?>Prendre un rendez-vous</a>
        <?php if ($estPatient): ?>
          <a href="<?= e(url('/espace')) ?>" class="portail-btn portail-btn-contour-blanc portail-btn-lg"><?= sges_icone('graphique', 18) ?>Mon espace</a>
        <?php else: ?>
          <a href="#" data-ouvrir-inscription class="portail-btn portail-btn-contour-blanc portail-btn-lg"><?= sges_icone('utilisateur-plus', 18) ?>Créer un compte</a>
        <?php endif; ?>
      </div>
      <div class="portail-hero-chiffres">
        <div class="portail-hero-chiffre"><span class="ico"><?= sges_icone('stethoscope', 18) ?></span><span class="txt"><strong>180</strong>médecins</span></div>
        <div class="portail-hero-chiffre"><span class="ico"><?= sges_icone('coeur-pouls', 18) ?></span><span class="txt"><strong>35</strong>services</span></div>
        <div class="portail-hero-chiffre"><span class="ico"><?= sges_icone('calendrier', 18) ?></span><span class="txt"><strong>20 000</strong>rendez-vous / mois</span></div>
        <div class="portail-hero-chiffre"><span class="ico"><?= sges_icone('etoile', 18) ?></span><span class="txt"><strong>100 %</strong>de satisfaction</span></div>
      </div>
      </div><!-- /portail-hero-contenu -->

      <div class="portail-hero-glass">
        <h3><?= sges_icone('coche', 16) ?> Accès rapide</h3>
        <a href="<?= $lienRdv ?>" <?= $attrRdv ?> class="portail-hero-glass-item">
          <span class="ico"><?= sges_icone('calendrier', 18) ?></span>
          <span>Prendre un rendez-vous<small>Créneau libre — RDV de 30 min</small></span>
        </a>
        <a href="<?= $estPatient ? e(url('/espace')) : '#' ?>" <?= $estPatient ? '' : 'data-ouvrir-connexion' ?> class="portail-hero-glass-item">
          <span class="ico"><?= sges_icone('coche', 18) ?></span>
          <span>Ticket de consultation<small>Paiement Wave / Orange Money</small></span>
        </a>
        <a href="<?= $estPatient ? e(url('/espace/examens')) : '#' ?>" <?= $estPatient ? '' : 'data-ouvrir-connexion' ?> class="portail-hero-glass-item">
          <span class="ico"><?= sges_icone('telecharger', 18) ?></span>
          <span>Mes résultats<small>Radio, scanner, IRM, analyses</small></span>
        </a>
      </div>
    </div>
  </div>

  <?php if (count($images) > 1): ?>
    <div class="portail-hero-points" id="hero-points">
      <?php foreach ($images as $i => $img): ?>
        <button class="portail-hero-point <?= $i === 0 ? 'actif' : '' ?>" data-i="<?= (int) $i ?>" aria-label="Image <?= (int) $i + 1 ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- ===================== SERVICES ===================== -->
<section class="portail-section alt" id="services">
  <div class="portail-conteneur">
    <div class="portail-section-titre">
      <span class="kicker">Un pôle d'excellence</span>
      <h2>Nos services</h2>
      <p>Un hôpital universitaire de référence pour près de deux millions d'habitants, réputé bien au-delà de Dakar et de la sous-région.</p>
    </div>
    <div class="portail-grille">
      <?php foreach ($services as $service): ?>
        <a href="<?= e(url('/service/' . $service['slug'])) ?>" class="portail-service lien">
          <span class="ico"><?= sges_icone($service['icone'], 22) ?></span>
          <h3><?= e($service['titre']) ?></h3>
          <p><?= e($service['description']) ?></p>
          <?php
          $typeClasse = $service['type'] === 'ticket' ? 'type-ticket' : ($service['type'] === 'prescription' ? 'type-prescription' : 'type-rdv');
          $tagService = $service['type'] === 'ticket' ? sges_icone('coche', 13) . ' Sans rendez-vous' : ($service['type'] === 'prescription' ? sges_icone('info', 13) . ' Sur prescription' : sges_icone('calendrier', 13) . ' Sur rendez-vous');
          ?>
          <span class="repere <?= $typeClasse ?>"><?= $tagService ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===================== COMMENT CA MARCHE ===================== -->
<section class="portail-section" id="etapes">
  <div class="portail-conteneur">
    <div class="portail-section-titre">
      <span class="kicker">Simple et rapide</span>
      <h2>Comment ça marche</h2>
      <p>Quatre étapes pour réserver et payer votre consultation, sans vous déplacer et sans faire la queue.</p>
    </div>
    <div class="portail-etapes">
      <?php foreach ($etapes as $etape): ?>
        <div class="portail-etape">
          <h4><?= e($etape['titre']) ?></h4>
          <p><?= e($etape['description']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===================== ACCES ===================== -->
<section class="portail-section alt" id="acces">
  <div class="portail-conteneur portail-2col">
    <div>
      <div class="portail-section-titre" style="text-align:left;margin:0 0 20px;">
        <span class="kicker">Nous trouver</span>
        <h2 style="margin-top:8px;">Accès & horaires</h2>
      </div>
      <div class="portail-carte">
        <p style="margin-bottom:10px;"><strong><?= sges_icone('batiment', 15) ?> Adresse</strong><br>Avenue Cheikh Anta Diop, Fann Résidence, BP 5035 Dakar, Sénégal</p>
        <p style="margin-bottom:10px;"><strong><?= sges_icone('horloge', 15) ?> Consultations</strong><br>Du lundi au vendredi, 8h – 13h (selon les services)</p>
        <p style="margin-bottom:10px;"><strong><?= sges_icone('alerte', 15) ?> Urgences</strong><br>24h/24 et 7j/7 · SAMU national : 1515</p>
        <p style="margin:0;"><strong><?= sges_icone('cloche', 15) ?> Standard</strong><br>+221 33 869 18 18</p>
      </div>
    </div>
    <div>
      <div class="portail-cta">
        <h2>Prêt à prendre rendez-vous ?</h2>
        <p>Créez votre compte en 2 minutes et réservez votre créneau dès aujourd'hui.</p>
        <?php if ($estPatient): ?>
          <a href="<?= e(url('/espace/rendez-vous/nouveau')) ?>" class="portail-btn portail-btn-succes portail-btn-lg"><?= sges_icone('calendrier', 18) ?>Prendre un rendez-vous</a>
        <?php else: ?>
          <a href="#" data-ouvrir-inscription class="portail-btn portail-btn-succes portail-btn-lg"><?= sges_icone('utilisateur-plus', 18) ?>Créer mon compte</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  // Diaporama du hero : fondu enchaine automatique + points de navigation.
  var slides = Array.prototype.slice.call(document.querySelectorAll('#hero-media .portail-slide'));
  if (slides.length < 2) { return; }
  var points = Array.prototype.slice.call(document.querySelectorAll('#hero-points .portail-hero-point'));
  var courant = 0, timer = null;

  function afficher(i) {
    courant = (i + slides.length) % slides.length;
    slides.forEach(function (s, idx) { s.classList.toggle('actif', idx === courant); });
    points.forEach(function (p, idx) { p.classList.toggle('actif', idx === courant); });
  }
  function demarrer() { timer = setInterval(function () { afficher(courant + 1); }, 5000); }
  function relancer() { clearInterval(timer); demarrer(); }

  points.forEach(function (p) { p.addEventListener('click', function () { afficher(parseInt(this.getAttribute('data-i'), 10) || 0); relancer(); }); });
  demarrer();
})();
</script>
