<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions">
      <?php if ($peutCreer): ?>
        <a href="<?= e(url('/patients/' . $patient['id'] . '/traitements/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Prescrire un traitement</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="sges-card">
    <?php if ($traitements === []): ?>
      <div class="sges-vide">
        <?= sges_icone('coeur-pouls', 36) ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun traitement</h4>
        <p class="mb-0">Ce patient n'a pas encore de prise en charge therapeutique enregistree.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="sges-table table-hover">
          <thead>
            <tr>
              <th>Traitement</th>
              <th>Medecin</th>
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
                <td style="font-weight:600;"><?= e($traitement['libelle']) ?></td>
                <td>Dr <?= e($traitement['medecin_prenom'] . ' ' . $traitement['medecin_nom']) ?></td>
                <td><?= e(date('d/m/Y', strtotime($traitement['date_debut']))) ?></td>
                <td><?= $traitement['date_fin_prevue'] !== null ? e(date('d/m/Y', strtotime($traitement['date_fin_prevue']))) : '-' ?></td>
                <td><span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span></td>
                <td>
                  <?php if ($traitement['progression'] !== null): ?>
                    <div class="sges-progression" title="<?= e((string) $traitement['progression']) ?> %">
                      <div class="remplissage <?= $traitement['statut'] === 'en_cours' ? 'turquoise' : ($traitement['statut'] === 'termine' ? 'vert' : 'orange') ?>"
                           style="width: <?= e((string) $traitement['progression']) ?>%;"></div>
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
</div>
