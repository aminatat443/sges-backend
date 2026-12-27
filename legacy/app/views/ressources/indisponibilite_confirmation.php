<div class="container-sges py-4">
  <h1><?= e($titre) ?></h1>

  <div class="sges-alert sges-alert-warning">
    Une erreur ou une incoherence a ete detectee : <strong><?= e((string) count($rdvImpactes)) ?> rendez-vous actif(s)</strong>
    existent deja sur la periode declaree indisponible. La regle 3.5.21 exige qu'ils soient traites (reportes ou annules)
    avant la validation definitive, sauf urgence justifiee. Voulez-vous continuer malgre cela ?
  </div>

  <?php if (!empty($justificationManquante)): ?>
    <div class="sges-alert sges-alert-danger">Une justification est obligatoire pour continuer sans traiter les rendez-vous impactes.</div>
  <?php endif; ?>

  <div class="sges-card mb-3">
    <div class="sges-card-header">Rendez-vous impactes</div>
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th>Heure</th>
            <th>Patient</th>
            <th>Statut</th>
            <th class="text-end">Traiter</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rdvImpactes as $rdv): ?>
            <tr>
              <td><?= e($rdv['date_rdv']) ?></td>
              <td><?= e(substr($rdv['heure_rdv'], 0, 5)) ?></td>
              <td><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?> (<?= e($rdv['numero_patient'] ?? '-') ?>)</td>
              <td><?= e(ucfirst(str_replace('_', ' ', $rdv['statut']))) ?></td>
              <td class="text-end">
                <a href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" class="sges-btn sges-btn-sm sges-btn-secondary" target="_blank">Ouvrir la fiche</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <form method="post" action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/indisponibilites')) ?>" class="sges-card">
    <div class="sges-card-body">
      <?= csrf_field() ?>
      <input type="hidden" name="date_debut" value="<?= e($donnees['date_debut']) ?>">
      <input type="hidden" name="date_fin" value="<?= e($donnees['date_fin']) ?>">
      <input type="hidden" name="motif" value="<?= e($donnees['motif']) ?>">
      <input type="hidden" name="commentaire" value="<?= e($donnees['commentaire'] ?? '') ?>">
      <input type="hidden" name="confirmation_impactes" value="1">

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Periode declaree</div>
          <div><?= e($donnees['date_debut']) ?> &rarr; <?= e($donnees['date_fin']) ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Motif</div>
          <div><?= e($motifs[$donnees['motif']] ?? $donnees['motif']) ?></div>
        </div>
        <div class="col-12">
          <label class="sges-label" for="justification">Justification (obligatoire pour continuer) *</label>
          <textarea class="sges-input <?= !empty($justificationManquante) ? 'is-invalid' : '' ?>" id="justification" name="justification" rows="2" required><?= e($donnees['justification'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/agenda/ressources/' . $ressource['id'])) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <a href="<?= e(url('/agenda/ressources/' . $ressource['id'])) ?>" class="sges-btn sges-btn-secondary">Corriger</a>
      <button type="submit" class="sges-btn sges-btn-danger">Continuer</button>
    </div>
  </form>
</div>
