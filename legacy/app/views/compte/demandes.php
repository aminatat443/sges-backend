<?php
$classesStatut = ['en_attente' => 'sges-badge-warning', 'traitee' => 'sges-badge-success', 'refusee' => 'sges-badge-danger'];
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('presse-papiers', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Demandes de modification de compte des utilisateurs de votre etablissement. Les modifications s'appliquent ensuite depuis la fiche utilisateur.</p>
    </div>
  </div>
</div>

<?php if (($ok ?? null) !== null): ?>
  <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> Demande traitee et demandeur notifie.</div>
<?php endif; ?>

<form method="get" action="<?= e(url('/compte/demandes')) ?>" class="sges-card sges-filtres">
  <div class="sges-filtres-corps">
    <div class="champ">
      <label class="sges-label" for="statut">Statut</label>
      <select class="sges-select" id="statut" name="statut" onchange="this.form.submit()">
        <option value="">Tous</option>
        <?php foreach ($statuts as $valeur => $libelle): ?>
          <option value="<?= e($valeur) ?>" <?= ($statutActif ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</form>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover">
      <thead>
        <tr><th>Demandeur</th><th>Element</th><th>Actuelle</th><th>Souhaitee</th><th>Motif</th><th>Statut</th><th class="text-end">Action</th></tr>
      </thead>
      <tbody>
        <?php if (($demandes ?? []) === []): ?>
          <tr><td colspan="7"><div class="sges-vide"><?= sges_icone('coche', 32) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucune demande</h4><p class="mb-0">Les demandes de modification apparaitront ici.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($demandes as $demande): ?>
          <tr>
            <td>
              <div style="font-weight:600;"><?= e($demande['demandeur_prenom'] . ' ' . $demande['demandeur_nom']) ?></div>
              <div class="text-secondary text-small"><?= e((string) $demande['demandeur_email']) ?></div>
            </td>
            <td><?= e($champs[$demande['champ']] ?? $demande['champ']) ?></td>
            <td><?= !empty($demande['valeur_actuelle']) ? e($demande['valeur_actuelle']) : '<span class="text-secondary">-</span>' ?></td>
            <td style="font-weight:600;"><?= e((string) $demande['valeur_souhaitee']) ?></td>
            <td><?= !empty($demande['motif']) ? e($demande['motif']) : '<span class="text-secondary">-</span>' ?></td>
            <td><span class="sges-badge <?= e($classesStatut[$demande['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$demande['statut']] ?? $demande['statut']) ?></span></td>
            <td class="text-end">
              <?php if ($demande['statut'] === 'en_attente'): ?>
                <button type="button" class="sges-btn sges-btn-secondary sges-btn-sm js-traiter"
                        data-id="<?= e((string) $demande['id']) ?>"
                        data-libelle="<?= e(($champs[$demande['champ']] ?? $demande['champ']) . ' -> ' . $demande['valeur_souhaitee']) ?>">Traiter</button>
              <?php else: ?>
                <span class="text-secondary text-small"><?= e($demande['traite_le'] ? date('d/m/Y', strtotime($demande['traite_le'])) : '-') ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="modal-traiter" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="form-traiter">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title">Traiter la demande</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <p class="text-secondary mb-3" id="modal-traiter-libelle"></p>
          <div class="mb-3">
            <label class="sges-label" for="decision">Decision</label>
            <select class="sges-select" id="decision" name="decision">
              <option value="traitee">Accepter (je vais appliquer la modification)</option>
              <option value="refusee">Refuser</option>
            </select>
          </div>
          <div class="mb-0">
            <label class="sges-label" for="reponse">Message au demandeur (facultatif)</label>
            <textarea class="sges-input" id="reponse" name="reponse" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sges-btn sges-btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="sges-btn sges-btn-primary">Valider</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  (function () {
    var base = <?= json_encode(url('/compte/demandes')) ?>;
    document.querySelectorAll('.js-traiter').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('form-traiter').action = base + '/' + btn.getAttribute('data-id') + '/traiter';
        document.getElementById('modal-traiter-libelle').textContent = btn.getAttribute('data-libelle') || '';
        var el = document.getElementById('modal-traiter');
        var m = window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(el) : null;
        if (m) { m.show(); }
      });
    });
  })();
</script>
