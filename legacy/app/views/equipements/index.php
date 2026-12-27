<?php
$messagesOk = [
    'cree' => 'Equipement enregistre.',
    'modifie' => 'Equipement mis a jour.',
    'nettoyage' => 'Nettoyage enregistre.',
    'statut' => 'Statut mis a jour.',
    'archive' => 'Equipement archive.',
];
$classesStatut = [
    'operationnel' => 'sges-badge-success',
    'en_nettoyage' => 'sges-badge-info',
    'en_maintenance' => 'sges-badge-warning',
    'hors_service' => 'sges-badge-danger',
];
$baseEquip = url('/equipements');
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('bouclier', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Parc d'equipements medicaux, etat operationnel et cycle de nettoyage.</p>
    </div>
  </div>
  <div class="actions">
    <?php if ($nbNettoyagesDus > 0): ?>
      <span class="sges-puce" style="color:var(--sges-warning-text);"><?= sges_icone('alerte', 15) ?><?= e((string) $nbNettoyagesDus) ?> nettoyage(s) du(s)</span>
    <?php endif; ?>
    <?php if ($peutCreer): ?>
      <a href="<?= e(url('/equipements/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvel equipement</a>
    <?php endif; ?>
  </div>
</div>

<?php if (($ok ?? null) !== null && isset($messagesOk[$ok])): ?>
  <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> <?= e($messagesOk[$ok]) ?></div>
<?php endif; ?>

<form method="get" action="<?= e(url('/equipements')) ?>" class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps">
    <div class="champ champ-large">
      <label class="sges-label" for="filtre-q">Recherche (temps reel)</label>
      <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche ?? '') ?>"
             placeholder="Nom, code ou localisation..." data-sges-filtre="#tableau-equipements" autocomplete="off">
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-statut">Statut</label>
      <select class="sges-select" id="filtre-statut" name="statut" onchange="this.form.submit()">
        <option value="">Tous</option>
        <?php foreach ($statuts as $valeur => $libelle): ?>
          <option value="<?= e($valeur) ?>" <?= ($statutActif ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="boutons">
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
      <a href="<?= e(url('/equipements')) ?>" class="sges-btn sges-btn-doux"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
    </div>
  </div>
</form>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover" id="tableau-equipements">
      <thead>
        <tr>
          <th>Equipement</th>
          <th>Localisation</th>
          <th>Statut</th>
          <th>Dernier nettoyage</th>
          <th>Prochain</th>
          <th class="text-end"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <?php if ($equipements === []): ?>
          <tr><td colspan="6"><div class="sges-vide"><?= sges_icone('bouclier', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun equipement</h4><p class="mb-0">Enregistrez vos equipements pour suivre leur etat et leur nettoyage.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($equipements as $equip): ?>
          <?php $nettoyageDu = !empty($equip['prochain_nettoyage_at']) && strtotime($equip['prochain_nettoyage_at']) <= time(); ?>
          <tr>
            <td>
              <div class="nom" style="font-weight:600;"><?= e($equip['nom']) ?></div>
              <?php if (!empty($equip['code'])): ?><div class="secondaire text-secondary text-small"><?= e($equip['code']) ?></div><?php endif; ?>
            </td>
            <td><?= !empty($equip['localisation']) ? e($equip['localisation']) : '<span class="text-secondary">-</span>' ?></td>
            <td><span class="sges-badge <?= e($classesStatut[$equip['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$equip['statut']] ?? $equip['statut']) ?></span></td>
            <td><?= !empty($equip['dernier_nettoyage_at']) ? e(date('d/m/Y', strtotime($equip['dernier_nettoyage_at']))) : '<span class="text-secondary">Jamais</span>' ?></td>
            <td>
              <?php if (!empty($equip['prochain_nettoyage_at'])): ?>
                <span<?= $nettoyageDu ? ' style="color:var(--sges-warning-text);font-weight:600;"' : '' ?>><?= e(date('d/m/Y', strtotime($equip['prochain_nettoyage_at']))) ?></span>
                <?php if ($nettoyageDu): ?><span class="sges-badge sges-badge-warning ms-1">Du</span><?php endif; ?>
              <?php else: ?><span class="text-secondary">-</span><?php endif; ?>
            </td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <?php if ($peutNettoyer): ?>
                  <button type="button" class="sges-btn sges-btn-doux sges-btn-sm js-nettoyer" title="Enregistrer un nettoyage"
                          data-id="<?= e((string) $equip['id']) ?>" data-nom="<?= e($equip['nom']) ?>"><?= sges_icone('coche', 15) ?></button>
                <?php endif; ?>
                <?php if ($peutModifier): ?>
                  <button type="button" class="sges-btn sges-btn-doux sges-btn-sm js-statut" title="Changer le statut"
                          data-id="<?= e((string) $equip['id']) ?>" data-nom="<?= e($equip['nom']) ?>" data-statut="<?= e($equip['statut']) ?>"><?= sges_icone('transfert', 15) ?></button>
                  <a href="<?= e(url('/equipements/' . $equip['id'] . '/modifier')) ?>" class="sges-btn sges-btn-doux sges-btn-sm" title="Modifier"><?= sges_icone('crayon', 15) ?></a>
                  <button type="button" class="sges-btn sges-btn-doux sges-btn-sm" title="Archiver"
                          data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/equipements/' . $equip['id'] . '/archiver')) ?>"
                          data-message="Archiver l'equipement &laquo; <?= e($equip['nom']) ?> &raquo; ? (archivage reversible)"><?= sges_icone('corbeille', 15) ?></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($peutNettoyer): ?>
<div class="modal fade" id="modal-nettoyage" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="form-nettoyage">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title">Enregistrer un nettoyage</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <p class="text-secondary mb-3" id="modal-nettoyage-nom"></p>
          <div class="champ">
            <label class="sges-label" for="nettoyage-observation">Observation (facultatif)</label>
            <textarea class="sges-input" id="nettoyage-observation" name="observation" rows="2" placeholder="Produit utilise, remarques..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sges-btn sges-btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="sges-btn sges-btn-primary">Valider le nettoyage</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($peutModifier): ?>
<div class="modal fade" id="modal-statut" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="form-statut">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title">Changer le statut</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <p class="text-secondary mb-3" id="modal-statut-nom"></p>
          <div class="champ">
            <label class="sges-label" for="statut-select">Statut</label>
            <select class="sges-select" id="statut-select" name="statut">
              <?php foreach ($statuts as $valeur => $libelle): ?>
                <option value="<?= e($valeur) ?>"><?= e($libelle) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sges-btn sges-btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="sges-btn sges-btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
  (function () {
    var base = <?= json_encode($baseEquip) ?>;
    var ouvrir = function (id) { var el = document.getElementById(id); return window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(el) : null; };
    document.querySelectorAll('.js-nettoyer').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('form-nettoyage').action = base + '/' + btn.getAttribute('data-id') + '/nettoyer';
        document.getElementById('modal-nettoyage-nom').textContent = btn.getAttribute('data-nom') || '';
        var m = ouvrir('modal-nettoyage'); if (m) { m.show(); }
      });
    });
    document.querySelectorAll('.js-statut').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('form-statut').action = base + '/' + btn.getAttribute('data-id') + '/statut';
        document.getElementById('modal-statut-nom').textContent = btn.getAttribute('data-nom') || '';
        document.getElementById('statut-select').value = btn.getAttribute('data-statut') || 'operationnel';
        var m = ouvrir('modal-statut'); if (m) { m.show(); }
      });
    });
  })();
</script>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
