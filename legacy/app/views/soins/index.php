<?php
$etatsSoin = [
    'a_faire' => ['A faire', 'sges-badge-warning'],
    'en_retard' => ['En retard', 'sges-badge-danger'],
    'termine' => ['Termine', 'sges-badge-success'],
];
$retour = '/soins';
$filtres = [
    '' => 'A faire',
    'retard' => 'En retard',
    'effectues' => 'Effectues',
    'tous' => 'Tous les soins',
];
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone vert"><?= sges_icone('presse-papiers', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre"><?= e($sousTitre ?? ($estChef
          ? 'Tous les soins prevus aujourd\'hui. Affectez chaque traitement a un infirmier.'
          : 'Les soins qui vous sont affectes aujourd\'hui.')) ?></p>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="sges-stat">
      <div class="haut">
        <span class="sges-stat-icone"><?= sges_icone('presse-papiers', 20) ?></span>
        <div class="chiffres"><div class="valeur"><?= e((string) $stats['prevus']) ?></div></div>
      </div>
      <div class="libelle">Soins prevus aujourd'hui</div>
      <a href="<?= e(url('/soins?etat=tous')) ?>" class="text-small">Voir tous les soins</a>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sges-stat vert">
      <div class="haut">
        <span class="sges-stat-icone"><?= sges_icone('coche', 20) ?></span>
        <div class="chiffres"><div class="valeur"><?= e((string) $stats['effectues']) ?></div></div>
      </div>
      <div class="libelle">Soins effectues</div>
      <a href="<?= e(url('/soins?etat=effectues')) ?>" class="text-small">Voir les soins effectues</a>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sges-stat orange">
      <div class="haut">
        <span class="sges-stat-icone"><?= sges_icone('horloge', 20) ?></span>
        <div class="chiffres"><div class="valeur"><?= e((string) $stats['restants']) ?></div></div>
      </div>
      <div class="libelle">Restants</div>
      <a href="<?= e(url('/soins')) ?>" class="text-small">Voir les soins a faire</a>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sges-stat" style="--sges-primary: var(--sges-danger);">
      <div class="haut">
        <span class="sges-stat-icone" style="background:var(--sges-danger-soft);color:var(--sges-danger);"><?= sges_icone('alerte', 20) ?></span>
        <div class="chiffres"><div class="valeur" style="color:var(--sges-danger);"><?= e((string) $stats['retard']) ?></div></div>
      </div>
      <div class="libelle">En retard</div>
      <a href="<?= e(url('/soins?etat=retard')) ?>" class="text-small" style="color:var(--sges-danger);">Voir les soins en retard</a>
    </div>
  </div>
</div>

<div class="sges-card sges-filtres">
  <div class="sges-filtres-corps">
    <div class="champ">
      <label class="sges-label" for="filtre-etat">Afficher</label>
      <select class="sges-select" id="filtre-etat" onchange="window.location = '<?= e(url('/soins')) ?>' + (this.value ? '?etat=' + this.value : '');">
        <?php foreach ($filtres as $valeur => $libelle): ?>
          <option value="<?= e($valeur) ?>" <?= $filtre === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="champ" style="flex:1;min-width:240px;">
      <label class="sges-label" for="recherche-soins">Rechercher</label>
      <div class="sges-recherche-table">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="search" id="recherche-soins" placeholder="Patient, traitement, medecin, localisation..." data-sges-filtre="#tableau-soins" aria-label="Rechercher un soin" autocomplete="off">
      </div>
    </div>
  </div>
</div>

<div class="sges-card">
  <div class="table-responsive sges-permet-menu">
    <table class="sges-table table-hover" id="tableau-soins">
      <thead>
        <tr>
          <th>Patient</th>
          <th>Traitement</th>
          <th>Medecin</th>
          <th>Localisation</th>
          <th>Heure prevue</th>
          <th>Frequence</th>
          <th>Avancement</th>
          <th>Etat</th>
          <?php if ($estChef): ?><th>Affecte a</th><?php endif; ?>
          <th class="text-end"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <?php if ($soins === []): ?>
          <tr>
            <td colspan="<?= $estChef ? 10 : 9 ?>">
              <div class="sges-vide">
                <?= sges_icone('coche', 36) ?>
                <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun soin</h4>
                <p class="mb-0"><?= $estChef ? 'Aucun soin prevu pour ce filtre.' : 'Aucun soin ne vous est affecte pour ce filtre.' ?></p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($soins as $soin): ?>
          <?php [$libelleEtat, $classeEtat] = $etatsSoin[$soin['etat']]; ?>
          <tr>
            <td>
              <div class="sges-cellule-personne">
                <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($soin['patient_prenom'], 0, 1) . mb_substr($soin['patient_nom'], 0, 1))) ?></span>
                <div>
                  <div class="nom"><?= e($soin['patient_prenom'] . ' ' . $soin['patient_nom']) ?></div>
                  <div class="secondaire"><?= e($soin['numero_patient'] ?? '-') ?></div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600;"><a href="<?= e(url('/traitements/' . $soin['traitement_id'])) ?>" class="text-reset"><?= e($soin['acte_libelle']) ?></a></div>
              <?php $detailSoin = $soin['traitement_libelle'] . (!empty($soin['details']) ? ' - ' . $soin['details'] : ''); ?>
              <div class="text-secondary text-small sges-cellule-detail" title="<?= e($detailSoin) ?>"><?= e($detailSoin) ?></div>
            </td>
            <td>Dr <?= e($soin['medecin_prenom'] . ' ' . $soin['medecin_nom']) ?></td>
            <td>
              <?php if ($soin['chambre_nom'] !== null): ?>
                <?= e($soin['service_nom'] . ' - ' . $soin['chambre_nom'] . ' - ' . $soin['lit_numero']) ?>
              <?php else: ?><span class="text-secondary">Ambulatoire</span><?php endif; ?>
            </td>
            <td style="font-variant-numeric:tabular-nums;">
              <?= $soin['heure_prochaine'] !== null ? e($soin['heure_prochaine']) : ($soin['heure_debut'] !== null ? e(substr($soin['heure_debut'], 0, 5)) : '-') ?>
            </td>
            <td style="font-variant-numeric:tabular-nums;"><?= $soin['frequence_par_jour'] !== null ? e($soin['frequence_par_jour'] . 'x / jour') : 'Ponctuel' ?></td>
            <td style="font-variant-numeric:tabular-nums;"><?= e($soin['faits_du_jour'] . ' / ' . $soin['frequence_par_jour']) ?></td>
            <td>
              <?php if ($peutAdministrer && $soin['etat'] !== 'termine'): ?>
                <div class="sges-dropdown">
                  <button type="button" class="sges-badge-bouton <?= e($classeEtat) ?>" data-sges-dropdown-bouton
                          aria-haspopup="true" aria-expanded="false" title="Changer l'etat du soin">
                    <?= e($libelleEtat) ?><?= sges_icone('chevron-bas', 13) ?>
                  </button>
                  <div class="sges-dropdown-menu">
                    <span class="sges-dropdown-entete">Changer l'etat</span>
                    <form method="post" action="<?= e(url('/traitements/' . $soin['traitement_id'] . '/administrer')) ?>" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="acte_id" value="<?= e((string) $soin['acte_id']) ?>">
                      <input type="hidden" name="statut" value="administre">
                      <input type="hidden" name="retour" value="<?= e($retour) ?>">
                      <button type="submit"><?= sges_icone('coche', 15) ?>Marquer administre</button>
                    </form>
                    <button type="button" class="danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-requiert-motif="1"
                            data-action="<?= e(url('/traitements/' . $soin['traitement_id'] . '/administrer?acte_id=' . $soin['acte_id'] . '&statut=probleme&retour=' . $retour)) ?>"
                            data-message="Signaler un probleme sur ce soin (<?= e($soin['acte_libelle']) ?>) ? Decrire le probleme rencontre.">
                      <?= sges_icone('alerte', 15) ?>Signaler un probleme
                    </button>
                  </div>
                </div>
              <?php else: ?>
                <span class="sges-badge <?= e($classeEtat) ?>"><?= e($libelleEtat) ?></span>
              <?php endif; ?>
            </td>
            <?php if ($estChef): ?>
              <td>
                <form method="post" action="<?= e(url('/traitements/' . $soin['traitement_id'] . '/affecter')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="retour" value="<?= e($retour) ?>">
                  <select name="infirmier_id" class="sges-select-filtre" onchange="this.form.submit()" aria-label="Affecter a un infirmier">
                    <option value="">Non affecte</option>
                    <?php foreach ($infirmiers as $inf): ?>
                      <option value="<?= e((string) $inf['id']) ?>" <?= (int) $soin['infirmier_referent_id'] === (int) $inf['id'] ? 'selected' : '' ?>>
                        <?= e($inf['prenom'] . ' ' . $inf['nom']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
            <?php endif; ?>
            <td>
              <div class="sges-actions-ligne">
                <a href="<?= e(url('/traitements/' . $soin['traitement_id'])) ?>" class="sges-btn-icone"
                   title="Voir la fiche du traitement" aria-label="Voir la fiche du traitement"><?= sges_icone('oeil') ?></a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
