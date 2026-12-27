<?php
use App\Services\CaisseFinanceService;

$fmt = static fn (float $m): string => number_format($m, 0, ',', ' ');
$modeClasse = ['espece' => 'sges-badge-neutral', 'wave' => 'sges-badge-info', 'orange_money' => 'sges-badge-warning'];
$modeLibelle = ['espece' => 'Espèce', 'wave' => 'Wave', 'orange_money' => 'Orange Money'];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone vert"><?= sges_icone('carte', 24) ?></span>
      <div>
        <h1>Gestion financière</h1>
        <p class="sous-titre">Recettes des tickets encaissés, par mois. Sélectionnez un mois pour actualiser les chiffres.</p>
      </div>
    </div>
    <div class="actions d-flex gap-2">
      <a href="<?= e(url('/caisse/finances/export-csv?mois=' . rawurlencode($mois))) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('telecharger', 16) ?>Export CSV</a>
      <a href="<?= e(url('/caisse/finances/export-pdf?mois=' . rawurlencode($mois))) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('telecharger', 16) ?>Export PDF</a>
    </div>
  </div>

  <div class="sges-card sges-filtres mb-4" role="search">
    <div class="sges-filtres-corps">
      <div class="champ">
        <label class="sges-label" for="mois">Mois</label>
        <form method="get" action="<?= e(url('/caisse/finances')) ?>" id="form-mois">
          <select class="sges-select" id="mois" name="mois" onchange="document.getElementById('form-mois').submit();" style="min-width:200px;">
            <?php foreach ($moisDispo as $m): ?>
              <option value="<?= e($m) ?>" <?= $m === $mois ? 'selected' : '' ?>><?= e(CaisseFinanceService::libelleMois($m)) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div class="champ champ-large">
        <label class="sges-label" for="rech-fin">Recherche (temps réel)</label>
        <input type="search" class="sges-input" id="rech-fin" placeholder="Ticket, patient, mode, transaction…" autocomplete="off">
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
      <div class="sges-stat vert"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('carte', 20) ?></span><div class="chiffres"><div class="valeur"><?= e($fmt($recap['total'])) ?></div></div></div><div class="libelle">Total encaissé (FCFA)</div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="sges-stat"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('tickets', 20) ?></span><div class="chiffres"><div class="valeur"><?= e((string) $recap['nombre']) ?></div></div></div><div class="libelle">Tickets encaissés</div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="sges-stat turquoise"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('carte', 20) ?></span><div class="chiffres"><div class="valeur"><?= e($fmt($recap['parMode']['wave']['montant'] ?? 0)) ?></div></div></div><div class="libelle">Wave (FCFA)</div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="sges-stat orange"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('carte', 20) ?></span><div class="chiffres"><div class="valeur"><?= e($fmt($recap['parMode']['orange_money']['montant'] ?? 0)) ?></div></div></div><div class="libelle">Orange Money (FCFA)</div></div>
    </div>
  </div>

  <div class="sges-card mb-4">
    <div class="sges-card-header">Répartition par mode de paiement — <?= e(CaisseFinanceService::libelleMois($mois)) ?></div>
    <div class="table-responsive">
      <table class="sges-table">
        <thead><tr><th>Mode</th><th class="text-end">Tickets</th><th class="text-end">Montant</th><th class="text-end">Part</th></tr></thead>
        <tbody>
          <?php foreach ($recap['parMode'] as $cle => $m): ?>
            <?php $part = $recap['total'] > 0 ? round($m['montant'] / $recap['total'] * 100) : 0; ?>
            <tr>
              <td><span class="sges-badge <?= e($modeClasse[$cle] ?? 'sges-badge-neutral') ?>"><?= e($m['libelle']) ?></span></td>
              <td class="text-end"><?= e((string) $m['nombre']) ?></td>
              <td class="text-end" style="font-variant-numeric:tabular-nums;font-weight:600;"><?= e($fmt($m['montant'])) ?> FCFA</td>
              <td class="text-end"><?= e((string) $part) ?> %</td>
            </tr>
          <?php endforeach; ?>
          <tr style="border-top:2px solid var(--sges-border,#E2E8F0);">
            <td><strong>Total</strong></td>
            <td class="text-end"><strong><?= e((string) $recap['nombre']) ?></strong></td>
            <td class="text-end" style="font-variant-numeric:tabular-nums;"><strong><?= e($fmt($recap['total'])) ?> FCFA</strong></td>
            <td class="text-end"><strong>100 %</strong></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-header">Détail des encaissements</div>
    <div class="table-responsive">
      <table class="sges-table" id="tbl-fin">
        <thead><tr><th>Date</th><th>Ticket</th><th>Patient</th><th>Mode</th><th>Transaction</th><th>Canal</th><th class="text-end">Montant</th></tr></thead>
        <tbody>
          <?php if (($lignes ?? []) === []): ?>
            <tr><td colspan="7"><div class="sges-vide"><?= sges_icone('carte', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun encaissement</h4><p class="mb-0">Aucun ticket encaissé pour ce mois.</p></div></td></tr>
          <?php endif; ?>
          <?php foreach ($lignes as $l): ?>
            <tr>
              <td style="font-variant-numeric:tabular-nums;"><?= e(date('d/m/Y H:i', strtotime((string) $l['created_at']))) ?></td>
              <td style="font-variant-numeric:tabular-nums;"><?= e($l['numero_ticket']) ?></td>
              <td><?= e(trim(($l['patient_prenom'] ?? '') . ' ' . ($l['patient_nom'] ?? ''))) ?><br><span class="text-secondary text-small"><?= e($l['numero_patient'] ?? '-') ?></span></td>
              <td><span class="sges-badge <?= e($modeClasse[$l['mode_paiement']] ?? 'sges-badge-neutral') ?>"><?= e($modeLibelle[$l['mode_paiement']] ?? $l['mode_paiement']) ?></span></td>
              <td><?= $l['numero_transaction'] ? e($l['numero_transaction']) : '<span class="text-secondary">—</span>' ?></td>
              <td><span class="sges-badge <?= ($l['canal'] ?? 'en_ligne') === 'sur_place' ? 'sges-badge-neutral' : 'sges-badge-info' ?>"><?= ($l['canal'] ?? 'en_ligne') === 'sur_place' ? 'Guichet' : 'En ligne' ?></span></td>
              <td class="text-end" style="font-variant-numeric:tabular-nums;font-weight:600;"><?= e($fmt((float) $l['montant'])) ?> FCFA</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  var i = document.getElementById('rech-fin'), t = document.getElementById('tbl-fin');
  if (!i || !t) { return; }
  i.addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    t.querySelectorAll('tbody tr').forEach(function (tr) {
      if (tr.querySelector('.sges-vide')) { return; }
      tr.style.display = (q === '' || tr.textContent.toLowerCase().indexOf(q) !== -1) ? '' : 'none';
    });
  });
})();
</script>
