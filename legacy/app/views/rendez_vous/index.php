<?php
$urlPage = function (int $numeroPage) use ($recherche, $filtres, $tri, $direction): string {
    $params = array_filter([
        'page' => $numeroPage,
        'q' => $recherche,
        'statut' => $filtres['statut'] ?? null,
        'date' => $filtres['date'] ?? null,
        'tri' => $tri,
        'direction' => $direction,
    ], static fn ($valeur) => $valeur !== null && $valeur !== '');

    return url('/rendez-vous') . '?' . http_build_query($params);
};

$statutsRdv = [
    'en_attente' => ['En attente', 'sges-badge-warning'],
    'confirme' => ['Confirme', 'sges-badge-success'],
    'reporte' => ['Reporte', 'sges-badge-warning'],
    'arrive' => ['Arrive', 'sges-badge-info'],
    'en_consultation' => ['En consultation', 'sges-badge-info'],
    'annule' => ['Annule', 'sges-badge-danger'],
    'termine' => ['Termine', 'sges-badge-neutral'],
];
$filtresActifs = ($recherche !== null && $recherche !== '') || !empty($filtres['statut']) || !empty($filtres['date']);
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('calendrier', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre"><?= ($cantonne ?? false) ? 'Vos rendez-vous.' : 'Suivez et gerez les rendez-vous de votre etablissement.' ?> Prenez un rendez-vous en choisissant un creneau libre du medecin.</p>
    </div>
  </div>
  <div class="actions d-flex align-items-center gap-2">
    <?php if (\App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'rendez_vous', 'create')): ?>
      <a href="<?= e(url('/rendez-vous/nouveau')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouveau rendez-vous</a>
    <?php endif; ?>
    <span class="sges-puce"><?= sges_icone('calendrier', 15) ?><?= e((string) $total) ?> rendez-vous</span>
  </div>
</div>

<?php $ongletActif = 'rendez_vous'; include __DIR__ . '/../components/onglets-rdv.php'; ?>

<form method="get" action="<?= e(url('/rendez-vous')) ?>" class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps">
    <div class="champ champ-large">
      <label class="sges-label" for="filtre-q">Recherche</label>
      <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche ?? '') ?>"
             placeholder="Patient, numero patient, professionnel...">
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-statut">Statut</label>
      <select class="sges-select" id="filtre-statut" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach ($statutsRdv as $statut => [$libelleStatut]): ?>
          <option value="<?= e($statut) ?>" <?= ($filtres['statut'] ?? '') === $statut ? 'selected' : '' ?>><?= e($libelleStatut) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-date">Date</label>
      <input type="date" class="sges-input" id="filtre-date" name="date" value="<?= e($filtres['date'] ?? '') ?>">
    </div>
    <div class="boutons">
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
      <a href="<?= e(url('/rendez-vous')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
    </div>
  </div>
</form>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover">
      <thead>
        <tr>
          <th>Date</th>
          <th>Heure</th>
          <th>Patient</th>
          <th>Professionnel</th>
          <th>Type</th>
          <th>Statut</th>
          <th class="text-end"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rendezVous === []): ?>
          <tr>
            <td colspan="7">
              <div class="sges-vide">
                <?= sges_icone('calendrier', 36) ?>
                <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun rendez-vous trouve</h4>
                <p class="mb-0">Modifiez vos criteres, ou planifiez un rendez-vous depuis le dossier d'un patient.</p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($rendezVous as $rdv): ?>
          <?php [$libelleStatut, $classeStatut] = $statutsRdv[$rdv['statut']] ?? [ucfirst(str_replace('_', ' ', $rdv['statut'])), 'sges-badge-neutral']; ?>
          <tr>
            <td><?= e(date('d/m/Y', strtotime($rdv['date_rdv']))) ?></td>
            <td><?= e(substr($rdv['heure_rdv'], 0, 5)) ?></td>
            <td>
              <div class="sges-cellule-personne">
                <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($rdv['patient_prenom'], 0, 1) . mb_substr($rdv['patient_nom'], 0, 1))) ?></span>
                <div class="nom"><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></div>
              </div>
            </td>
            <td><?= e($rdv['professionnel_nom']) ?></td>
            <td><?= e(ucfirst(str_replace('_', ' ', $rdv['type_rendez_vous']))) ?></td>
            <td><span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span></td>
            <td>
              <div class="sges-actions-ligne">
                <a href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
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
