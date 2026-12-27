<?php
// Widget WhatsApp du site CHU Novacare : bouton flottant + redaction d'un message depuis le site
// (ouvre WhatsApp pre-rempli). A inclure avant </body>.
// NOTE : remplacer le numero par le vrai numero WhatsApp de l'etablissement (format international,
// sans "+" ni espaces). Ex. Senegal : 221 suivi du numero.
$numeroWhatsApp = '221708289273';
?>
<div class="wa" id="wa" data-numero="<?= e($numeroWhatsApp) ?>">
  <button type="button" class="wa-bulle" id="wa-ouvrir" aria-label="Nous contacter sur WhatsApp" aria-expanded="false">
    <svg width="26" height="26" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16.02 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.6 4.46 1.73 6.4L3.2 28.8l6.56-1.72a12.7 12.7 0 0 0 6.25 1.6h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.64-3.75-9.06A12.72 12.72 0 0 0 16.02 3.2zm0 2.13c2.85 0 5.52 1.11 7.53 3.12a10.6 10.6 0 0 1 3.12 7.55c0 5.87-4.78 10.65-10.66 10.65a10.6 10.6 0 0 1-5.42-1.48l-.39-.23-4.03 1.06 1.08-3.93-.25-.4a10.6 10.6 0 0 1-1.62-5.67c0-5.87 4.78-10.65 10.64-10.65zm-5.83 5.72c-.27 0-.71.1-1.08.51-.37.4-1.42 1.38-1.42 3.37 0 1.99 1.45 3.91 1.65 4.18.2.27 2.85 4.35 7.03 5.94 3.47 1.32 4.18 1.06 4.93.99.75-.07 2.43-.99 2.77-1.95.34-.96.34-1.78.24-1.95-.1-.17-.37-.27-.78-.47-.4-.2-2.43-1.2-2.8-1.34-.37-.13-.65-.2-.92.2-.27.4-1.06 1.34-1.3 1.62-.24.27-.48.3-.88.1-.4-.2-1.71-.63-3.25-2.01-1.2-1.07-2.01-2.4-2.25-2.8-.24-.4-.03-.62.18-.82.18-.18.4-.47.6-.71.2-.24.27-.4.4-.67.13-.27.07-.5-.03-.7-.1-.2-.9-2.2-1.26-3.01-.3-.67-.6-.68-.87-.7l-.75-.01z"/></svg>
    <svg class="wa-croix" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
  </button>

  <div class="wa-fenetre" role="dialog" aria-label="Contact WhatsApp">
    <div class="wa-tete">
      <span class="wa-avatar"><svg width="22" height="22" viewBox="0 0 32 32" fill="currentColor"><path d="M16.02 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.6 4.46 1.73 6.4L3.2 28.8l6.56-1.72a12.7 12.7 0 0 0 6.25 1.6h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.64-3.75-9.06A12.72 12.72 0 0 0 16.02 3.2zm-5.83 8.05c.27.02.57.03.87.7.36.81 1.16 2.81 1.26 3.01.1.2.16.43.03.7-.13.27-.2.43-.4.67-.2.24-.42.53-.6.71-.21.2-.42.42-.18.82.24.4 1.05 1.73 2.25 2.8 1.54 1.38 2.85 1.81 3.25 2.01.4.2.64.17.88-.1.24-.28 1.03-1.22 1.3-1.62.27-.4.55-.33.92-.2.37.14 2.4 1.14 2.8 1.34.41.2.68.3.78.47.1.17.1.99-.24 1.95-.34.96-2.02 1.88-2.77 1.95-.75.07-1.46.33-4.93-.99-4.18-1.59-6.83-5.67-7.03-5.94-.2-.27-1.65-2.19-1.65-4.18 0-1.99 1.05-2.97 1.42-3.37.37-.41.81-.51 1.08-.51z"/></svg></span>
      <div class="wa-tete-txt">
        <strong>CHU Novacare sur WhatsApp</strong>
        <small>Écrivez-nous, nous répondons vite</small>
      </div>
      <button type="button" class="wa-fermer" id="wa-fermer" aria-label="Fermer"><?= sges_icone('croix', 18) ?></button>
    </div>
    <div class="wa-corps">
      <p class="wa-intro">Posez votre question ou décrivez votre demande. Le message s'ouvrira dans WhatsApp, prêt à envoyer.</p>
      <textarea id="wa-message" class="wa-textarea" rows="4" placeholder="Bonjour, j'aimerais des informations sur…" maxlength="1000"></textarea>
      <button type="button" class="wa-envoyer" id="wa-envoyer">
        <svg width="18" height="18" viewBox="0 0 32 32" fill="currentColor"><path d="M16.02 3.2A12.72 12.72 0 0 0 3.22 16c0 2.26.6 4.46 1.73 6.4L3.2 28.8l6.56-1.72a12.7 12.7 0 0 0 6.25 1.6c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.64-3.75-9.06A12.72 12.72 0 0 0 16.02 3.2z"/></svg>
        Envoyer sur WhatsApp
      </button>
    </div>
  </div>
</div>

<script>
(function () {
  var racine = document.getElementById('wa');
  if (!racine) { return; }
  var numero = racine.getAttribute('data-numero');
  var ouvrir = document.getElementById('wa-ouvrir');
  var fermer = document.getElementById('wa-fermer');
  var champ = document.getElementById('wa-message');
  var envoyer = document.getElementById('wa-envoyer');

  function basculer(o) {
    racine.classList.toggle('ouvert', o);
    ouvrir.setAttribute('aria-expanded', o ? 'true' : 'false');
    if (o) {
      var as = document.getElementById('assistant'); if (as) { as.classList.remove('ouvert'); }
      setTimeout(function () { champ.focus(); }, 120);
    }
  }
  function partir() {
    var txt = (champ.value || '').trim() || "Bonjour, j'aimerais des informations.";
    var url = 'https://wa.me/' + numero + '?text=' + encodeURIComponent(txt);
    window.open(url, '_blank', 'noopener');
  }

  ouvrir.addEventListener('click', function () { basculer(!racine.classList.contains('ouvert')); });
  fermer.addEventListener('click', function () { basculer(false); });
  envoyer.addEventListener('click', partir);
  champ.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); partir(); }
  });
})();
</script>
