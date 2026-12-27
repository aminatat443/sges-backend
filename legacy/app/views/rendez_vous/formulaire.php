<?php
$estModification = isset($rendezVous['id']);
$patientFixe = ($patient ?? null) !== null;
$actionUrl = $estModification
    ? url('/rendez-vous/' . $rendezVous['id'])
    : ($patientFixe ? url('/patients/' . $patient['id'] . '/rendez-vous') : url('/rendez-vous/nouveau'));
$retourUrl = $estModification
    ? url('/rendez-vous/' . $rendezVous['id'])
    : ($patientFixe ? url('/patients/' . $patient['id'] . '/rendez-vous') : url('/rendez-vous'));
$valeurChamp = static fn (string $champ): string => e($rendezVous[$champ] ?? '');
// Libelle pre-rempli du combo patiente (cas re-affichage apres erreur).
$patientSelId = (string) ($rendezVous['patient_id'] ?? '');
$patientSelLabel = '';
if (!$patientFixe && $patientSelId !== '') {
    foreach (($patients ?? []) as $pp) {
        if ((string) $pp['id'] === $patientSelId) { $patientSelLabel = $pp['prenom'] . ' ' . $pp['nom']; break; }
    }
}
$heureValeur = isset($rendezVous['heure_rdv']) ? substr($rendezVous['heure_rdv'], 0, 5) : '';

$types = [
    'consultation_generale' => 'Consultation generale',
    'consultation_specialisee' => 'Consultation specialisee',
    'teleconsultation' => 'Teleconsultation',
    'vaccination' => 'Vaccination',
    'controle' => 'Controle',
    'administratif' => 'Administratif',
    'visite_domicile' => 'Visite a domicile',
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <?php if ($patientFixe): ?>
        <p class="sous-titre">Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?></p>
      <?php else: ?>
        <p class="sous-titre">Choisissez la patiente, le medecin et un creneau libre.</p>
      <?php endif; ?>
    </div>
  </div>

  <form method="post" action="<?= e($actionUrl) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <?php if (!$patientFixe): ?>
          <div class="col-12">
            <label class="sges-label" for="patient_recherche">Patiente *</label>
            <div class="sges-combo" data-combo>
              <input type="hidden" name="patient_id" value="<?= e($patientSelId) ?>">
              <input type="text" id="patient_recherche" class="sges-input sges-combo-input <?= isset($erreurs['patient_id']) ? 'is-invalid' : '' ?>" autocomplete="off"
                     placeholder="Rechercher : nom, date de naissance, numero..." value="<?= e($patientSelLabel) ?>">
              <div class="sges-combo-liste" hidden>
                <?php foreach (($patients ?? []) as $p): ?>
                  <?php $ddn = !empty($p['date_naissance']) ? date('d/m/Y', strtotime((string) $p['date_naissance'])) : ''; ?>
                  <div class="sges-combo-option" data-value="<?= e((string) $p['id']) ?>" data-label="<?= e($p['prenom'] . ' ' . $p['nom'] . ' ' . $ddn . ' (' . ($p['numero_patient'] ?? '-') . ')') ?>">
                    <?= e($p['prenom'] . ' ' . $p['nom']) ?> <span class="text-secondary text-small">(<?= e($p['numero_patient'] ?? '-') ?><?= $ddn !== '' ? ' &middot; ' . e($ddn) : '' ?>)</span>
                  </div>
                <?php endforeach; ?>
                <div class="sges-combo-vide" hidden>Aucune patiente trouvee</div>
              </div>
            </div>
            <?php if (isset($erreurs['patient_id'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['patient_id']) ?></div><?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="professionnel_ressource_id">Professionnel *</label>
          <select class="sges-select <?= isset($erreurs['professionnel_ressource_id']) ? 'is-invalid' : '' ?>"
                  id="professionnel_ressource_id" name="professionnel_ressource_id" required>
            <option value="">Selectionner...</option>
            <?php foreach ($professionnels as $professionnel): ?>
              <option value="<?= e((string) $professionnel['id']) ?>" <?= (string) ($rendezVous['professionnel_ressource_id'] ?? '') === (string) $professionnel['id'] ? 'selected' : '' ?>>
                <?= e($professionnel['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['professionnel_ressource_id'])): ?><div class="invalid-feedback"><?= e($erreurs['professionnel_ressource_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="salle_ressource_id">Salle</label>
          <select class="sges-select <?= isset($erreurs['salle_ressource_id']) ? 'is-invalid' : '' ?>"
                  id="salle_ressource_id" name="salle_ressource_id">
            <option value="">Aucune</option>
            <?php foreach ($salles as $salle): ?>
              <option value="<?= e((string) $salle['id']) ?>" <?= (string) ($rendezVous['salle_ressource_id'] ?? '') === (string) $salle['id'] ? 'selected' : '' ?>>
                <?= e($salle['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['salle_ressource_id'])): ?><div class="invalid-feedback"><?= e($erreurs['salle_ressource_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="type_rendez_vous">Type de rendez-vous *</label>
          <select class="sges-select <?= isset($erreurs['type_rendez_vous']) ? 'is-invalid' : '' ?>" id="type_rendez_vous" name="type_rendez_vous" required>
            <?php foreach ($types as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($rendezVous['type_rendez_vous'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['type_rendez_vous'])): ?><div class="invalid-feedback"><?= e($erreurs['type_rendez_vous']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-3">
          <label class="sges-label" for="date_rdv">Date *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_rdv']) ? 'is-invalid' : '' ?>"
                 id="date_rdv" name="date_rdv" value="<?= $valeurChamp('date_rdv') ?>" required>
          <?php if (isset($erreurs['date_rdv'])): ?><div class="invalid-feedback"><?= e($erreurs['date_rdv']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-2">
          <label class="sges-label" for="heure_rdv">Heure *</label>
          <input type="time" class="sges-input <?= isset($erreurs['heure_rdv']) ? 'is-invalid' : '' ?>"
                 id="heure_rdv" name="heure_rdv" value="<?= e($heureValeur) ?>" required>
          <?php if (isset($erreurs['heure_rdv'])): ?><div class="invalid-feedback"><?= e($erreurs['heure_rdv']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="duree_minutes">Duree (minutes)</label>
          <input type="number" class="sges-input <?= isset($erreurs['duree_minutes']) ? 'is-invalid' : '' ?>"
                 id="duree_minutes" name="duree_minutes" min="5" max="480" value="<?= $valeurChamp('duree_minutes') ?>" placeholder="30">
          <?php if (isset($erreurs['duree_minutes'])): ?><div class="invalid-feedback"><?= e($erreurs['duree_minutes']) ?></div><?php endif; ?>
        </div>

        <!-- Aide a la prise de RDV : disponibilite du professionnel a la date choisie (creneaux libres cliquables). -->
        <div class="col-12" id="bloc-creneaux"
             data-url-creneaux="<?= e(url('/rendez-vous/creneaux')) ?>"<?= $estModification ? ' data-exclu="' . e((string) $rendezVous['id']) . '"' : '' ?>>
          <label class="sges-label d-block mb-1">Disponibilite du professionnel</label>
          <div class="text-secondary text-small" id="creneaux-message">Choisissez un professionnel et une date pour voir ses creneaux libres.</div>
          <div class="d-flex flex-wrap gap-2 mt-2" id="creneaux-liste" role="group" aria-label="Creneaux libres"></div>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="adresse_visite">Adresse de la visite <span class="text-secondary">(obligatoire pour une visite a domicile)</span></label>
          <input type="text" class="sges-input <?= isset($erreurs['adresse_visite']) ? 'is-invalid' : '' ?>"
                 id="adresse_visite" name="adresse_visite" value="<?= $valeurChamp('adresse_visite') ?>">
          <?php if (isset($erreurs['adresse_visite'])): ?><div class="invalid-feedback"><?= e($erreurs['adresse_visite']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="instructions_acces">Instructions d'acces <span class="text-secondary">(etage, code, reperes)</span></label>
          <input type="text" class="sges-input" id="instructions_acces" name="instructions_acces" value="<?= $valeurChamp('instructions_acces') ?>">
        </div>

        <div class="col-12">
          <label class="sges-label" for="motif">Motif *</label>
          <textarea class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif" rows="2" required><?= $valeurChamp('motif') ?></textarea>
          <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback"><?= e($erreurs['motif']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="observations">Observations</label>
          <textarea class="sges-input" id="observations" name="observations" rows="2"><?= $valeurChamp('observations') ?></textarea>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e($retourUrl) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : 'Creer le rendez-vous' ?></button>
    </div>
  </form>
</div>

<script>
  // Disponibilite du professionnel : a chaque changement de professionnel ou de date, on interroge
  // le serveur pour lister les creneaux libres. Cliquer un creneau remplit le champ Heure.
  (function () {
    var bloc = document.getElementById('bloc-creneaux');
    if (!bloc) { return; }
    var selectPro = document.getElementById('professionnel_ressource_id');
    var champDate = document.getElementById('date_rdv');
    var champHeure = document.getElementById('heure_rdv');
    var liste = document.getElementById('creneaux-liste');
    var message = document.getElementById('creneaux-message');
    var urlBase = bloc.getAttribute('data-url-creneaux');
    var exclu = bloc.getAttribute('data-exclu');
    var requeteEnCours = 0;

    function vider() { liste.innerHTML = ''; }

    function afficherMessage(texte) { message.textContent = texte; message.style.display = ''; }

    function rendre(creneaux) {
      vider();
      if (!creneaux.length) {
        afficherMessage('Aucun creneau libre a cette date. Choisissez une autre date ou un autre professionnel.');
        return;
      }
      message.style.display = 'none';
      creneaux.forEach(function (heure) {
        var chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'sges-badge sges-badge-info';
        chip.style.cursor = 'pointer';
        chip.style.border = 'none';
        chip.style.font = 'inherit';
        chip.textContent = heure;
        chip.setAttribute('aria-label', 'Choisir le creneau ' + heure);
        chip.addEventListener('click', function () {
          if (champHeure) {
            champHeure.value = heure;
            champHeure.dispatchEvent(new Event('change'));
          }
          Array.prototype.forEach.call(liste.children, function (c) { c.classList.remove('sges-badge-success'); c.classList.add('sges-badge-info'); });
          chip.classList.remove('sges-badge-info');
          chip.classList.add('sges-badge-success');
        });
        liste.appendChild(chip);
      });
    }

    function charger() {
      var pro = selectPro ? selectPro.value : '';
      var date = champDate ? champDate.value : '';
      if (!pro || !date) {
        vider();
        afficherMessage('Choisissez un professionnel et une date pour voir ses creneaux libres.');
        return;
      }
      afficherMessage('Chargement des creneaux...');
      vider();
      var url = urlBase + '?ressource_id=' + encodeURIComponent(pro) + '&date=' + encodeURIComponent(date);
      if (exclu) { url += '&exclu=' + encodeURIComponent(exclu); }
      var jeton = ++requeteEnCours;
      fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (jeton === requeteEnCours) { rendre((d && d.creneaux) || []); } })
        .catch(function () { if (jeton === requeteEnCours) { afficherMessage('Impossible de charger les creneaux pour le moment.'); } });
    }

    if (selectPro) { selectPro.addEventListener('change', charger); }
    if (champDate) { champDate.addEventListener('change', charger); }
    // Chargement initial si professionnel + date deja renseignes (cas de la modification / erreur de saisie).
    charger();
  })();
</script>
