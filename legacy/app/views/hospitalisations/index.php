<?php
use App\Services\HospitalisationService;
use App\Services\WorkflowEngine;

// Regroupement service -> chambre pour la grille temps reel.
$parService = [];
foreach ($lits as $lit) {
    $parService[$lit['service_nom']][$lit['chambre_nom']]['type'] = $lit['type_chambre'];
    $parService[$lit['service_nom']][$lit['chambre_nom']]['etage'] = $lit['etage'];
    $parService[$lit['service_nom']][$lit['chambre_nom']]['lits'][] = $lit;
}

$totalLits = array_sum($statistiquesLits);
$tauxOccupation = $totalLits > 0 ? (int) round(($statistiquesLits['occupe'] ?? 0) / $totalLits * 100) : 0;
$filtresActifs = !empty($filtres['service_id']) || !empty($filtres['type_chambre']) || !empty($filtres['statut']);
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('lit', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Etat des lits en temps reel et patients hospitalises. L'admission se fait depuis le dossier du patient.</p>
    </div>
  </div>
  <div class="actions">
    <span class="sges-puce"><?= sges_icone('lit', 15) ?><?= e((string) $tauxOccupation) ?>% d'occupation</span>
  </div>
</div>

<?php
// Etats de lit = disponible / occupe ; nettoyage / hors service sont des etats de CHAMBRE.
$statChambres = ['nettoyage' => 0, 'hors_service' => 0];
foreach (($parService ?? []) as $chambresSvc) {
    foreach ($chambresSvc as $ch) {
        $stCh = (string) ($ch['lits'][0]['chambre_statut'] ?? 'active');
        if (isset($statChambres[$stCh])) { $statChambres[$stCh]++; }
    }
}
$cartesStat = [
    ['Lits disponibles', (int) ($statistiquesLits['disponible'] ?? 0), 'vert', 'coche'],
    ['Lits occupés', (int) ($statistiquesLits['occupe'] ?? 0), '', 'utilisateur'],
    ['Chambres en nettoyage', $statChambres['nettoyage'], 'orange', 'rotation'],
    ['Chambres hors service', $statChambres['hors_service'], 'turquoise', 'croix'],
];
?>
<div class="row g-3 mb-4">
  <?php foreach ($cartesStat as [$libelleStat, $valeurStat, $varianteStat, $iconeStat]): ?>
    <div class="col-6 col-md-3">
      <div class="sges-stat <?= e($varianteStat) ?>">
        <div class="haut">
          <span class="sges-stat-icone"><?= sges_icone($iconeStat, 20) ?></span>
          <div class="chiffres">
            <div class="valeur" data-compter="<?= e((string) $valeurStat) ?>"><?= e((string) $valeurStat) ?></div>
          </div>
        </div>
        <div class="libelle"><?= e($libelleStat) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<form method="get" action="<?= e(url('/hospitalisations')) ?>" class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps">
    <div class="champ">
      <label class="sges-label" for="filtre-service">Service</label>
      <select class="sges-select" id="filtre-service" name="service" <?= ($serviceVerrouille ?? false) ? 'disabled' : '' ?>>
        <option value="">Tous les services</option>
        <?php foreach ($services as $service): ?>
          <option value="<?= e((string) $service['id']) ?>" <?= (string) ($filtres['service_id'] ?? '') === (string) $service['id'] ? 'selected' : '' ?>><?= e($service['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($serviceVerrouille ?? false): ?>
        <?php
        $idsServicesUtilisateur = array_map('intval', $servicesUtilisateur ?? []);
        $nomsServicesUtilisateur = [];
        foreach ($services as $svc) {
            if (in_array((int) $svc['id'], $idsServicesUtilisateur, true)) {
                $nomsServicesUtilisateur[] = $svc['nom'];
            }
        }
        ?>
        <div class="sges-aide">Limite a vos services : <strong><?= e(implode(', ', $nomsServicesUtilisateur)) ?></strong>.</div>
      <?php endif; ?>
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-type">Type</label>
      <select class="sges-select" id="filtre-type" name="type">
        <option value="">Tous les types</option>
        <?php foreach ($typesChambre as $valeur => $libelle): ?>
          <option value="<?= e($valeur) ?>" <?= ($filtres['type_chambre'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="champ">
      <label class="sges-label" for="filtre-statut">Etat du lit</label>
      <select class="sges-select" id="filtre-statut" name="statut">
        <option value="">Tous les etats</option>
        <?php foreach ($libellesStatutLit as $valeur => $libelle): ?>
          <option value="<?= e($valeur) ?>" <?= ($filtres['statut'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="boutons">
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
      <a href="<?= e(url('/hospitalisations')) ?>" class="sges-btn sges-btn-doux"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
    </div>
  </div>
</form>

<?php if ($lits === []): ?>
  <div class="sges-card mb-4">
    <div class="sges-vide">
      <?= sges_icone('lit', 36) ?>
      <h4 class="mt-2 mb-1" style="font-size:17px;"><?= $filtresActifs ? 'Aucun lit ne correspond aux filtres' : 'Aucun lit configure' ?></h4>
      <p class="mb-0"><?= $filtresActifs ? 'Modifiez vos criteres.' : 'Creez les services, chambres et lits depuis Administration > Services.' ?></p>
    </div>
  </div>
<?php else: ?>
  <?php foreach ($parService as $nomService => $chambres): ?>
    <h3 class="h4 mb-3 mt-4"><?= e($nomService) ?></h3>
    <div class="sges-lits-grille mb-2">
      <?php foreach ($chambres as $nomChambre => $chambre): ?>
        <?php
        $chambreId = (int) ($chambre['lits'][0]['chambre_id'] ?? 0);
        $chambreStatut = (string) ($chambre['lits'][0]['chambre_statut'] ?? 'active');
        $libChambre = \App\Services\HospitalisationService::LIBELLES_STATUT_CHAMBRE;
        $aLitOccupe = false;
        foreach ($chambre['lits'] as $l) { if ($l['statut'] === 'occupe') { $aLitOccupe = true; break; } }
        $transitionsChambre = ($peutGererLits && !$aLitOccupe)
            ? array_values(array_intersect(WorkflowEngine::transitionsPossibles('chambre', $chambreStatut), \App\Services\HospitalisationService::STATUTS_CHAMBRE_MANUELS))
            : [];
        ?>
        <div class="sges-chambre-carte chambre-<?= e($chambreStatut) ?>">
          <div class="entete">
            <span><?= e($nomChambre) ?>
              <?php if ($chambreStatut !== 'active'): ?> <span class="sges-badge sges-badge-warning"><?= e($libChambre[$chambreStatut] ?? $chambreStatut) ?></span><?php endif; ?>
            </span>
            <span class="d-flex align-items-center gap-1">
              <span class="type"><?= e($typesChambre[$chambre['type']] ?? $chambre['type']) ?><?= $chambre['etage'] !== null ? e(' - ' . $chambre['etage']) : '' ?></span>
              <?php if ($transitionsChambre !== [] && $chambreId > 0): ?>
                <form method="post" action="<?= e(url('/chambres/' . $chambreId . '/statut')) ?>" style="display:inline;margin:0;">
                  <?= csrf_field() ?>
                  <select name="statut" class="sges-select" style="width:auto;padding:4px 8px;font-size:12px;" aria-label="Etat de la chambre" onchange="this.form.submit()">
                    <option value="">État…</option>
                    <?php foreach ($transitionsChambre as $cible): ?>
                      <option value="<?= e($cible) ?>"><?= e($libChambre[$cible] ?? $cible) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              <?php endif; ?>
            </span>
          </div>
          <?php foreach ($chambre['lits'] as $lit): ?>
            <div class="sges-lit <?= e($lit['statut']) ?>">
              <span class="point" aria-hidden="true"></span>
              <span><?= e($lit['numero']) ?></span>
              <?php if ($lit['statut'] === 'occupe' && $lit['hospitalisation_id'] !== null): ?>
                <a class="occupant" href="<?= e(url('/hospitalisations/' . $lit['hospitalisation_id'])) ?>" title="Ouvrir l'hospitalisation">
                  <?= e($lit['patient_prenom'] . ' ' . $lit['patient_nom']) ?>
                </a>
              <?php else: ?>
                <span class="occupant"><?= e($libellesStatutLit[$lit['statut']] ?? $lit['statut']) ?></span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<div class="sges-card mt-4">
  <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span>Patients hospitalises</span>
    <?php if (($hospitalisations ?? []) !== []): ?>
      <div class="sges-recherche-table" style="max-width:300px;">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="search" placeholder="Patient, service, chambre, medecin..." data-sges-filtre="#tableau-hospitalises" aria-label="Rechercher un patient hospitalise" autocomplete="off">
      </div>
    <?php endif; ?>
  </div>
  <?php if ($hospitalisations === []): ?>
    <div class="sges-vide">
      <?= sges_icone('utilisateur', 36) ?>
      <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun patient hospitalise</h4>
      <p class="mb-0">Les admissions se font depuis le dossier du patient (tuile Hospitalisation).</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="sges-table table-hover" id="tableau-hospitalises">
        <thead>
          <tr>
            <th>Patient</th>
            <th>Service</th>
            <th>Chambre / Lit</th>
            <th>Medecin</th>
            <th>Admission</th>
            <th>Sortie prevue</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($hospitalisations as $hosp): ?>
            <tr>
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($hosp['patient_prenom'], 0, 1) . mb_substr($hosp['patient_nom'], 0, 1))) ?></span>
                  <div>
                    <div class="nom"><?= e($hosp['patient_prenom'] . ' ' . $hosp['patient_nom']) ?></div>
                    <div class="secondaire"><?= e($hosp['numero_patient'] ?? '-') ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($hosp['service_nom']) ?></td>
              <td><?= e($hosp['chambre_nom'] . ' - ' . $hosp['lit_numero']) ?></td>
              <td>Dr <?= e($hosp['medecin_prenom'] . ' ' . $hosp['medecin_nom']) ?></td>
              <td><?= e(date('d/m/Y H:i', strtotime($hosp['date_admission']))) ?></td>
              <td><?= $hosp['date_sortie_prevue'] !== null ? e(date('d/m/Y', strtotime($hosp['date_sortie_prevue']))) : '-' ?></td>
              <td>
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/hospitalisations/' . $hosp['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
