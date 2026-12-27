<?php
$libellesStatuts = [
    'actif' => ['Actif', 'sges-badge-success'],
    'suspendu' => ['Suspendu', 'sges-badge-warning'],
    'maintenance' => ['Maintenance', 'sges-badge-info'],
    'archive' => ['Archive', 'sges-badge-neutral'],
];
[$libelleStatut, $classeStatut] = $libellesStatuts[$etablissement['statut']] ?? [$etablissement['statut'], 'sges-badge-neutral'];
$initialesEtab = strtoupper(mb_substr($etablissement['nom'], 0, 2));
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/etablissements')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Etablissements</a>

  <div class="sges-page-entete">
    <div class="sges-entete-fiche">
      <span class="sges-avatar-grand"><?= sges_icone('batiment', 24) ?></span>
      <div class="min-w-0">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h1><?= e($etablissement['nom']) ?></h1>
          <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
        </div>
        <div class="meta">
          <span><?= e($etablissement['code_etablissement']) ?></span>
          <span class="point" aria-hidden="true"></span>
          <span><?= e($etablissement['type_libelle']) ?></span>
          <span class="point" aria-hidden="true"></span>
          <span><?= e($etablissement['commune']) ?>, <?= e($etablissement['region']) ?></span>
        </div>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/etablissements/' . $etablissement['id'] . '/modifier')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('crayon', 16) ?>Modifier</a>
      <?php if ($etablissement['statut'] === 'actif'): ?>
        <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-action="<?= e(url('/etablissements/' . $etablissement['id'] . '/desactiver')) ?>"
                data-message="Suspendre <?= e($etablissement['nom']) ?> ? Les connexions seront bloquees ; les donnees resteront accessibles aux administrateurs autorises.">
          <?= sges_icone('pause', 16) ?>Desactiver
        </button>
      <?php elseif ($etablissement['statut'] === 'suspendu'): ?>
        <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-action="<?= e(url('/etablissements/' . $etablissement['id'] . '/reactiver')) ?>"
                data-message="Reactiver <?= e($etablissement['nom']) ?> ?">
          <?= sges_icone('lecture', 16) ?>Reactiver
        </button>
      <?php endif; ?>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-header">Coordonnees et localisation</div>
    <div class="sges-card-body">
      <div class="sges-fiche">
        <div>
          <div class="libelle">Code etablissement</div>
          <div class="valeur"><?= e($etablissement['code_etablissement']) ?></div>
        </div>
        <div>
          <div class="libelle">Type</div>
          <div class="valeur"><?= e($etablissement['type_libelle']) ?></div>
        </div>
        <div>
          <div class="libelle">Region</div>
          <div class="valeur"><?= e($etablissement['region']) ?></div>
        </div>
        <div>
          <div class="libelle">Departement</div>
          <div class="valeur"><?= e($etablissement['departement']) ?></div>
        </div>
        <div>
          <div class="libelle">Commune</div>
          <div class="valeur"><?= e($etablissement['commune']) ?></div>
        </div>
        <div>
          <div class="libelle">Telephone</div>
          <div class="valeur"><?= e($etablissement['telephone']) ?></div>
        </div>
        <div>
          <div class="libelle">Email</div>
          <div class="valeur <?= empty($etablissement['email']) ? 'vide' : '' ?>"><?= e($etablissement['email'] ?? 'Non renseigne') ?></div>
        </div>
        <div>
          <div class="libelle">Responsable</div>
          <div class="valeur <?= empty($etablissement['responsable']) ? 'vide' : '' ?>"><?= e($etablissement['responsable'] ?? 'Non renseigne') ?></div>
        </div>
        <div style="grid-column: 1 / -1;">
          <div class="libelle">Adresse</div>
          <div class="valeur"><?= e($etablissement['adresse']) ?></div>
        </div>
        <div>
          <div class="libelle">Date de creation</div>
          <div class="valeur"><?= e(date('d/m/Y', strtotime($etablissement['created_at']))) ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
