<?php
$resumePatient = $resume[$patient['id']];
$resumeCandidat = $resume[$candidat['id']];
$libelles = [
    'allergies' => 'Allergies',
    'antecedents' => 'Antecedents',
    'vaccinations' => 'Vaccinations',
    'documents' => 'Documents',
    'contacts' => "Contacts d'urgence",
    'assurances' => 'Assurances',
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">La fusion reassigne toutes les donnees liees (allergies, antecedents, vaccinations, documents, contacts, assurances) du dossier fusionne vers le dossier conserve, puis archive le dossier fusionne. Cette action est journalisee et ne supprime aucune donnee.</p>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-12 col-md-6">
      <div class="sges-card h-100">
        <div class="sges-card-header">Dossier A - <?= e($patient['prenom'] . ' ' . $patient['nom']) ?></div>
        <div class="sges-card-body">
          <p class="mb-1"><strong>N° Patient :</strong> <?= e($patient['numero_patient'] ?? '-') ?></p>
          <p class="mb-1"><strong>Date de naissance :</strong> <?= e($patient['date_naissance']) ?></p>
          <p class="mb-1"><strong>Telephone :</strong> <?= e($patient['telephone'] ?? '-') ?></p>
          <p class="mb-1"><strong>Email :</strong> <?= e($patient['email'] ?? '-') ?></p>
          <p class="mb-1"><strong>Adresse :</strong> <?= e($patient['adresse'] ?? '-') ?></p>
          <hr>
          <?php foreach ($libelles as $cle => $libelle): ?>
            <p class="mb-1"><?= e($libelle) ?> : <?= e((string) $resumePatient[$cle]) ?></p>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6">
      <div class="sges-card h-100">
        <div class="sges-card-header">Dossier B - <?= e($candidat['prenom'] . ' ' . $candidat['nom']) ?></div>
        <div class="sges-card-body">
          <p class="mb-1"><strong>N° Patient :</strong> <?= e($candidat['numero_patient'] ?? '-') ?></p>
          <p class="mb-1"><strong>Date de naissance :</strong> <?= e($candidat['date_naissance']) ?></p>
          <p class="mb-1"><strong>Telephone :</strong> <?= e($candidat['telephone'] ?? '-') ?></p>
          <p class="mb-1"><strong>Email :</strong> <?= e($candidat['email'] ?? '-') ?></p>
          <p class="mb-1"><strong>Adresse :</strong> <?= e($candidat['adresse'] ?? '-') ?></p>
          <hr>
          <?php foreach ($libelles as $cle => $libelle): ?>
            <p class="mb-1"><?= e($libelle) ?> : <?= e((string) $resumeCandidat[$cle]) ?></p>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/fusion/comparer/' . $candidat['id'])) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="conserver">Dossier a conserver *</label>
          <select class="sges-select" id="conserver" name="conserver" required>
            <option value="origine">Dossier A - <?= e($patient['prenom'] . ' ' . $patient['nom']) ?></option>
            <option value="candidat">Dossier B - <?= e($candidat['prenom'] . ' ' . $candidat['nom']) ?></option>
          </select>
        </div>

        <div class="col-12">
          <label class="sges-label" for="motif">Justification de la fusion *</label>
          <textarea class="sges-input" id="motif" name="motif" rows="2" required></textarea>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/fusion')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-danger">Fusionner les dossiers</button>
    </div>
  </form>
</div>
