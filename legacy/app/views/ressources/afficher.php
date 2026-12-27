<?php
$recurrentes = array_filter($disponibilites, static fn (array $d): bool => $d['type'] === 'recurrente');
$exceptions = array_filter($disponibilites, static fn (array $d): bool => $d['type'] === 'exception');

$parJour = [];
foreach ($recurrentes as $d) {
    $parJour[(int) $d['jour_semaine']][] = $d;
}
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/agenda/ressources')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Ressources</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Disponibilites recurrentes, exceptions et indisponibilites de la ressource.</p>
    </div>
    <div class="actions">
      <?php if ($peutExporterIcs): ?>
        <a href="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/exporter-ics')) ?>" class="sges-btn sges-btn-secondary"
           title="Fichier .ics importable dans Google/Outlook/Apple Calendar - creneaux 'Occupe' uniquement, aucune donnee medicale">
          <?= sges_icone('telecharger', 16) ?>Exporter le planning (.ics)
        </a>
      <?php endif; ?>
    </div>
  </div>

  <div class="sges-card mb-3">
    <div class="sges-card-header">Disponibilites recurrentes (vue semaine)</div>
    <div class="sges-card-body">
      <div class="table-responsive">
        <table class="sges-table sges-no-stack table-bordered mb-0">
          <thead>
            <tr>
              <?php foreach ($jours as $numero => $libelle): ?>
                <th><?= e($libelle) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <tr>
              <?php foreach ($jours as $numero => $libelle): ?>
                <td class="align-top">
                  <?php foreach ($parJour[$numero] ?? [] as $creneau): ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span class="sges-badge sges-badge-success"><?= e(substr($creneau['heure_debut'], 0, 5)) ?> - <?= e(substr($creneau['heure_fin'], 0, 5)) ?></span>
                      <?php if ($peutGerer): ?>
                        <form method="post" action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/disponibilites/' . $creneau['id'] . '/supprimer')) ?>" class="m-0">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Supprimer">&times;</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="sges-card mb-3">
    <div class="sges-card-header">Exceptions ponctuelles</div>
    <div class="sges-card-body">
      <?php if ($exceptions === []): ?>
        <p class="text-secondary mb-0">Aucune exception enregistree.</p>
      <?php else: ?>
        <?php foreach ($exceptions as $exception): ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span><?= e($exception['date']) ?> : <?= e(substr($exception['heure_debut'], 0, 5)) ?> - <?= e(substr($exception['heure_fin'], 0, 5)) ?></span>
            <?php if ($peutGerer): ?>
              <form method="post" action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/disponibilites/' . $exception['id'] . '/supprimer')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="sges-btn sges-btn-sm sges-btn-danger">Supprimer</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="sges-card mb-3">
    <div class="sges-card-header">Indisponibilites (conges, absences, maintenance...)</div>
    <div class="sges-card-body">
      <?php if ($indisponibilites === []): ?>
        <p class="text-secondary mb-0">Aucune indisponibilite declaree.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="sges-table table-hover">
            <thead>
              <tr>
                <th>Du</th>
                <th>Au</th>
                <th>Motif</th>
                <th>Commentaire</th>
                <?php if ($peutGererIndisponibilites): ?><th class="text-end">Action</th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($indisponibilites as $indisponibilite): ?>
                <tr>
                  <td><?= e($indisponibilite['date_debut']) ?></td>
                  <td><?= e($indisponibilite['date_fin']) ?></td>
                  <td><?= e($motifsIndisponibilite[$indisponibilite['motif']] ?? $indisponibilite['motif']) ?></td>
                  <td><?= e($indisponibilite['commentaire'] ?? '-') ?></td>
                  <?php if ($peutGererIndisponibilites): ?>
                    <td class="text-end">
                      <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                              data-action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/indisponibilites/' . $indisponibilite['id'] . '/lever')) ?>"
                              data-message="Lever cette indisponibilite ? Les reservations redeviendront possibles sur cette periode.">
                        Lever
                      </button>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($peutGererIndisponibilites): ?>
    <div class="sges-card mb-3">
      <div class="sges-card-header">Declarer une indisponibilite</div>
      <form method="post" action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/indisponibilites')) ?>">
        <div class="sges-card-body">
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-12 col-md-3">
              <label class="sges-label" for="indispo_date_debut">Du *</label>
              <input type="datetime-local" class="sges-input <?= isset($erreursIndisponibilite['date_debut']) ? 'is-invalid' : '' ?>" id="indispo_date_debut" name="date_debut" value="<?= e($_POST['date_debut'] ?? '') ?>" required>
              <?php if (isset($erreursIndisponibilite['date_debut'])): ?><div class="invalid-feedback"><?= e($erreursIndisponibilite['date_debut']) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-md-3">
              <label class="sges-label" for="indispo_date_fin">Au *</label>
              <input type="datetime-local" class="sges-input <?= isset($erreursIndisponibilite['date_fin']) ? 'is-invalid' : '' ?>" id="indispo_date_fin" name="date_fin" value="<?= e($_POST['date_fin'] ?? '') ?>" required>
              <?php if (isset($erreursIndisponibilite['date_fin'])): ?><div class="invalid-feedback"><?= e($erreursIndisponibilite['date_fin']) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-md-3">
              <label class="sges-label" for="indispo_motif">Motif *</label>
              <select class="sges-select <?= isset($erreursIndisponibilite['motif']) ? 'is-invalid' : '' ?>" id="indispo_motif" name="motif" required>
                <option value="">Selectionner...</option>
                <?php foreach ($motifsIndisponibilite as $valeur => $libelle): ?>
                  <option value="<?= e($valeur) ?>" <?= ($_POST['motif'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($erreursIndisponibilite['motif'])): ?><div class="invalid-feedback"><?= e($erreursIndisponibilite['motif']) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-md-3">
              <label class="sges-label" for="indispo_commentaire">Commentaire</label>
              <input type="text" class="sges-input" id="indispo_commentaire" name="commentaire" value="<?= e($_POST['commentaire'] ?? '') ?>">
            </div>
          </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
          <button type="submit" class="sges-btn sges-btn-primary">Declarer</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <?php if ($peutGerer): ?>
    <div class="sges-card">
      <div class="sges-card-header">Ajouter une disponibilite</div>
      <form method="post" action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/disponibilites')) ?>">
        <div class="sges-card-body">
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-12 col-md-3">
              <label class="sges-label" for="type">Type *</label>
              <select class="sges-select <?= isset($erreurs['type']) ? 'is-invalid' : '' ?>" id="type" name="type" required
                      onchange="document.getElementById('bloc-jour').classList.toggle('d-none', this.value !== 'recurrente'); document.getElementById('bloc-date').classList.toggle('d-none', this.value !== 'exception');">
                <option value="recurrente">Recurrente (chaque semaine)</option>
                <option value="exception">Exception (date precise)</option>
              </select>
              <?php if (isset($erreurs['type'])): ?><div class="invalid-feedback"><?= e($erreurs['type']) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-md-3" id="bloc-jour">
              <label class="sges-label" for="jour_semaine">Jour *</label>
              <select class="sges-select <?= isset($erreurs['jour_semaine']) ? 'is-invalid' : '' ?>" id="jour_semaine" name="jour_semaine">
                <?php foreach ($jours as $numero => $libelle): ?>
                  <option value="<?= e((string) $numero) ?>"><?= e($libelle) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($erreurs['jour_semaine'])): ?><div class="invalid-feedback"><?= e($erreurs['jour_semaine']) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-md-3 d-none" id="bloc-date">
              <label class="sges-label" for="date">Date *</label>
              <input type="date" class="sges-input <?= isset($erreurs['date']) ? 'is-invalid' : '' ?>" id="date" name="date">
              <?php if (isset($erreurs['date'])): ?><div class="invalid-feedback"><?= e($erreurs['date']) ?></div><?php endif; ?>
            </div>
            <div class="col-6 col-md-2">
              <label class="sges-label" for="heure_debut">De *</label>
              <input type="time" class="sges-input <?= isset($erreurs['heure_debut']) ? 'is-invalid' : '' ?>" id="heure_debut" name="heure_debut" required>
              <?php if (isset($erreurs['heure_debut'])): ?><div class="invalid-feedback"><?= e($erreurs['heure_debut']) ?></div><?php endif; ?>
            </div>
            <div class="col-6 col-md-2">
              <label class="sges-label" for="heure_fin">A *</label>
              <input type="time" class="sges-input <?= isset($erreurs['heure_fin']) ? 'is-invalid' : '' ?>" id="heure_fin" name="heure_fin" required>
              <?php if (isset($erreurs['heure_fin'])): ?><div class="invalid-feedback"><?= e($erreurs['heure_fin']) ?></div><?php endif; ?>
            </div>
          </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
          <button type="submit" class="sges-btn sges-btn-primary">Ajouter</button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
