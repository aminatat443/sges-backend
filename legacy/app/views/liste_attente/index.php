<?php
$libellesStatut = [
    'en_attente' => 'secondary',
    'propose' => 'warning',
    'satisfait' => 'success',
    'expire' => 'danger',
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone orange"><?= sges_icone('liste', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre"><?= ($cantonne ?? false) ? 'Patients en attente d\'un creneau avec vous. Proposez un rendez-vous des qu\'une place se libere.' : 'Patients en attente d\'un creneau. Proposez un rendez-vous des qu\'une place se libere.' ?></p>
      </div>
    </div>
  </div>

  <?php $ongletActif = 'liste_attente'; include __DIR__ . '/../components/onglets-rdv.php'; ?>

  <form method="get" action="<?= e(url('/liste-attente')) ?>" class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps">
      <div class="champ">
        <label class="sges-label" for="filtre-statut">Statut</label>
        <select class="sges-select" id="filtre-statut" name="statut">
          <option value="">Tous les statuts</option>
          <?php foreach (['en_attente' => 'En attente', 'propose' => 'Propose', 'satisfait' => 'Satisfait', 'expire' => 'Expire'] as $statut => $libelleStatut): ?>
            <option value="<?= e($statut) ?>" <?= ($filtres['statut'] ?? '') === $statut ? 'selected' : '' ?>><?= e($libelleStatut) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-priorite">Priorite</label>
        <select class="sges-select" id="filtre-priorite" name="priorite">
          <option value="">Toutes les priorites</option>
          <option value="normale" <?= ($filtres['priorite'] ?? '') === 'normale' ? 'selected' : '' ?>>Normale</option>
          <option value="urgente" <?= ($filtres['priorite'] ?? '') === 'urgente' ? 'selected' : '' ?>>Urgente</option>
        </select>
      </div>
      <div class="boutons">
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
        <a href="<?= e(url('/liste-attente')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
      </div>
    </div>
  </form>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Patient</th>
            <th>Professionnel</th>
            <th>Specialite</th>
            <th>Priorite</th>
            <th>Inscrit le</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($inscriptions === []): ?>
            <tr>
              <td colspan="7"><div class="sges-vide">Aucune inscription en liste d'attente.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($inscriptions as $inscription): ?>
            <tr>
              <td><?= e($inscription['patient_prenom'] . ' ' . $inscription['patient_nom']) ?></td>
              <td><?= e($inscription['professionnel_nom'] ?? 'Indifferent') ?></td>
              <td><?= e($inscription['specialite'] ?? '-') ?></td>
              <td><span class="badge text-bg-<?= $inscription['priorite'] === 'urgente' ? 'danger' : 'secondary' ?>"><?= e(ucfirst($inscription['priorite'])) ?></span></td>
              <td><?= e($inscription['date_inscription']) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$inscription['statut']] ?? 'secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $inscription['statut']))) ?></span></td>
              <td><div class="sges-actions-ligne">
                <?php if ($peutProposer && $inscription['statut'] === 'en_attente'): ?>
                  <form method="post" action="<?= e(url('/liste-attente/' . $inscription['id'] . '/proposer')) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="sges-btn sges-btn-sm sges-btn-primary">Proposer</button>
                  </form>
                <?php endif; ?>
                <?php if ($peutSatisfaire && $inscription['statut'] === 'propose'): ?>
                  <form method="post" action="<?= e(url('/liste-attente/' . $inscription['id'] . '/satisfaire')) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="sges-btn sges-btn-sm sges-btn-secondary">Satisfait</button>
                  </form>
                <?php endif; ?>
                <?php if ($peutRefuser && $inscription['statut'] === 'propose'): ?>
                  <form method="post" action="<?= e(url('/liste-attente/' . $inscription['id'] . '/refuser')) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="sges-btn sges-btn-sm sges-btn-secondary">Refuse (reste inscrit)</button>
                  </form>
                <?php endif; ?>
                <?php if ($peutExpirer && in_array($inscription['statut'], ['en_attente', 'propose'], true)): ?>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/liste-attente/' . $inscription['id'] . '/expirer')) ?>"
                          data-message="Retirer cette inscription de la liste d'attente ?">
                    Retirer
                  </button>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-4">
    <?php include __DIR__ . '/../components/pagination.php'; ?>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
