<?php
[$libelleStatut, $classeStatut] = $statuts[$traitement['statut']];
$initialesPatient = strtoupper(mb_substr($traitement['patient_prenom'], 0, 1) . mb_substr($traitement['patient_nom'], 0, 1));
$libellesTransition = [
    'en_cours' => ['Reprendre', 'lecture'],
    'suspendu' => ['Suspendre', 'pause'],
    'termine' => ['Terminer', 'coche'],
    'arrete' => ['Arreter', 'croix'],
];
$etatsSoin = [
    'a_faire' => ['A faire', 'sges-badge-warning'],
    'en_retard' => ['En retard', 'sges-badge-danger'],
    'termine' => ['Termine', 'sges-badge-success'],
];
?>
<div class="sges-page-entete">
  <div class="sges-entete-fiche">
    <span class="sges-avatar-grand"><?= e($initialesPatient) ?></span>
    <div class="min-w-0">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <h1><?= e($traitement['libelle']) ?></h1>
        <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
      </div>
      <div class="meta">
        <span><?= e($traitement['patient_prenom'] . ' ' . $traitement['patient_nom']) ?> (<?= e($traitement['numero_patient'] ?? '-') ?>)</span>
        <span class="point" aria-hidden="true"></span>
        <span>Dr <?= e($traitement['medecin_prenom'] . ' ' . $traitement['medecin_nom']) ?></span>
        <span class="point" aria-hidden="true"></span>
        <span>Du <?= e(date('d/m/Y', strtotime($traitement['date_debut']))) ?><?= $traitement['date_fin_prevue'] !== null ? e(' au ' . date('d/m/Y', strtotime($traitement['date_fin_prevue']))) : '' ?></span>
      </div>
    </div>
  </div>
  <div class="actions">
    <a href="<?= e(url('/patients/' . $traitement['patient_id'])) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('utilisateur', 16) ?>Dossier patient</a>
    <?php foreach ($transitionsManuel as $cible): ?>
      <?php [$libelleAction, $iconeAction] = $libellesTransition[$cible] ?? [ucfirst($cible), 'coche']; ?>
      <?php if ($cible === 'arrete'): ?>
        <button type="button" class="sges-btn sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-requiert-motif="1"
                data-action="<?= e(url('/traitements/' . $traitement['id'] . '/statut?statut=arrete')) ?>"
                data-message="Arreter definitivement ce traitement ? Un motif est obligatoire ; plus aucune administration ne sera possible.">
          <?= sges_icone($iconeAction, 16) ?><?= e($libelleAction) ?>
        </button>
      <?php else: ?>
        <form method="post" action="<?= e(url('/traitements/' . $traitement['id'] . '/statut')) ?>" class="m-0">
          <?= csrf_field() ?>
          <input type="hidden" name="statut" value="<?= e($cible) ?>">
          <button type="submit" class="sges-btn <?= $cible === 'termine' ? 'sges-btn-primary' : 'sges-btn-secondary' ?>">
            <?= sges_icone($iconeAction, 16) ?><?= e($libelleAction) ?>
          </button>
        </form>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>

<?php if ($progression !== null): ?>
  <div class="sges-card mb-4">
    <div class="sges-card-body py-3">
      <div class="d-flex align-items-center gap-3">
        <span class="text-small text-secondary" style="white-space:nowrap;">Progression du traitement</span>
        <div class="sges-progression flex-grow-1">
          <div class="remplissage <?= $traitement['statut'] === 'en_cours' ? 'turquoise' : ($traitement['statut'] === 'termine' ? 'vert' : 'orange') ?>"
               style="width: <?= e((string) $progression) ?>%;"></div>
        </div>
        <strong style="font-variant-numeric:tabular-nums;"><?= e((string) $progression) ?>%</strong>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($traitement['statut'] === 'a_renouveler' && $peutStatut): ?>
  <div class="sges-alert sges-alert-warning d-flex gap-2 mb-4">
    <span class="flex-shrink-0"><?= sges_icone('rotation', 18) ?></span>
    <div class="flex-grow-1">
      <strong>La date de fin prevue est depassee.</strong> Renouvelez le traitement ou cloturez-le
      (il expirera automatiquement 14 jours apres la date de fin).
      <form method="post" action="<?= e(url('/traitements/' . $traitement['id'] . '/renouveler')) ?>" class="d-flex gap-2 mt-2 flex-wrap">
        <?= csrf_field() ?>
        <input type="date" class="sges-input" style="max-width:220px;min-height:40px;" name="date_fin_prevue" required
               min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>">
        <button type="submit" class="sges-btn sges-btn-sm sges-btn-primary"><?= sges_icone('rotation', 15) ?>Renouveler</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($traitement['motif_arret'])): ?>
  <div class="sges-alert sges-alert-danger d-flex gap-2 mb-4">
    <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
    <div><strong>Traitement arrete.</strong> Motif : <?= e($traitement['motif_arret']) ?></div>
  </div>
<?php endif; ?>

<div class="sges-card mb-4">
  <div class="sges-card-header">Actes du traitement</div>
      <?php if ($actes === []): ?>
        <div class="sges-vide">
          <?= sges_icone('presse-papiers', 36) ?>
          <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun acte</h4>
          <p class="mb-0">Ajoutez les medicaments, perfusions, soins ou surveillances avec le formulaire ci-dessous.</p>
        </div>
      <?php else: ?>
        <?php if ($erreursAdministration !== []): ?>
          <div class="sges-alert sges-alert-danger d-flex gap-2 m-3 mb-0">
            <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
            <div><?= e(implode(' ', $erreursAdministration)) ?></div>
          </div>
        <?php endif; ?>
        <div class="table-responsive sges-permet-menu">
          <table class="sges-table table-hover">
            <thead>
              <tr>
                <th>Acte</th>
                <th>Type</th>
                <th>Frequence</th>
                <th>Aujourd'hui</th>
                <th>Etat</th>
                <th class="text-end"><span class="visually-hidden">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($actes as $acte): ?>
                <tr <?= $acte['statut'] === 'arrete' ? 'style="opacity:.55;"' : '' ?>>
                  <td>
                    <div style="font-weight:600;"><?= e($acte['libelle']) ?><?= $acte['statut'] === 'arrete' ? ' <span class="sges-badge sges-badge-neutral">Arrete</span>' : '' ?></div>
                    <?php if (!empty($acte['details'])): ?><div class="text-secondary text-small"><?= e($acte['details']) ?></div><?php endif; ?>
                  </td>
                  <td><?= e($typesActe[$acte['type']] ?? $acte['type']) ?></td>
                  <td>
                    <?= $acte['frequence_par_jour'] !== null ? e($acte['frequence_par_jour'] . 'x / jour') : 'Ponctuel' ?>
                    <?php if (!empty($acte['heure_debut'])): ?>
                      <div class="text-secondary text-small">A commencer avant <strong><?= e(substr($acte['heure_debut'], 0, 5)) ?></strong><?= !empty($acte['duree_minutes']) ? e(' - au-dela : en retard (delai ' . $acte['duree_minutes'] . ' min)') : '' ?></div>
                    <?php endif; ?>
                    <?php if (!empty($acte['duree_jours'])): ?>
                      <div class="text-secondary text-small">Duree du soin : <strong><?= e((string) $acte['duree_jours']) ?> jour<?= (int) $acte['duree_jours'] > 1 ? 's' : '' ?></strong></div>
                    <?php endif; ?>
                  </td>
                  <td style="font-variant-numeric:tabular-nums;">
                    <?php if ($acte['frequence_par_jour'] !== null && $acte['statut'] === 'actif'): ?>
                      <?php $complet = (int) $acte['administrations_du_jour'] >= (int) $acte['frequence_par_jour']; ?>
                      <span class="sges-badge <?= $complet ? 'sges-badge-success' : 'sges-badge-warning' ?>">
                        <?= e($acte['administrations_du_jour'] . ' / ' . $acte['frequence_par_jour']) ?>
                      </span>
                    <?php else: ?>-<?php endif; ?>
                  </td>
                  <td>
                    <?php if ($acte['etat'] === null): ?>
                      <span class="text-secondary">-</span>
                    <?php elseif ($peutAdministrer && $acte['etat'] !== 'termine'): ?>
                      <?php [$libelleEtatActe, $classeEtatActe] = $etatsSoin[$acte['etat']]; ?>
                      <div class="sges-dropdown">
                        <button type="button" class="sges-badge-bouton <?= e($classeEtatActe) ?>" data-sges-dropdown-bouton
                                aria-haspopup="true" aria-expanded="false" title="Changer l'etat du soin">
                          <?= e($libelleEtatActe) ?><?= sges_icone('chevron-bas', 13) ?>
                        </button>
                        <div class="sges-dropdown-menu">
                          <span class="sges-dropdown-entete">Changer l'etat</span>
                          <form method="post" action="<?= e(url('/traitements/' . $traitement['id'] . '/administrer')) ?>" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="acte_id" value="<?= e((string) $acte['id']) ?>">
                            <input type="hidden" name="statut" value="administre">
                            <button type="submit"><?= sges_icone('coche', 15) ?>Marquer administre</button>
                          </form>
                          <button type="button" class="danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                                  data-requiert-motif="1"
                                  data-action="<?= e(url('/traitements/' . $traitement['id'] . '/administrer?acte_id=' . $acte['id'] . '&statut=probleme')) ?>"
                                  data-message="Signaler un probleme sur ce soin (<?= e($acte['libelle']) ?>) ? Decrire le probleme rencontre.">
                            <?= sges_icone('alerte', 15) ?>Signaler un probleme
                          </button>
                        </div>
                      </div>
                    <?php else: ?>
                      <?php [$libelleEtatActe, $classeEtatActe] = $etatsSoin[$acte['etat']]; ?>
                      <span class="sges-badge <?= e($classeEtatActe) ?>"><?= e($libelleEtatActe) ?></span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="sges-actions-ligne">
                      <?php if ($peutModifier): ?>
                        <button type="button" class="sges-btn-icone" title="Ajouter une observation medicale" aria-label="Ajouter une observation medicale"
                                data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                                data-requiert-motif="1"
                                data-action="<?= e(url('/traitements/' . $traitement['id'] . '/observer?acte_id=' . $acte['id'])) ?>"
                                data-message="Ajouter une observation medicale sur « <?= e($acte['libelle']) ?> » ? L'infirmier referent sera notifie. Saisissez l'observation.">
                          <?= sges_icone('crayon') ?>
                        </button>
                      <?php endif; ?>
                      <?php if ($peutModifier && $acte['statut'] === 'actif'): ?>
                        <button type="button" class="sges-btn-icone danger" title="Arreter cet acte" aria-label="Arreter cet acte"
                                data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                                data-action="<?= e(url('/traitements/' . $traitement['id'] . '/actes/' . $acte['id'] . '/arreter')) ?>"
                                data-message="Arreter l'acte « <?= e($acte['libelle']) ?> » ? Il ne sera plus propose a l'administration.">
                          <?= sges_icone('croix') ?>
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="sges-card mb-4">
      <div class="sges-card-header">Suivi des administrations</div>
      <div class="sges-card-body">
        <?php if ($administrations === []): ?>
          <div class="sges-vide py-4">
            <?= sges_icone('horloge', 30) ?>
            <p class="mb-0 mt-2">Aucune administration enregistree pour le moment.</p>
          </div>
        <?php else: ?>
          <div class="sges-timeline">
            <?php $jourCourant = null; foreach ($administrations as $administration): ?>
              <?php $jour = date('d/m/Y', strtotime($administration['created_at'])); ?>
              <?php if ($jour !== $jourCourant): $jourCourant = $jour; ?>
                <div class="sges-timeline-jour"><?= e($jourCourant) ?></div>
              <?php endif; ?>
              <?php
              $badgeAdmin = ['probleme' => 'sges-badge-danger', 'observation' => 'sges-badge-info'][$administration['statut']] ?? 'sges-badge-success';
              $libelleAdmin = ['probleme' => '- probleme signale', 'observation' => '- observation medicale'][$administration['statut']] ?? 'administre';
              ?>
              <div class="sges-timeline-item">
                <span class="sges-badge <?= e($badgeAdmin) ?>">
                  <?= e(date('H:i', strtotime($administration['created_at']))) ?>
                </span>
                <span>
                  <?= e($administration['acte_libelle']) ?>
                  <?= e($libelleAdmin) ?>
                  <span class="text-secondary text-small d-block">
                    Par <?= e($administration['auteur_prenom'] . ' ' . $administration['auteur_nom']) ?>
                    <?= !empty($administration['observations']) ? e(' - ' . $administration['observations']) : '' ?>
                  </span>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($peutModifier && !in_array($traitement['statut'], ['termine', 'arrete', 'expire'], true)): ?>
      <div class="sges-card mb-4">
        <div class="sges-card-header">Ajouter un acte</div>
        <div class="sges-card-body">
          <form method="post" action="<?= e(url('/traitements/' . $traitement['id'] . '/actes')) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-6 col-md-3">
                <label class="sges-label" for="acte-type">Type *</label>
                <select class="sges-select <?= isset($erreursActe['type']) ? 'is-invalid' : '' ?>" id="acte-type" name="type" required>
                  <?php foreach ($typesActe as $valeur => $libelle): ?>
                    <option value="<?= e($valeur) ?>"><?= e($libelle) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-md-4">
                <label class="sges-label" for="acte-libelle">Libelle *</label>
                <input type="text" class="sges-input <?= isset($erreursActe['libelle']) ? 'is-invalid' : '' ?>"
                       id="acte-libelle" name="libelle" placeholder="Paracetamol 1 g, pansement..." required>
                <?php if (isset($erreursActe['libelle'])): ?><div class="invalid-feedback"><?= e($erreursActe['libelle']) ?></div><?php endif; ?>
              </div>
              <div class="col-6 col-md-2">
                <label class="sges-label" for="acte-frequence">Fois / jour</label>
                <input type="number" class="sges-input <?= isset($erreursActe['frequence_par_jour']) ? 'is-invalid' : '' ?>"
                       id="acte-frequence" name="frequence_par_jour" min="1" max="24" placeholder="3">
                <?php if (isset($erreursActe['frequence_par_jour'])): ?><div class="invalid-feedback"><?= e($erreursActe['frequence_par_jour']) ?></div><?php endif; ?>
              </div>
              <div class="col-6 col-md-3">
                <label class="sges-label" for="acte-heure">Heure de debut</label>
                <input type="time" class="sges-input" id="acte-heure" name="heure_debut">
                <div class="sges-aide">Delai de commencement du 1er soin.</div>
              </div>
              <div class="col-6 col-md-2">
                <label class="sges-label" for="acte-tempsadm">Temps d'admin. (min)</label>
                <input type="number" class="sges-input <?= isset($erreursActe['duree_minutes']) ? 'is-invalid' : '' ?>"
                       id="acte-tempsadm" name="duree_minutes" min="5" max="720" placeholder="60">
                <?php if (isset($erreursActe['duree_minutes'])): ?><div class="invalid-feedback"><?= e($erreursActe['duree_minutes']) ?></div><?php endif; ?>
                <div class="sges-aide">Delai entre 2 soins ; au-dela, le soin passe "en retard".</div>
              </div>
              <div class="col-6 col-md-2">
                <label class="sges-label" for="acte-duree">Duree (jours)</label>
                <input type="number" class="sges-input" id="acte-duree" name="duree_jours" min="1" max="365">
              </div>
              <div class="col-6 col-md-3">
                <label class="sges-label" for="acte-details">Details / posologie</label>
                <input type="text" class="sges-input" id="acte-details" name="details" placeholder="Au cours des repas...">
              </div>
              <div class="col-12">
                <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Ajouter l'acte</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="sges-card">
      <div class="sges-card-header">Informations</div>
      <div class="sges-card-body">
        <div class="sges-fiche">
          <div>
            <div class="libelle">Infirmier referent</div>
            <div class="valeur <?= $traitement['infirmier_referent_id'] === null ? 'vide' : '' ?>">
              <?= $traitement['infirmier_referent_id'] !== null ? e($traitement['infirmier_prenom'] . ' ' . $traitement['infirmier_nom']) : 'Aucun' ?>
            </div>
          </div>
          <div>
            <div class="libelle">Cloture</div>
            <div class="valeur <?= $traitement['date_fin'] === null ? 'vide' : '' ?>">
              <?= $traitement['date_fin'] !== null ? e(date('d/m/Y H:i', strtotime($traitement['date_fin']))) : 'En cours' ?>
            </div>
          </div>
          <?php if (!empty($traitement['observations'])): ?>
            <div style="grid-column: 1 / -1;">
              <div class="libelle">Observations du prescripteur</div>
              <div class="valeur"><?= nl2br(e($traitement['observations'])) ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
