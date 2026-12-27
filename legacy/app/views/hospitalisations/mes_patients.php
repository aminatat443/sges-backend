<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('lit', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Vos patients actuellement hospitalises, tous services confondus (<?= e((string) count($hospitalisations)) ?>).</p>
    </div>
  </div>
</div>

<div class="sges-card">
  <?php if ($hospitalisations !== []): ?>
    <div class="sges-card-header d-flex justify-content-end">
      <div class="sges-recherche-table" style="max-width:320px;">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="search" placeholder="Rechercher : patient, service, lit..." data-sges-filtre="#tableau-mes-hospit" aria-label="Rechercher" autocomplete="off">
      </div>
    </div>
  <?php endif; ?>

  <?php if ($hospitalisations === []): ?>
    <div class="sges-vide">
      <?= sges_icone('lit', 30) ?>
      <h4 class="mb-1" style="font-size:16px;">Aucun patient hospitalise</h4>
      <p class="mb-0">Vos patients hospitalises dont vous etes le medecin responsable apparaitront ici.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="sges-table table-hover" id="tableau-mes-hospit" data-no-filtre>
        <thead>
          <tr><th>Patient</th><th>Service</th><th>Chambre / Lit</th><th>Admission</th><th>Sortie prevue</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($hospitalisations as $h): ?>
            <tr>
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr((string) $h['patient_prenom'], 0, 1) . mb_substr((string) $h['patient_nom'], 0, 1))) ?></span>
                  <div>
                    <div class="nom"><?= e($h['patient_prenom'] . ' ' . $h['patient_nom']) ?></div>
                    <div class="secondaire"><?= e($h['numero_patient'] ?? '-') ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($h['service_nom'] ?? '-') ?></td>
              <td><?= e(trim(($h['chambre_nom'] ?? '') . (empty($h['lit_numero']) ? '' : ' - ' . $h['lit_numero'])) ?: '-') ?></td>
              <td style="font-variant-numeric:tabular-nums;"><?= e(date('d/m/Y', strtotime((string) $h['date_admission']))) ?></td>
              <td style="font-variant-numeric:tabular-nums;"><?= !empty($h['date_sortie_prevue']) ? e(date('d/m/Y', strtotime((string) $h['date_sortie_prevue']))) : '-' ?></td>
              <td class="text-end">
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/patients/' . $h['patient_id'] . '/traitements/creer')) ?>" class="sges-btn-icone" title="Prescrire un traitement" aria-label="Prescrire un traitement"><?= sges_icone('coeur-pouls') ?></a>
                  <a href="<?= e(url('/hospitalisations/' . $h['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir le sejour" aria-label="Ouvrir le sejour"><?= sges_icone('oeil') ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
