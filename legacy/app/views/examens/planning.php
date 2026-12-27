<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('calendrier', 24) ?></span>
    <div><h1><?= e($titre) ?></h1><p class="sous-titre">Examens prescrits par les medecins.</p></div>
  </div>
</div>

<?php if (($ok ?? null) === 'planifie'): ?>
  <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> Examen planifie. Le service concerne a ete notifie.</div>
<?php endif; ?>

<div class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps">
    <div class="champ champ-large">
      <label class="sges-label" for="rech-examens">Recherche (temps reel)</label>
      <input type="search" class="sges-input" id="rech-examens" placeholder="Patient, type, medecin..." data-sges-filtre="#tableau-planning-examens" autocomplete="off">
    </div>
  </div>
</div>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover" id="tableau-planning-examens">
      <thead><tr><th>Patient</th><th>Type</th><th>Indication</th><th>Prescripteur</th><th>Priorite</th><th>Statut</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php if ($examens === []): ?>
          <tr><td colspan="7"><div class="sges-vide"><?= sges_icone('calendrier', 32) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun examen a planifier</h4><p class="mb-0">Les examens prescrits par les medecins apparaitront ici.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($examens as $ex): ?>
          <tr>
            <td><div style="font-weight:600;"><?= e($ex['patient_prenom'] . ' ' . $ex['patient_nom']) ?></div><div class="text-secondary text-small"><?= e($ex['numero_patient'] ?? '-') ?></div></td>
            <td><?= e($types[$ex['type_examen']] ?? $ex['type_examen']) ?></td>
            <td><?= e($ex['indication'] ?? '-') ?></td>
            <td><?= $ex['prescripteur_nom'] ? 'Dr ' . e($ex['prescripteur_prenom'] . ' ' . $ex['prescripteur_nom']) : '-' ?></td>
            <td><?= ($ex['priorite'] ?? '') === 'urgente' ? '<span class="sges-badge sges-badge-danger">Urgente</span>' : '<span class="text-secondary">Normale</span>' ?></td>
            <td><span class="sges-badge <?= e($classesStatut[$ex['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$ex['statut']] ?? $ex['statut']) ?></span></td>
            <td class="text-end">
              <button type="button" class="sges-btn sges-btn-sm sges-btn-primary js-planifier"
                      data-id="<?= e((string) $ex['id']) ?>"
                      data-libelle="<?= e(($types[$ex['type_examen']] ?? '') . ' — ' . $ex['patient_prenom'] . ' ' . $ex['patient_nom']) ?>"
                      data-service="<?= e((string) ($ex['service_id'] ?? '')) ?>"><?= sges_icone('calendrier', 14) ?><?= $ex['statut'] === 'planifie' ? 'Replanifier' : 'Planifier' ?></button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="modal-planifier" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <form method="post" id="form-planifier">
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title">Planifier l'examen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="text-secondary mb-3" id="modal-planifier-libelle"></p>
        <div class="row g-3">
          <div class="col-6"><label class="sges-label" for="pl-date">Date</label><input type="date" class="sges-input" id="pl-date" name="date" required></div>
          <div class="col-6"><label class="sges-label" for="pl-heure">Heure</label><input type="time" class="sges-input" id="pl-heure" name="heure" value="09:00"></div>
          <div class="col-12"><label class="sges-label" for="pl-service">Service</label>
            <select class="sges-select" id="pl-service" name="service_id">
              <option value="">- Auto (selon le type) -</option>
              <?php foreach ($services as $s): ?><option value="<?= e((string) $s['id']) ?>"><?= e($s['nom']) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="sges-btn sges-btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="sges-btn sges-btn-primary">Valider la planification</button></div>
    </form>
  </div></div>
</div>

<script>
  (function () {
    var base = <?= json_encode(url('/examens')) ?>;
    document.querySelectorAll('.js-planifier').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('form-planifier').action = base + '/' + btn.getAttribute('data-id') + '/planifier';
        document.getElementById('modal-planifier-libelle').textContent = btn.getAttribute('data-libelle') || '';
        document.getElementById('pl-service').value = btn.getAttribute('data-service') || '';
        var el = document.getElementById('modal-planifier');
        var m = window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(el) : null; if (m) { m.show(); }
      });
    });
  })();
</script>
