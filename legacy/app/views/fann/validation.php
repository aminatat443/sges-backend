<?php
$badgeValidation = [
    'brouillon_interne' => ['Brouillon interne', 'sges-badge-neutral'],
    'soins_executes' => ['Soins executes - en attente de visa', 'sges-badge-warning'],
    'valide_par_specialiste' => ['Vise specialiste', 'sges-badge-success'],
    'valide_par_chirurgien' => ['Vise chirurgien', 'sges-badge-success'],
];
$badgeDpu = [
    'pending' => ['DPU : en attente', 'sges-badge-warning'],
    'synchronized' => ['DPU : synchronise', 'sges-badge-success'],
    'error' => ['DPU : erreur', 'sges-badge-danger'],
];
// La section "Planning operatoire" a ete retiree de la Validation DPU (17/07/2026).
$sections = [
    ['Consultations', $consultations, 'consultation', (bool) $peutSignerConsultation],
];
?>
<style>
  #tableau-dpu-consultation td, #tableau-dpu-consultation th { padding-top: 16px; padding-bottom: 16px; }
</style>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('bouclier', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Chaine de commandement : les soins sont executes localement, mais seul le visa du specialiste / chirurgien declenche l'envoi au DPU national (SENUM SA).</p>
    </div>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <div class="sges-alert <?= $flash['ok'] ? 'sges-alert-success' : 'sges-alert-danger' ?> mb-4">
    <?= e($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="sges-card mb-4">
  <div class="sges-card-header">Parcours de la patiente</div>
  <div class="sges-card-body">
    <?php $etapeCourante = 5; $verrouille = false; include __DIR__ . '/../components/fann-workflow.php'; ?>
  </div>
</div>

<?php foreach ($sections as [$titreSection, $ressources, $type, $peutSigner]): ?>
  <?php $idTable = 'tableau-dpu-' . $type; ?>
  <div class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps" data-dpu-filtres data-cible="#<?= e($idTable) ?>">
      <div class="champ champ-large">
        <label class="sges-label" for="rech-<?= e($type) ?>">Recherche (temps reel)</label>
        <input type="search" class="sges-input" id="rech-<?= e($type) ?>" placeholder="Patiente, praticien, objet..." data-dpu-recherche autocomplete="off">
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-validation-<?= e($type) ?>">Statut de validation</label>
        <select class="sges-select" id="filtre-validation-<?= e($type) ?>" data-dpu-validation>
          <option value="">Tous</option>
          <?php foreach ($badgeValidation as $vVal => [$vLib]): ?><option value="<?= e($vVal) ?>"><?= e($vLib) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-dpu-<?= e($type) ?>">Etat DPU</label>
        <select class="sges-select" id="filtre-dpu-<?= e($type) ?>" data-dpu-etat>
          <option value="">Tous</option>
          <?php foreach ($badgeDpu as $dVal => [$dLib]): ?><option value="<?= e($dVal) ?>"><?= e($dLib) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>
  <div class="sges-card mb-4">
    <div class="sges-card-header"><?= e($titreSection) ?></div>
    <div class="table-responsive">
      <table class="sges-table table-hover" id="<?= e($idTable) ?>" data-no-filtre>
        <thead>
          <tr><th>Patiente</th><th>Praticien</th><th>Objet</th><th>Validation</th><th>Etat DPU</th><th class="text-end">Action</th></tr>
        </thead>
        <tbody>
          <?php if ($ressources === []): ?>
            <tr><td colspan="6"><div class="sges-vide"><?= sges_icone('presse-papiers', 30) ?><p class="mb-0 mt-2">Aucun dossier.</p></div></td></tr>
          <?php endif; ?>
          <?php foreach ($ressources as $r): ?>
            <?php
            [$libVal, $clsVal] = $badgeValidation[$r['statut_validation']] ?? ['-', 'sges-badge-neutral'];
            [$libDpu, $clsDpu] = $badgeDpu[$r['dpu_status']] ?? ['-', 'sges-badge-neutral'];
            $signable = $r['statut_validation'] === 'soins_executes';
            $verrouilleLigne = in_array($r['statut_validation'], ['valide_par_specialiste', 'valide_par_chirurgien'], true);
            ?>
            <tr data-validation="<?= e((string) $r['statut_validation']) ?>" data-dpu="<?= e((string) $r['dpu_status']) ?>">
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($r['patient_prenom'], 0, 1) . mb_substr($r['patient_nom'], 0, 1))) ?></span>
                  <div>
                    <div class="nom"><?= e($r['patient_prenom'] . ' ' . $r['patient_nom']) ?></div>
                    <div class="secondaire"><?= e($r['numero_patient'] ?? '-') ?> &middot; <?= e($r['id_national_sante'] ?? 'sans ID national') ?></div>
                  </div>
                </div>
              </td>
              <td><?= $r['praticien_nom'] ? e($r['praticien_prenom'] . ' ' . $r['praticien_nom']) : '<span class="text-secondary">-</span>' ?></td>
              <td><?= e($r['libelle'] ?? '-') ?></td>
              <td><span class="sges-badge <?= e($clsVal) ?>"><?= e($libVal) ?></span></td>
              <td><span class="sges-badge <?= e($clsDpu) ?>"><?= e($libDpu) ?></span></td>
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-2 justify-content-end flex-wrap">
                  <?php if ($type === 'consultation'): ?>
                    <a href="<?= e(url('/consultations/' . $r['id'])) ?>" class="sges-btn-icone primaire" title="Voir le detail du brouillon (interne / infirmier) : modifier, cloturer, signer"><?= sges_icone('oeil') ?></a>
                  <?php endif; ?>
                  <?php if ($verrouilleLigne): ?>
                    <span class="sges-officiel-cadenas">🔒 Signe (lecture seule)</span>
                  <?php elseif ($signable && $peutSigner): ?>
                    <form method="post" action="<?= e(url('/fann/signer')) ?>" class="m-0 d-inline"
                          onsubmit="return confirm('Cloturer, signer et transmettre ce dossier au DPU national ? Cette action verrouille le dossier en lecture seule.');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="type" value="<?= e($type) ?>">
                      <input type="hidden" name="id" value="<?= e((string) $r['id']) ?>">
                      <button type="submit" class="sges-btn sges-btn-sm sges-btn-primary"><?= sges_icone('bouclier', 15) ?>Cloturer &amp; signer</button>
                    </form>
                  <?php else: ?>
                    <span class="text-secondary text-small"><?= $signable ? 'Reserve au specialiste/chirurgien' : 'Non eligible' ?></span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<script>
  // Filtre combine (recherche texte + statut de validation + etat DPU) sur la meme ligne.
  document.querySelectorAll('[data-dpu-filtres]').forEach(function (bloc) {
    var table = document.querySelector(bloc.getAttribute('data-cible'));
    if (!table) { return; }
    var corps = table.querySelector('tbody');
    var recherche = bloc.querySelector('[data-dpu-recherche]');
    var selVal = bloc.querySelector('[data-dpu-validation]');
    var selDpu = bloc.querySelector('[data-dpu-etat]');
    var normaliser = function (t) { return (t || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    var filtrer = function () {
      var q = normaliser(recherche.value.trim());
      var fv = selVal.value, fd = selDpu.value;
      corps.querySelectorAll('tr').forEach(function (tr) {
        if (!tr.hasAttribute('data-validation')) { return; }
        var okTexte = q === '' || normaliser(tr.textContent).indexOf(q) !== -1;
        var okVal = fv === '' || tr.getAttribute('data-validation') === fv;
        var okDpu = fd === '' || tr.getAttribute('data-dpu') === fd;
        tr.style.display = (okTexte && okVal && okDpu) ? '' : 'none';
      });
    };
    recherche.addEventListener('input', filtrer);
    selVal.addEventListener('change', filtrer);
    selDpu.addEventListener('change', filtrer);
  });
</script>
