<?php
/**
 * Modale de confirmation reutilisable (CLAUDE.md §21).
 * Un bouton declencheur doit porter : data-bs-toggle="modal" data-bs-target="#modal-confirmation",
 * data-action="<url du formulaire>" et data-message="<texte a afficher>".
 * Ajouter data-requiert-motif="1" pour exiger un motif obligatoire (ex. suspension, 3.3.6) :
 * un champ "motif" est alors ajoute et soumis avec le formulaire.
 */
?>
<div class="modal fade" id="modal-confirmation" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="modal-confirmation-form">
        <?= csrf_field() ?>
        <input type="hidden" name="retour" id="modal-confirmation-retour" value="">
        <div class="modal-header">
          <h5 class="modal-title">Confirmation requise</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <p id="modal-confirmation-message"></p>
          <div id="modal-confirmation-motif-wrapper" class="d-none">
            <label class="sges-label" for="modal-confirmation-motif">Motif (obligatoire)</label>
            <textarea class="sges-input" id="modal-confirmation-motif" name="motif" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sges-btn sges-btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="sges-btn sges-btn-primary">Continuer</button>
        </div>
      </form>
    </div>
  </div>
</div>
