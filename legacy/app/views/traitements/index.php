<?php
// Actions de changement de statut proposees dans le menu deroulant de chaque ligne.
// a_renouveler et expire sont automatiques (jamais manuels) ; depuis a_renouveler, le
// retour "en cours" est un renouvellement (nouvelle date de fin) qui se fait sur la fiche.
$libellesTransition = [
    'en_cours' => ['Mettre en cours', 'lecture'],
    'suspendu' => ['Suspendre', 'pause'],
    'termine' => ['Terminer', 'coche'],
    'arrete' => ['Arreter', 'croix'],
];
$transitionsManuelles = static function (string $statut): array {
    $cibles = array_diff(\App\Services\WorkflowEngine::transitionsPossibles('traitement', $statut), ['a_renouveler', 'expire']);
    if ($statut === 'a_renouveler') {
        $cibles = array_diff($cibles, ['en_cours']);
    }
    return array_values($cibles);
};
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone vert"><?= sges_icone('coeur-pouls', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre"><?= ($cantonne ?? false)
          ? 'Vos traitements prescrits, de la prescription a l\'execution par les equipes soignantes.'
          : 'Prises en charge therapeutiques de l\'etablissement, de la prescription a l\'execution.' ?></p>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ([
      ['en_cours', 'En cours', 'turquoise', 'coeur-pouls'],
      ['a_renouveler', 'A renouveler', 'orange', 'rotation'],
      ['suspendu', 'Suspendus', 'violet', 'pause'],
      ['termine', 'Termines', 'vert', 'coche'],
  ] as [$statutStat, $libelleStat, $varianteStat, $iconeStat]): ?>
    <div class="col-6 col-xl-3">
      <div class="sges-stat <?= e($varianteStat) ?>">
        <div class="haut">
          <span class="sges-stat-icone"><?= sges_icone($iconeStat, 20) ?></span>
          <div class="chiffres">
            <div class="valeur" data-compter="<?= e((string) ($compteurs[$statutStat] ?? 0)) ?>"><?= e((string) ($compteurs[$statutStat] ?? 0)) ?></div>
          </div>
        </div>
        <div class="libelle"><?= e($libelleStat) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<form method="get" action="<?= e(url('/traitements')) ?>" class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps">
    <div class="champ champ-large">
      <label class="sges-label" for="rech-traitements">Recherche (temps reel)</label>
      <input type="search" class="sges-input" id="rech-traitements" placeholder="Patient, traitement, medecin, infirmier..." data-sges-filtre="#tableau-traitements" autocomplete="off">
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-statut">Statut</label>
      <select class="sges-select" id="filtre-statut" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach ($statuts as $valeur => [$libelle]): ?>
          <option value="<?= e($valeur) ?>" <?= ($filtres['statut'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="boutons">
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
      <a href="<?= e(url('/traitements')) ?>" class="sges-btn sges-btn-doux"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
    </div>
  </div>
</form>

<style>.sges-table-aere td, .sges-table-aere th { padding-top: 15px; padding-bottom: 15px; }</style>

<div class="sges-card">
  <?php if ($traitements === []): ?>
    <div class="sges-vide">
      <?= sges_icone('coeur-pouls', 36) ?>
      <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun traitement</h4>
      <p class="mb-0">Un traitement se prescrit depuis le dossier du patient (tuile Traitements).</p>
    </div>
  <?php else: ?>
    <div class="table-responsive sges-permet-menu">
      <table class="sges-table table-hover sges-table-aere" id="tableau-traitements">
        <thead>
          <tr>
            <th>Patient</th>
            <th>Traitement</th>
            <th>Medecin</th>
            <th>Infirmier referent</th>
            <th>Debut</th>
            <th>Fin prevue</th>
            <th>Statut</th>
            <th style="min-width:120px;">Progression</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($traitements as $traitement): ?>
            <?php [$libelleStatut, $classeStatut] = $statuts[$traitement['statut']]; ?>
            <tr>
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($traitement['patient_prenom'], 0, 1) . mb_substr($traitement['patient_nom'], 0, 1))) ?></span>
                  <div>
                    <div class="nom"><?= e($traitement['patient_prenom'] . ' ' . $traitement['patient_nom']) ?></div>
                    <div class="secondaire"><?= e($traitement['numero_patient'] ?? '-') ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($traitement['libelle']) ?></td>
              <td>Dr <?= e($traitement['medecin_prenom'] . ' ' . $traitement['medecin_nom']) ?></td>
              <td><?= $traitement['infirmier_referent_id'] !== null ? e($traitement['infirmier_prenom'] . ' ' . $traitement['infirmier_nom']) : '-' ?></td>
              <td><?= e(date('d/m/Y', strtotime($traitement['date_debut']))) ?></td>
              <td><?= $traitement['date_fin_prevue'] !== null ? e(date('d/m/Y', strtotime($traitement['date_fin_prevue']))) : '-' ?></td>
              <?php $transitions = ($peutStatut ?? false) ? $transitionsManuelles($traitement['statut']) : []; ?>
              <td>
                <?php if ($transitions !== []): ?>
                  <div class="sges-dropdown">
                    <button type="button" class="sges-badge-bouton <?= e($classeStatut) ?>" data-sges-dropdown-bouton
                            aria-haspopup="true" aria-expanded="false" title="Changer le statut">
                      <?= e($libelleStatut) ?><?= sges_icone('chevron-bas', 13) ?>
                    </button>
                    <div class="sges-dropdown-menu">
                      <span class="sges-dropdown-entete">Changer le statut</span>
                      <?php foreach ($transitions as $cible): ?>
                        <?php [$libelleCible, $iconeCible] = $libellesTransition[$cible] ?? [ucfirst($cible), 'coche']; ?>
                        <?php if ($cible === 'arrete'): ?>
                          <button type="button" class="danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                                  data-requiert-motif="1"
                                  data-action="<?= e(url('/traitements/' . $traitement['id'] . '/statut?statut=arrete')) ?>"
                                  data-message="Arreter le traitement « <?= e($traitement['libelle']) ?> » ? Un motif est obligatoire ; plus aucune administration ne sera possible.">
                            <?= sges_icone($iconeCible, 15) ?><?= e($libelleCible) ?>
                          </button>
                        <?php else: ?>
                          <form method="post" action="<?= e(url('/traitements/' . $traitement['id'] . '/statut')) ?>" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="statut" value="<?= e($cible) ?>">
                            <button type="submit"><?= sges_icone($iconeCible, 15) ?><?= e($libelleCible) ?></button>
                          </form>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php else: ?>
                  <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($traitement['progression'] !== null): ?>
                  <div class="d-flex align-items-center gap-2">
                    <div class="sges-progression flex-grow-1" title="<?= e((string) $traitement['progression']) ?> %">
                      <div class="remplissage <?= $traitement['statut'] === 'en_cours' ? 'turquoise' : ($traitement['statut'] === 'termine' ? 'vert' : 'orange') ?>"
                           style="width: <?= e((string) $traitement['progression']) ?>%;"></div>
                    </div>
                    <span class="text-small text-secondary" style="font-variant-numeric:tabular-nums;"><?= e((string) $traitement['progression']) ?>%</span>
                  </div>
                <?php else: ?>
                  <span class="text-secondary text-small">Sans fin prevue</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/traitements/' . $traitement['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
