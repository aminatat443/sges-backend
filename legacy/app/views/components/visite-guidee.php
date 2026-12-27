<?php
// Visite guidee du portail patient, affichee a la premiere connexion (ignorable).
// Rendu uniquement si $montrerVisite est vrai (gere par l'appelant).
$etapes = [
    ['icone' => 'graphique', 'titre' => 'Bienvenue dans votre espace', 'texte' => "Voici votre espace personnel CHU Novacare. Laissez-nous vous présenter l'essentiel en quelques secondes."],
    ['icone' => 'calendrier', 'titre' => 'Rendez-vous & consultations', 'texte' => "Prenez rendez-vous ou programmez une consultation en ligne, et réglez votre ticket par Wave ou Orange Money — sans faire la queue."],
    ['icone' => 'presse-papiers', 'titre' => 'Vos résultats', 'texte' => "Consultez et téléchargez vos comptes rendus d'examens dès qu'ils sont disponibles, dans l'onglet « Examens & résultats »."],
    ['icone' => 'cloche', 'titre' => 'Rappels & notifications', 'texte' => "La cloche en haut à droite vous prévient, et un e-mail vous est envoyé, la veille de chaque rendez-vous, consultation ou examen."],
    ['icone' => 'coeur-pouls', 'titre' => "Besoin d'aide ?", 'texte' => "L'assistant et WhatsApp, en bas à droite, répondent à vos questions à tout moment."],
    ['icone' => 'utilisateur', 'titre' => 'Votre profil', 'texte' => "Complétez votre profil (dont votre date de naissance) via votre avatar en bas à gauche : cela relie votre compte à votre dossier médical."],
];
?>
<div class="visite" id="visite" data-url="<?= e(url('/espace/visite-guidee/vue')) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <div class="visite-carte" role="dialog" aria-modal="true" aria-label="Visite guidée">
    <button type="button" class="visite-ignorer" id="visite-ignorer">Ignorer</button>
    <?php foreach ($etapes as $i => $etape): ?>
      <div class="visite-etape<?= $i === 0 ? ' actif' : '' ?>" data-etape="<?= $i ?>">
        <span class="visite-ico"><?= sges_icone($etape['icone'], 30) ?></span>
        <h3><?= e($etape['titre']) ?></h3>
        <p><?= e($etape['texte']) ?></p>
      </div>
    <?php endforeach; ?>

    <div class="visite-points" id="visite-points">
      <?php foreach ($etapes as $i => $etape): ?>
        <span class="visite-point<?= $i === 0 ? ' actif' : '' ?>"></span>
      <?php endforeach; ?>
    </div>

    <div class="visite-pied">
      <button type="button" class="sges-btn sges-btn-secondary" id="visite-prec" style="visibility:hidden;">Précédent</button>
      <button type="button" class="sges-btn sges-btn-primary" id="visite-suiv">Suivant</button>
    </div>
  </div>
</div>

<style>
  .visite { position: fixed; inset: 0; z-index: 2000; display: grid; place-items: center; padding: 20px;
    background: rgba(15,23,42,.55); backdrop-filter: blur(2px); animation: visite-fond .2s ease; }
  .visite-carte { position: relative; width: 100%; max-width: 420px; background: var(--sges-surface, #fff);
    border-radius: 22px; box-shadow: 0 30px 70px rgba(15,23,42,.35); padding: 30px 26px 22px; text-align: center; }
  .visite-ignorer { position: absolute; top: 14px; right: 16px; border: 0; background: none; cursor: pointer;
    font-size: 13px; font-weight: 600; color: var(--sges-text-muted, #94A3B8); }
  .visite-ignorer:hover { color: var(--sges-text, #0F172A); }
  .visite-etape { display: none; }
  .visite-etape.actif { display: block; animation: visite-appar .25s ease; }
  .visite-ico { width: 62px; height: 62px; border-radius: 18px; display: grid; place-items: center; margin: 6px auto 16px;
    background: linear-gradient(135deg, #3DB1E1, #1E9AD1); color: #fff; }
  .visite-carte h3 { font-size: 20px; margin: 0 0 8px; color: var(--sges-text, #0F172A); }
  .visite-carte p { font-size: 14.5px; line-height: 1.6; color: var(--sges-text-secondary, #475569); margin: 0; }
  .visite-points { display: flex; justify-content: center; gap: 7px; margin: 22px 0 18px; }
  .visite-point { width: 8px; height: 8px; border-radius: 999px; background: var(--sges-border, #E2E8F0); transition: all .2s; }
  .visite-point.actif { width: 22px; background: #3DB1E1; }
  .visite-pied { display: flex; gap: 10px; justify-content: space-between; }
  .visite-pied .sges-btn { flex: 1; justify-content: center; }
  @keyframes visite-fond { from { opacity: 0; } to { opacity: 1; } }
  @keyframes visite-appar { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
</style>

<script>
(function () {
  var racine = document.getElementById('visite');
  if (!racine) { return; }
  var etapes = racine.querySelectorAll('.visite-etape');
  var points = racine.querySelectorAll('.visite-point');
  var prec = document.getElementById('visite-prec');
  var suiv = document.getElementById('visite-suiv');
  var ignorer = document.getElementById('visite-ignorer');
  var courant = 0;
  var total = etapes.length;

  function afficher(n) {
    courant = Math.max(0, Math.min(total - 1, n));
    etapes.forEach(function (e, i) { e.classList.toggle('actif', i === courant); });
    points.forEach(function (p, i) { p.classList.toggle('actif', i === courant); });
    prec.style.visibility = courant === 0 ? 'hidden' : 'visible';
    suiv.textContent = courant === total - 1 ? 'Terminer' : 'Suivant';
  }

  function terminer() {
    racine.remove();
    var url = racine.getAttribute('data-url');
    fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: '_csrf=' + encodeURIComponent(racine.getAttribute('data-csrf'))
    }).catch(function () { /* silencieux */ });
  }

  prec.addEventListener('click', function () { afficher(courant - 1); });
  suiv.addEventListener('click', function () { if (courant === total - 1) { terminer(); } else { afficher(courant + 1); } });
  ignorer.addEventListener('click', terminer);
  afficher(0);
})();
</script>
