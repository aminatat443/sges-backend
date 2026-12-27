<?php
$types = [
    'consultation_generale' => 'Consultation generale',
    'consultation_specialisee' => 'Consultation specialisee',
    'teleconsultation' => 'Teleconsultation',
    'vaccination' => 'Vaccination',
    'controle' => 'Controle',
    'administratif' => 'Administratif',
    'visite_domicile' => 'Visite a domicile',
];
$valeur = static fn (string $champ): string => e($donnees[$champ] ?? '');
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">
    Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?>.
    Chaque occurrence est verifiee individuellement : une occurrence en conflit est signalee sans bloquer la creation des autres.
  </p>
    </div>
  </div>

  <?php if (!empty($conflits)): ?>
    <div class="sges-alert sges-alert-warning">
      <strong>Occurrences en conflit lors de la derniere tentative :</strong>
      <ul class="mb-0">
        <?php foreach ($conflits as $conflit): ?>
          <li><?= e($conflit['date']) ?> : <?= e($conflit['raison']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous/serie')) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="professionnel_ressource_id">Professionnel *</label>
          <select class="sges-select <?= isset($erreurs['professionnel_ressource_id']) ? 'is-invalid' : '' ?>"
                  id="professionnel_ressource_id" name="professionnel_ressource_id" required>
            <option value="">Selectionner...</option>
            <?php foreach ($professionnels as $professionnel): ?>
              <option value="<?= e((string) $professionnel['id']) ?>" <?= ($donnees['professionnel_ressource_id'] ?? '') === (string) $professionnel['id'] ? 'selected' : '' ?>>
                <?= e($professionnel['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['professionnel_ressource_id'])): ?><div class="invalid-feedback"><?= e($erreurs['professionnel_ressource_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="salle_ressource_id">Salle</label>
          <select class="sges-select <?= isset($erreurs['salle_ressource_id']) ? 'is-invalid' : '' ?>" id="salle_ressource_id" name="salle_ressource_id">
            <option value="">Aucune</option>
            <?php foreach ($salles as $salle): ?>
              <option value="<?= e((string) $salle['id']) ?>" <?= ($donnees['salle_ressource_id'] ?? '') === (string) $salle['id'] ? 'selected' : '' ?>>
                <?= e($salle['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['salle_ressource_id'])): ?><div class="invalid-feedback"><?= e($erreurs['salle_ressource_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="type_rendez_vous">Type de rendez-vous *</label>
          <select class="sges-select <?= isset($erreurs['type_rendez_vous']) ? 'is-invalid' : '' ?>" id="type_rendez_vous" name="type_rendez_vous" required>
            <?php foreach ($types as $valeurType => $libelle): ?>
              <option value="<?= e($valeurType) ?>" <?= ($donnees['type_rendez_vous'] ?? '') === $valeurType ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['type_rendez_vous'])): ?><div class="invalid-feedback"><?= e($erreurs['type_rendez_vous']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-3">
          <label class="sges-label" for="date_rdv">Premiere occurrence *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_rdv']) ? 'is-invalid' : '' ?>"
                 id="date_rdv" name="date_rdv" value="<?= $valeur('date_rdv') ?>" required>
          <?php if (isset($erreurs['date_rdv'])): ?><div class="invalid-feedback"><?= e($erreurs['date_rdv']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-2">
          <label class="sges-label" for="heure_rdv">Heure *</label>
          <input type="time" class="sges-input <?= isset($erreurs['heure_rdv']) ? 'is-invalid' : '' ?>"
                 id="heure_rdv" name="heure_rdv" value="<?= $valeur('heure_rdv') ?>" required>
          <?php if (isset($erreurs['heure_rdv'])): ?><div class="invalid-feedback"><?= e($erreurs['heure_rdv']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="duree_minutes">Duree (minutes)</label>
          <input type="number" class="sges-input <?= isset($erreurs['duree_minutes']) ? 'is-invalid' : '' ?>"
                 id="duree_minutes" name="duree_minutes" min="5" max="480" value="<?= $valeur('duree_minutes') ?>" placeholder="30">
          <?php if (isset($erreurs['duree_minutes'])): ?><div class="invalid-feedback"><?= e($erreurs['duree_minutes']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="frequence">Frequence *</label>
          <select class="sges-select <?= isset($erreurs['frequence']) ? 'is-invalid' : '' ?>" id="frequence" name="frequence" required
                  onchange="document.getElementById('bloc-intervalle').classList.toggle('d-none', this.value !== 'toutes_les_x_semaines');">
            <option value="">Selectionner...</option>
            <?php foreach ($frequences as $valeurFrequence => $libelle): ?>
              <option value="<?= e($valeurFrequence) ?>" <?= ($donnees['frequence'] ?? '') === $valeurFrequence ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['frequence'])): ?><div class="invalid-feedback"><?= e($erreurs['frequence']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-3 <?= ($donnees['frequence'] ?? '') === 'toutes_les_x_semaines' ? '' : 'd-none' ?>" id="bloc-intervalle">
          <label class="sges-label" for="intervalle_semaines">Intervalle (semaines) *</label>
          <input type="number" class="sges-input <?= isset($erreurs['intervalle_semaines']) ? 'is-invalid' : '' ?>"
                 id="intervalle_semaines" name="intervalle_semaines" min="2" max="12" value="<?= $valeur('intervalle_semaines') ?>">
          <?php if (isset($erreurs['intervalle_semaines'])): ?><div class="invalid-feedback"><?= e($erreurs['intervalle_semaines']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-5">
          <label class="sges-label">Fin de la serie *</label>
          <div class="d-flex gap-3 align-items-center flex-wrap">
            <div class="form-check">
              <input class="form-check-input" type="radio" name="fin_serie" id="fin_occurrences" value="occurrences"
                     <?= ($donnees['fin_serie'] ?? 'occurrences') === 'occurrences' ? 'checked' : '' ?>>
              <label class="form-check-label" for="fin_occurrences">Nombre d'occurrences</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="fin_serie" id="fin_date" value="date"
                     <?= ($donnees['fin_serie'] ?? '') === 'date' ? 'checked' : '' ?>>
              <label class="form-check-label" for="fin_date">Date de fin</label>
            </div>
          </div>
          <?php if (isset($erreurs['fin_serie'])): ?><div class="text-danger text-small"><?= e($erreurs['fin_serie']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-3">
          <label class="sges-label" for="nombre_occurrences">Nombre d'occurrences (2 a 52)</label>
          <input type="number" class="sges-input <?= isset($erreurs['nombre_occurrences']) ? 'is-invalid' : '' ?>"
                 id="nombre_occurrences" name="nombre_occurrences" min="2" max="52" value="<?= $valeur('nombre_occurrences') ?>">
          <?php if (isset($erreurs['nombre_occurrences'])): ?><div class="invalid-feedback"><?= e($erreurs['nombre_occurrences']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-3">
          <label class="sges-label" for="date_fin_serie">Date de fin de serie</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_fin_serie']) ? 'is-invalid' : '' ?>"
                 id="date_fin_serie" name="date_fin_serie" value="<?= $valeur('date_fin_serie') ?>">
          <?php if (isset($erreurs['date_fin_serie'])): ?><div class="invalid-feedback"><?= e($erreurs['date_fin_serie']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="adresse_visite">Adresse de la visite <span class="text-secondary">(obligatoire pour une visite a domicile)</span></label>
          <input type="text" class="sges-input <?= isset($erreurs['adresse_visite']) ? 'is-invalid' : '' ?>"
                 id="adresse_visite" name="adresse_visite" value="<?= $valeur('adresse_visite') ?>">
          <?php if (isset($erreurs['adresse_visite'])): ?><div class="invalid-feedback"><?= e($erreurs['adresse_visite']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="instructions_acces">Instructions d'acces <span class="text-secondary">(etage, code, reperes)</span></label>
          <input type="text" class="sges-input" id="instructions_acces" name="instructions_acces" value="<?= $valeur('instructions_acces') ?>">
        </div>

        <div class="col-12">
          <label class="sges-label" for="motif">Motif *</label>
          <textarea class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif" rows="2" required><?= $valeur('motif') ?></textarea>
          <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback"><?= e($erreurs['motif']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="observations">Observations</label>
          <textarea class="sges-input" id="observations" name="observations" rows="2"><?= $valeur('observations') ?></textarea>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary">Creer la serie</button>
    </div>
  </form>
</div>
