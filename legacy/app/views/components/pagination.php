<?php
/**
 * Composant reutilisable de pagination (charte §3 : simple, numeros, page active claire).
 * Attend les variables : $page, $totalPages, et $urlPage (callable(int): string).
 * Fenetre glissante avec points de suspension pour rester lisible au-dela de 7 pages.
 */
if (($totalPages ?? 0) > 1):
    $pagesVisibles = [];
    foreach (range(1, $totalPages) as $numeroPage) {
        if ($numeroPage === 1 || $numeroPage === $totalPages || abs($numeroPage - $page) <= 1) {
            $pagesVisibles[] = $numeroPage;
        }
    }
?>
<nav class="d-flex align-items-center justify-content-between flex-wrap gap-3" aria-label="Pagination">
  <span class="sges-toolbar-compte ms-0">Page <?= e((string) $page) ?> sur <?= e((string) $totalPages) ?></span>
  <ul class="pagination mb-0">
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e($urlPage(max(1, $page - 1))) ?>" aria-label="Page precedente"><?= sges_icone('chevron-gauche', 16) ?></a>
    </li>
    <?php $precedente = 0; foreach ($pagesVisibles as $numeroPage): ?>
      <?php if ($numeroPage - $precedente > 1): ?>
        <li class="page-item disabled"><span class="page-link">…</span></li>
      <?php endif; $precedente = $numeroPage; ?>
      <li class="page-item <?= $numeroPage === $page ? 'active' : '' ?>">
        <a class="page-link" href="<?= e($urlPage($numeroPage)) ?>" <?= $numeroPage === $page ? 'aria-current="page"' : '' ?>><?= $numeroPage ?></a>
      </li>
    <?php endforeach; ?>
    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e($urlPage(min($totalPages, $page + 1))) ?>" aria-label="Page suivante"><?= sges_icone('chevron-droite', 16) ?></a>
    </li>
  </ul>
</nav>
<?php endif; ?>
