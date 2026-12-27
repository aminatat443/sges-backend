<?php

/**
 * Drawer / panneau lateral (charte DESIGN_CHARTER.md §3) - composant reutilisable.
 *
 * Prefere a une modale pour les formulaires complexes : le contexte de la page
 * est conserve, l'utilisateur n'a pas l'impression de quitter la page.
 *
 * Variables attendues avant include :
 *   - string $drawerId        Identifiant unique du drawer (ex. 'drawer-nouveau-patient').
 *   - string $drawerTitre     Titre affiche dans l'en-tete.
 *   - string $drawerContenu   HTML du corps (deja construit et echappe par l'appelant).
 *   - string $drawerPied      (optionnel) HTML du pied (boutons d'action).
 *
 * Ouverture : n'importe quel element declencheur avec data-sges-drawer="#<id>".
 * Fermeture : boutons [data-sges-drawer-fermer], clic sur l'overlay, touche Echap
 * (comportement gere par public/assets/js/app.js).
 */
?>
<div class="sges-drawer" id="<?= e($drawerId) ?>" aria-hidden="true">
  <div class="sges-drawer-overlay" data-sges-drawer-fermer></div>
  <aside class="sges-drawer-panneau" role="dialog" aria-modal="true" aria-labelledby="<?= e($drawerId) ?>-titre">
    <div class="sges-drawer-entete">
      <h4 id="<?= e($drawerId) ?>-titre"><?= e($drawerTitre) ?></h4>
      <button type="button" class="sges-btn sges-btn-ghost sges-btn-sm" data-sges-drawer-fermer aria-label="Fermer">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="sges-drawer-corps"><?= $drawerContenu ?></div>
    <?php if (!empty($drawerPied)): ?>
      <div class="sges-drawer-pied"><?= $drawerPied ?></div>
    <?php endif; ?>
  </aside>
</div>
