<?php
$libellesStatut = ['en_cours' => 'warning', 'cloturee' => 'success'];

$urlPage = function (int $numeroPage) use ($recherche, $filtres): string {
    $params = array_filter([
        'page' => $numeroPage,
        'q' => $recherche,
        'statut' => $filtres['statut'] ?? null,
        'date' => $filtres['date'] ?? null,
    ], static fn ($valeur) => $valeur !== null && $valeur !== '');

    return url('/consultations') . '?' . http_build_query($params);
};
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone violet"><?= sges_icone('stethoscope', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre"><?= ($cantonne ?? false) ? 'Vos consultations. Une consultation se demarre depuis un rendez-vous ou depuis le dossier du patient.' : 'Consultations de votre etablissement. Une consultation se demarre depuis un rendez-vous ou depuis le dossier du patient.' ?></p>
      </div>
    </div>
    <?php
    // "Nouvelle consultation" est reserve au secretariat medical (creation d'une consultation,
    // eventuellement pour un nouveau patient sans dossier). Les medecins demarrent une consultation
    // depuis un rendez-vous ou le dossier du patient : le bouton est masque pour eux.
    if (in_array($_SESSION['role'] ?? '', ['secretaire', 'agent_accueil'], true)
        && \App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'consultations', 'create')): ?>
      <div class="actions">
        <a href="<?= e(url('/consultations/nouvelle')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvelle consultation</a>
      </div>
    <?php endif; ?>
  </div>

  <?php if (($_GET['ok'] ?? null) === 'statut'): ?>
    <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> Statut de la consultation mis a jour.</div>
  <?php endif; ?>
  <?php if (($statutErreur ?? null) === 'cloture_incomplete'): ?>
    <div class="sges-alert sges-alert-danger"><?= sges_icone('alerte', 16) ?> Cette consultation ne peut pas etre cloturee directement : un diagnostic principal est requis. Ouvrez-la pour le completer.</div>
  <?php endif; ?>

  <form method="get" action="<?= e(url('/consultations')) ?>" class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps">
      <div class="champ champ-large">
        <label class="sges-label" for="filtre-q">Recherche</label>
        <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche ?? '') ?>"
               placeholder="Patient, numero patient...">
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-statut">Statut</label>
        <select class="sges-select" id="filtre-statut" name="statut">
          <option value="">Tous les statuts</option>
          <?php foreach (['en_cours' => 'En cours', 'cloturee' => 'Cloturee'] as $statut => $libelleStatut): ?>
            <option value="<?= e($statut) ?>" <?= ($filtres['statut'] ?? '') === $statut ? 'selected' : '' ?>><?= e($libelleStatut) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-date">Date</label>
        <input type="date" class="sges-input" id="filtre-date" name="date" value="<?= e($filtres['date'] ?? '') ?>">
      </div>
      <div class="boutons">
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
        <a href="<?= e(url('/consultations')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
      </div>
    </div>
  </form>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover" data-no-filtre>
        <thead>
          <tr>
            <th>Date</th>
            <th>Patient</th>
            <th>Professionnel</th>
            <th>Motif</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($consultations === []): ?>
            <tr>
              <td colspan="6"><div class="sges-vide">Aucune consultation.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($consultations as $consultation): ?>
            <tr>
              <td><?= e($consultation['date_consultation']) ?> <?= e(substr($consultation['heure_debut'], 11, 5)) ?></td>
              <td><?= e($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']) ?> (<?= e($consultation['numero_patient'] ?? '-') ?>)</td>
              <td><?= e($consultation['professionnel_prenom'] . ' ' . $consultation['professionnel_nom']) ?></td>
              <td><?= e(mb_strimwidth($consultation['motif'], 0, 60, '...')) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$consultation['statut']] ?? 'secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $consultation['statut']))) ?></span></td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <?php if ($peutChangerStatut ?? false): ?>
                    <div class="dropdown">
                      <button type="button" class="sges-btn sges-btn-sm sges-btn-doux dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <?= sges_icone('crayon', 14) ?>Statut
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <?php foreach (['en_cours' => 'En cours', 'cloturee' => 'Cloturee'] as $valeurStatut => $libelleStatut): ?>
                          <li>
                            <form method="post" action="<?= e(url('/consultations/' . $consultation['id'] . '/statut')) ?>" class="m-0">
                              <?= csrf_field() ?>
                              <input type="hidden" name="statut" value="<?= e($valeurStatut) ?>">
                              <button type="submit" class="dropdown-item <?= $consultation['statut'] === $valeurStatut ? 'active' : '' ?>" <?= $consultation['statut'] === $valeurStatut ? 'disabled' : '' ?>>
                                <?= e($libelleStatut) ?>
                              </button>
                            </form>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                  <?php endif; ?>
                  <a href="<?= e(url('/consultations/' . $consultation['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                </div>
              </td>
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
