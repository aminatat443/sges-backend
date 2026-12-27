<?php
$estWave = $mode === 'wave';
$logo = asset('images/' . ($estWave ? 'wave.png' : 'orange-money.png'));
$nomFournisseur = $estWave ? 'Wave' : 'Orange Money';
$c1 = $estWave ? '#1DC1D6' : '#FF7900';
$c2 = $estWave ? '#0FA6BA' : '#E86E00';
$montantFmt = number_format((float) $montant, 0, ',', ' ');
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titre ?? 'Paiement') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', system-ui, sans-serif; min-height: 100vh; display: grid; place-items: center;
      background: linear-gradient(160deg, <?= $c1 ?>, <?= $c2 ?>); padding: 20px; color: #0F172A; }
    .pay { width: 100%; max-width: 400px; background: #fff; border-radius: 26px; overflow: hidden;
      box-shadow: 0 30px 70px -20px rgba(0,0,0,.4); animation: monte .3s cubic-bezier(.2,.8,.2,1); }
    @keyframes monte { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }
    .pay-tete { background: linear-gradient(135deg, <?= $c1 ?>, <?= $c2 ?>); color: #fff; padding: 26px 24px 30px; text-align: center; }
    .pay-tete img { height: 54px; width: auto; max-width: 150px; object-fit: contain; border-radius: 15px; background: rgba(255,255,255,.18); padding: 6px 10px; }
    .pay-tete .f { margin-top: 12px; font-weight: 800; font-size: 20px; letter-spacing: -.01em; }
    .pay-tete .s { opacity: .9; font-size: 13px; margin-top: 2px; }
    .pay-corps { padding: 24px; }
    .pay-marchand { text-align: center; color: #64748B; font-size: 13.5px; }
    .pay-marchand strong { color: #0F172A; }
    .pay-montant { text-align: center; font-size: 40px; font-weight: 800; letter-spacing: -1.5px; margin: 6px 0 2px; }
    .pay-montant small { font-size: 16px; font-weight: 600; color: #64748B; }
    .pay-detail { text-align: center; color: #64748B; font-size: 13.5px; margin-bottom: 20px; }
    .pay-ligne { display: flex; justify-content: space-between; font-size: 14px; padding: 11px 0; border-top: 1px solid #E2E8F0; }
    .pay-ligne span { color: #64748B; }
    .pay-ligne strong { color: #0F172A; }
    .pay-btn { width: 100%; border: 0; margin-top: 20px; padding: 15px; border-radius: 999px; cursor: pointer;
      background: linear-gradient(135deg, <?= $c1 ?>, <?= $c2 ?>); color: #fff; font-weight: 700; font-size: 16px;
      font-family: inherit; box-shadow: 0 12px 24px -8px <?= $c1 ?>; transition: transform .15s ease; }
    .pay-btn:hover { transform: translateY(-2px); }
    .pay-annuler { display: block; text-align: center; margin-top: 14px; color: #64748B; text-decoration: none; font-size: 14px; font-weight: 500; }
    .pay-annuler:hover { color: #0F172A; }
    .pay-sim { text-align: center; font-size: 11.5px; color: #94A3B8; margin-top: 16px; }
    .pay-sim b { color: #64748B; }
  </style>
</head>
<body>
  <div class="pay">
    <div class="pay-tete">
      <img src="<?= e($logo) ?>" alt="<?= e($nomFournisseur) ?>">
      <div class="f"><?= e($nomFournisseur) ?></div>
      <div class="s">Paiement sécurisé</div>
    </div>
    <div class="pay-corps">
      <div class="pay-marchand">Paiement à <strong><?= e($marchand) ?></strong></div>
      <div class="pay-montant"><?= e($montantFmt) ?> <small>FCFA</small></div>
      <div class="pay-detail"><?= e($motif) ?></div>

      <div class="pay-ligne"><span>Objet</span><strong><?= e($motif) ?></strong></div>
      <?php if (!empty($detail)): ?><div class="pay-ligne"><span>Détail</span><strong style="text-align:right;max-width:60%;"><?= e($detail) ?></strong></div><?php endif; ?>
      <div class="pay-ligne"><span>Moyen</span><strong><?= e($nomFournisseur) ?></strong></div>

      <form method="post" action="<?= e($actionUrl) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="mode" value="<?= e($mode) ?>">
        <?php foreach (($champs ?? []) as $nomChamp => $valChamp): ?><input type="hidden" name="<?= e($nomChamp) ?>" value="<?= e($valChamp) ?>"><?php endforeach; ?>
        <button type="submit" class="pay-btn">Payer <?= e($montantFmt) ?> FCFA</button>
      </form>
      <a href="<?= e($annulUrl) ?>" class="pay-annuler">Annuler le paiement</a>

      <div class="pay-sim"><b>Démonstration</b> — écran de paiement simulé. Branchable sur l'API <?= e($nomFournisseur) ?> réelle.</div>
    </div>
  </div>
</body>
</html>
