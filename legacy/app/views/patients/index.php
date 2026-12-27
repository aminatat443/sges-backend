<?php
$urlPage = function (int $numeroPage) use ($recherche, $filtres, $tri, $direction): string {
    $params = array_filter([
        'page' => $numeroPage,
        'q' => $recherche,
        'statut' => $filtres['statut'] ?? null,
        'date_naissance' => $filtres['date_naissance'] ?? null,
        'tri' => $tri,
        'direction' => $direction,
    ], static fn ($valeur) => $valeur !== null && $valeur !== '');

    return url('/patients') . '?' . http_build_query($params);
};

$calculerAge = static fn (string $dateNaissance): int => (new DateTime($dateNaissance))->diff(new DateTime())->y;
$filtresActifs = ($recherche !== null && $recherche !== '') || !empty($filtres['statut']) || !empty($filtres['date_naissance']);
$libellesSexe = ['M' => 'Masculin', 'F' => 'Feminin'];
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('utilisateur-plus', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Recherchez, creez et gerez les dossiers patients de votre etablissement.</p>
    </div>
  </div>
  <div class="actions">
    <span class="sges-puce"><?= sges_icone('utilisateur', 15) ?><?= e((string) $total) ?> patient<?= $total > 1 ? 's' : '' ?></span>
    <?php if (\App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'patients', 'create')): ?>
      <a href="<?= e(url('/patients/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouveau patient</a>
    <?php endif; ?>
  </div>
</div>

<form method="get" action="<?= e(url('/patients')) ?>" class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps">
    <div class="champ champ-large">
      <label class="sges-label" for="filtre-q">Recherche</label>
      <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche) ?>"
             placeholder="Nom, prenom, telephone, numero patient...">
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-ddn">Date de naissance</label>
      <input type="date" class="sges-input" id="filtre-ddn" name="date_naissance" value="<?= e($filtres['date_naissance'] ?? '') ?>" max="<?= e(date('Y-m-d')) ?>">
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-statut">Statut</label>
      <select class="sges-select" id="filtre-statut" name="statut">
        <option value="">Tous les statuts</option>
        <option value="actif" <?= ($filtres['statut'] ?? '') === 'actif' ? 'selected' : '' ?>>Actifs</option>
        <option value="archive" <?= ($filtres['statut'] ?? '') === 'archive' ? 'selected' : '' ?>>Archives</option>
      </select>
    </div>
    <div class="boutons">
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
      <a href="<?= e(url('/patients')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
    </div>
  </div>
</form>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover">
      <thead>
        <tr>
          <th>Patient</th>
          <th>Age</th>
          <th>Sexe</th>
          <th>Telephone</th>
          <th>Statut</th>
          <th class="text-end"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <?php if ($patients === []): ?>
          <tr>
            <td colspan="6">
              <div class="sges-vide">
                <?= sges_icone('utilisateur-plus', 36) ?>
                <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun patient trouve</h4>
                <p class="mb-3">Modifiez vos criteres de recherche<?= \App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'patients', 'create') ? ' ou enregistrez un nouveau patient' : '' ?>.</p>
                <?php if (\App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'patients', 'create')): ?>
                  <a href="<?= e(url('/patients/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouveau patient</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($patients as $patient): ?>
          <tr>
            <td>
              <div class="sges-cellule-personne">
                <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($patient['prenom'], 0, 1) . mb_substr($patient['nom'], 0, 1))) ?></span>
                <div>
                  <div class="nom">
                    <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="text-reset"><?= e($patient['prenom'] . ' ' . $patient['nom']) ?></a>
                    <?php if (!empty($patient['confidentiel'])): ?>
                      <span class="text-secondary" title="Dossier confidentiel"><?= sges_icone('cadenas', 13) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="secondaire"><?= e($patient['numero_patient'] ?? '-') ?></div>
                </div>
              </div>
            </td>
            <td><?= e((string) $calculerAge($patient['date_naissance'])) ?> ans<span class="text-secondary text-small d-block" style="font-weight:400;"><?= e(date('d/m/Y', strtotime($patient['date_naissance']))) ?></span></td>
            <td><?= e($libellesSexe[$patient['sexe']] ?? $patient['sexe']) ?></td>
            <td><?= e($patient['telephone'] ?? '-') ?></td>
            <td>
              <span class="sges-badge <?= $patient['statut'] === 'actif' ? 'sges-badge-success' : 'sges-badge-neutral' ?>">
                <?= $patient['statut'] === 'actif' ? 'Actif' : 'Archive' ?>
              </span>
            </td>
            <td>
              <div class="sges-actions-ligne">
                <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir le dossier" aria-label="Ouvrir le dossier"><?= sges_icone('oeil') ?></a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="mt-4">
  <?php include __DIR__ . '/../components/pagination.php'; ?>
</div>
