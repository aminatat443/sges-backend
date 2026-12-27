<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><a href="<?= e(url('/patients/' . $patient['id'] . '/contacts-urgence/creer')) ?>" class="sges-btn sges-btn-primary">Nouveau contact</a></div>
  </div>

  <?php if ($manqueRepresentantLegal): ?>
    <div class="sges-alert sges-alert-warning" role="alert">
      Patient mineur : aucun representant legal (pere, mere ou tuteur) n'est enregistre parmi les contacts d'urgence.
    </div>
  <?php endif; ?>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Lien</th>
            <th>Telephone</th>
            <th>Email</th>
            <th>Priorite</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($contacts === []): ?>
            <tr>
              <td colspan="7"><div class="sges-vide">Aucun contact d'urgence enregistre.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($contacts as $contact): ?>
            <tr>
              <td><?= e($contact['prenom'] . ' ' . $contact['nom']) ?></td>
              <td><?= e(ucfirst($contact['lien_parente'])) ?></td>
              <td><?= e($contact['telephone_principal']) ?></td>
              <td><?= e($contact['email'] ?? '-') ?></td>
              <td><span class="badge text-bg-<?= $contact['priorite'] === 1 ? 'primary' : 'secondary' ?>"><?= $contact['priorite'] === 1 ? 'Principal' : 'Secondaire' ?></span></td>
              <td><span class="badge text-bg-<?= $contact['statut'] === 'actif' ? 'success' : 'secondary' ?>"><?= e($contact['statut']) ?></span></td>
              <td><div class="sges-actions-ligne">
                <?php if ($contact['statut'] !== 'archive'): ?>
                  <a href="<?= e(url('/patients/' . $patient['id'] . '/contacts-urgence/' . $contact['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/patients/' . $patient['id'] . '/contacts-urgence/' . $contact['id'] . '/archiver')) ?>"
                          data-message="Archiver ce contact d'urgence ?">
                    Archiver
                  </button>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
