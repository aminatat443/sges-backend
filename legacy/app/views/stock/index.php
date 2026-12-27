<?php
$messagesOk = [
    'cree' => 'Article ajoute au stock.',
    'modifie' => 'Article mis a jour.',
    'mouvement' => 'Mouvement de stock enregistre.',
    'archive' => 'Article archive.',
];
$messagesErreur = [
    'stock_insuffisant' => 'Stock insuffisant : la sortie depasse la quantite disponible.',
    'mouvement' => 'Mouvement invalide : verifiez le type et la quantite.',
];
$baseMouvement = url('/stock');
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('presse-papiers', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Medicaments de pharmacie et consommables. Suivez les quantites, les seuils d'alerte et les entrees/sorties.</p>
    </div>
  </div>
  <div class="actions">
    <?php if ($nbAlertes > 0): ?>
      <span class="sges-puce" style="color:var(--sges-warning-text);"><?= sges_icone('alerte', 15) ?><?= e((string) $nbAlertes) ?> sous le seuil</span>
    <?php endif; ?>
    <?php if ($peutCreer): ?>
      <a href="<?= e(url('/stock/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvel article</a>
    <?php endif; ?>
  </div>
</div>

<?php if (($ok ?? null) !== null && isset($messagesOk[$ok])): ?>
  <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> <?= e($messagesOk[$ok]) ?></div>
<?php endif; ?>
<?php if (($erreur ?? null) !== null && isset($messagesErreur[$erreur])): ?>
  <div class="sges-alert sges-alert-danger"><?= sges_icone('alerte', 16) ?> <?= e($messagesErreur[$erreur]) ?></div>
<?php endif; ?>

<form method="get" action="<?= e(url('/stock')) ?>" class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps">
    <div class="champ champ-large">
      <label class="sges-label" for="filtre-q">Recherche (temps reel)</label>
      <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche ?? '') ?>"
             placeholder="Nom ou code de l'article..." data-sges-filtre="#tableau-stock" autocomplete="off">
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-categorie">Categorie</label>
      <select class="sges-select" id="filtre-categorie" name="categorie" onchange="this.form.submit()">
        <option value="">Toutes</option>
        <?php foreach ($categories as $valeur => $libelle): ?>
          <option value="<?= e($valeur) ?>" <?= ($categorieActive ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="boutons">
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
      <a href="<?= e(url('/stock')) ?>" class="sges-btn sges-btn-doux"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
    </div>
  </div>
</form>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover" id="tableau-stock">
      <thead>
        <tr>
          <th>Article</th>
          <th>Categorie</th>
          <th class="text-end">Quantite</th>
          <th class="text-end">Seuil</th>
          <th class="text-end"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <?php if ($articles === []): ?>
          <tr><td colspan="5"><div class="sges-vide"><?= sges_icone('presse-papiers', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun article</h4><p class="mb-0">Ajoutez vos medicaments et consommables pour suivre le stock.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($articles as $article): ?>
          <?php $sousSeuil = (int) $article['quantite'] <= (int) $article['seuil_alerte']; ?>
          <tr>
            <td>
              <div class="nom" style="font-weight:600;"><?= e($article['nom']) ?></div>
              <?php if (!empty($article['code'])): ?><div class="secondaire text-secondary text-small"><?= e($article['code']) ?></div><?php endif; ?>
            </td>
            <td><span class="sges-badge <?= $article['categorie'] === 'medicament' ? 'sges-badge-info' : 'sges-badge-neutral' ?>"><?= e($categories[$article['categorie']] ?? $article['categorie']) ?></span></td>
            <td class="text-end" style="font-variant-numeric:tabular-nums;">
              <span style="font-weight:700;<?= $sousSeuil ? 'color:var(--sges-warning-text);' : '' ?>"><?= e((string) $article['quantite']) ?></span>
              <span class="text-secondary text-small"><?= e($article['unite']) ?></span>
              <?php if ($sousSeuil): ?><span class="sges-badge sges-badge-warning ms-1">Bas</span><?php endif; ?>
            </td>
            <td class="text-end" style="font-variant-numeric:tabular-nums;"><?= e((string) $article['seuil_alerte']) ?></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <?php if ($peutMouvement): ?>
                  <button type="button" class="sges-btn sges-btn-doux sges-btn-sm js-mouvement" title="Entree de stock"
                          data-id="<?= e((string) $article['id']) ?>" data-nom="<?= e($article['nom']) ?>" data-type="entree"><?= sges_icone('plus', 15) ?></button>
                  <button type="button" class="sges-btn sges-btn-doux sges-btn-sm js-mouvement" title="Sortie / delivrance"
                          data-id="<?= e((string) $article['id']) ?>" data-nom="<?= e($article['nom']) ?>" data-type="sortie"><?= sges_icone('moins', 15) ?></button>
                <?php endif; ?>
                <?php if ($peutModifier): ?>
                  <a href="<?= e(url('/stock/' . $article['id'] . '/modifier')) ?>" class="sges-btn sges-btn-doux sges-btn-sm" title="Modifier"><?= sges_icone('crayon', 15) ?></a>
                  <button type="button" class="sges-btn sges-btn-doux sges-btn-sm" title="Archiver"
                          data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/stock/' . $article['id'] . '/archiver')) ?>"
                          data-message="Archiver l'article &laquo; <?= e($article['nom']) ?> &raquo; ? Il n'apparaitra plus dans le stock (archivage reversible)."><?= sges_icone('corbeille', 15) ?></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($peutMouvement): ?>
<div class="modal fade" id="modal-mouvement" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="form-mouvement">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title" id="modal-mouvement-titre">Mouvement de stock</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <p class="text-secondary mb-3" id="modal-mouvement-article"></p>
          <div class="champ mb-3">
            <label class="sges-label" for="mouvement-type">Type</label>
            <select class="sges-select" id="mouvement-type" name="type">
              <option value="entree">Entree (reappro)</option>
              <option value="sortie">Sortie / delivrance</option>
            </select>
          </div>
          <div class="champ mb-3">
            <label class="sges-label" for="mouvement-quantite">Quantite</label>
            <input type="number" min="1" class="sges-input" id="mouvement-quantite" name="quantite" value="1" required>
          </div>
          <div class="champ">
            <label class="sges-label" for="mouvement-motif">Motif (facultatif)</label>
            <input type="text" class="sges-input" id="mouvement-motif" name="motif" placeholder="Reappro fournisseur, delivrance ordonnance...">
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
<script>
  (function () {
    var base = <?= json_encode($baseMouvement) ?>;
    var form = document.getElementById('form-mouvement');
    document.querySelectorAll('.js-mouvement').forEach(function (btn) {
      btn.addEventListener('click', function () {
        form.action = base + '/' + btn.getAttribute('data-id') + '/mouvement';
        document.getElementById('mouvement-type').value = btn.getAttribute('data-type') || 'entree';
        document.getElementById('modal-mouvement-article').textContent = btn.getAttribute('data-nom') || '';
        var modal = window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-mouvement')) : null;
        if (modal) { modal.show(); }
      });
    });
  })();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
