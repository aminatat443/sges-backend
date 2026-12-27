<?php
// Hub d'assistance du site CHU Novacare : UN seul bouton flottant (bas-droite) qui ouvre un menu
// « Assistance » (Contacter l'accueil, WhatsApp, Appeler, Centre d'aide). Il pilote les fenetres
// deja presentes (assistant-widget.php pour le chat, whatsapp-widget.php pour WhatsApp), dont les
// boutons ronds individuels sont masques. A inclure APRES ces deux widgets, avant </body>.
$telephoneLien = '+221330008989';
$telephoneAffiche = '+221 33 000 8989';
?>
<div class="hub" id="hub">
  <div class="hub-menu" id="hub-menu" role="menu" aria-label="Assistance">
    <div class="hub-menu-titre">Assistance</div>

    <button type="button" class="hub-item" role="menuitem" data-hub-action="accueil">
      <span class="hub-ico chat"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg></span>
      <span>Contacter l'accueil</span>
    </button>

    <button type="button" class="hub-item" role="menuitem" data-hub-action="whatsapp">
      <span class="hub-ico whatsapp"><svg width="18" height="18" viewBox="0 0 32 32" fill="currentColor"><path d="M16.02 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.6 4.46 1.73 6.4L3.2 28.8l6.56-1.72a12.7 12.7 0 0 0 6.25 1.6h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.64-3.75-9.06A12.72 12.72 0 0 0 16.02 3.2zm-5.83 8.05c.27.02.57.03.87.7.36.81 1.16 2.81 1.26 3.01.1.2.16.43.03.7-.13.27-.2.43-.4.67-.2.24-.42.53-.6.71-.21.2-.42.42-.18.82.24.4 1.05 1.73 2.25 2.8 1.54 1.38 2.85 1.81 3.25 2.01.4.2.64.17.88-.1.24-.28 1.03-1.22 1.3-1.62.27-.4.55-.33.92-.2.37.14 2.4 1.14 2.8 1.34.41.2.68.3.78.47.1.17.1.99-.24 1.95-.34.96-2.02 1.88-2.77 1.95-.75.07-1.46.33-4.93-.99-4.18-1.59-6.83-5.67-7.03-5.94-.2-.27-1.65-2.19-1.65-4.18 0-1.99 1.05-2.97 1.42-3.37.37-.41.81-.51 1.08-.51z"/></svg></span>
      <span>WhatsApp</span>
    </button>

    <a class="hub-item" role="menuitem" href="tel:<?= e($telephoneLien) ?>" data-hub-action="appeler">
      <span class="hub-ico tel"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span>
      <span>Appeler<small class="hub-item-sous"><?= e($telephoneAffiche) ?></small></span>
    </a>

    <button type="button" class="hub-item" role="menuitem" data-hub-action="aide">
      <span class="hub-ico aide"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg></span>
      <span>Centre d'aide</span>
    </button>
  </div>

  <button type="button" class="hub-fab" id="hub-fab" aria-label="Assistance" aria-expanded="false" aria-haspopup="menu">
    <svg class="hub-ico-ouvrir" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="2.5" y="13.5" width="4.5" height="6.5" rx="1.6"/><rect x="17" y="13.5" width="4.5" height="6.5" rx="1.6"/><path d="M19.25 20v.6a3 3 0 0 1-3 3H13"/></svg>
    <svg class="hub-ico-fermer" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
  </button>
</div>

<script>
(function () {
  var hub = document.getElementById('hub');
  if (!hub) { return; }
  var fab = document.getElementById('hub-fab');

  function fermerFenetres() {
    ['assistant', 'wa'].forEach(function (id) {
      var el = document.getElementById(id);
      if (el) { el.classList.remove('ouvert'); }
    });
  }
  function ouvrirMenu(o) {
    hub.classList.toggle('ouvert', o);
    fab.setAttribute('aria-expanded', o ? 'true' : 'false');
    if (o) { fermerFenetres(); }
  }
  function declencher(bouton) {
    var el = document.getElementById(bouton);
    if (el) { el.click(); }
  }

  fab.addEventListener('click', function () {
    ouvrirMenu(!hub.classList.contains('ouvert'));
  });

  hub.querySelectorAll('[data-hub-action]').forEach(function (item) {
    item.addEventListener('click', function () {
      var action = item.getAttribute('data-hub-action');
      ouvrirMenu(false);
      if (action === 'accueil' || action === 'aide') { declencher('assistant-ouvrir'); }
      else if (action === 'whatsapp') { declencher('wa-ouvrir'); }
      // 'appeler' : lien tel: natif, rien a declencher.
    });
  });

  // Fermeture au clic exterieur / touche Echap.
  document.addEventListener('click', function (e) {
    if (hub.classList.contains('ouvert') && !hub.contains(e.target)) { ouvrirMenu(false); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { ouvrirMenu(false); }
  });
})();
</script>
