<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require_client();
require __DIR__ . '/../includes/layout.php';

$user = current_user();
$clientId = (int)$user['id'];

// Marrja e pagesave te klientit aktual
$stmt = $db->prepare("
    SELECT
        p.id,
        p.rezervimi_id,
        o.titulli AS oferta,
        p.shuma,
        p.metoda,
        p.data_pageses,
        p.statusi
    FROM pagesat p
    INNER JOIN rezervimet r ON r.id = p.rezervimi_id
    INNER JOIN ofertat o ON o.id = r.oferta_id
    WHERE r.perdoruesi_id = ?
    ORDER BY p.id DESC
");

$stmt->execute([$clientId]);
$pagesat = $stmt->fetchAll();

// Statistikat e pagesave
$totalPaguar = 0;
$totalNePritje = 0;
$totalDeshtuar = 0;

foreach ($pagesat as $pagesa) {
    switch ($pagesa['statusi']) {
        case 'Paguar':
            $totalPaguar += (float)$pagesa['shuma'];
            break;

        case 'Ne pritje':
            $totalNePritje += (float)$pagesa['shuma'];
            break;

        case 'Deshtuar':
            $totalDeshtuar += (float)$pagesa['shuma'];
            break;
    }
}

$metodat = array_unique(array_column($pagesat, 'metoda'));

page_top('Pagesat e mia');
?>

<div class="section-intro">
    <div>
        <div class="eyebrow dark">LUNÉA Voyages / PAGESAT</div>
        <h1>Pagesat e mia</h1>
        <p class="muted"> Shiko historikun e pagesave dhe menaxho dokumentet e udhëtimeve të tua.</p>
    </div>
</div>

<!-- Statistikat e pagesave -->
<div class="client-payment-stats">

    <div class="client-payment-stat paid">
        <div class="client-payment-stat-top">
            <div class="client-payment-icon">
                <i class="bx bx-check-circle"></i>
            </div>

            <strong><?= e(number_format($totalPaguar, 2)) ?> €</strong>
        </div>

        <span>Pagesat e kryera</span>
    </div>

    <div class="client-payment-stat pending">
        <div class="client-payment-stat-top">
            <div class="client-payment-icon">
                <i class="bx bx-time-five"></i>
            </div>

            <strong><?= e(number_format($totalNePritje, 2)) ?> €</strong>
        </div>

        <span>Pagesat në pritje</span>
    </div>

    <div class="client-payment-stat failed">
        <div class="client-payment-stat-top">
            <div class="client-payment-icon">
                <i class="bx bx-error-circle"></i>
            </div>

            <strong><?= e(number_format($totalDeshtuar, 2)) ?> €</strong>
        </div>

        <span>Pagesat e dështuara</span>
    </div>

</div>

<!-- Kerkimi dhe filtrimi i pagesave -->
<div class="client-payment-filters">

    <div class="field">
        <label for="payment-search">Kërko pagesën</label>
        <input type="search" id="payment-search" placeholder="Kërko ofertën ose rezervimin...">
    </div>

    <div class="field">
        <label for="payment-status">Statusi</label>

        <select id="payment-status">
            <option value="">Të gjitha pagesat</option>
            <option value="Paguar">Paguar</option>
            <option value="Ne pritje">Në pritje</option>
            <option value="Deshtuar">Dështuar</option>
        </select>
    </div>

    <div class="field">
        <label for="payment-method">Metoda e pagesës</label>

        <select id="payment-method">
            <option value="">Të gjitha metodat</option>

            <?php foreach ($metodat as $metoda): ?>
                <option value="<?= e($metoda) ?>">
                    <?= e($metoda === 'Cash' ? 'Para të gatshme' : $metoda) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

</div>

<!-- Historiku i pagesave -->
<div class="client-payment-history">

    <div class="client-payment-history-head">
        <h2>Historiku i pagesave</h2>

        <span class="muted" id="payment-count">
            <?= count($pagesat) ?> pagesa
        </span>
    </div>

    <div class="client-payment-list">

        <?php foreach ($pagesat as $pagesa): ?>

            <?php
            // Percaktimi i statusit te pageses
            $statusClass = match ($pagesa['statusi']) {
                'Paguar' => 'status-confirmed',
                'Ne pritje' => 'status-pending',
                'Deshtuar' => 'status-cancelled',
                default => ''
            };

            $statusLabel = match ($pagesa['statusi']) {
                'Paguar' => 'Paguar',
                'Ne pritje' => 'Në pritje',
                'Deshtuar' => 'Dështuar',
                default => 'I panjohur'
            };

            $metodaLabel = $pagesa['metoda'] === 'Cash'
                ? 'Para të gatshme'
                : $pagesa['metoda'];
            ?>

            <article
                class="client-payment-item"
                data-status="<?= e($pagesa['statusi']) ?>"
                data-method="<?= e($pagesa['metoda']) ?>"
                data-search="<?= e(
                    $pagesa['oferta'] . ' ' .
                    $pagesa['id'] . ' #' . $pagesa['id'] . ' ' .
                    $pagesa['rezervimi_id'] . ' #' . $pagesa['rezervimi_id']
                ) ?>"
            >

                <div class="client-payment-item-head">
                    <div class="client-payment-info">
                        <div class="client-payment-wallet">
                            <i class="bx bx-wallet"></i>
                        </div>

                        <div>
                            <small>
                                Pagesa #<?= e($pagesa['id']) ?>
                                · Rezervimi #<?= e($pagesa['rezervimi_id']) ?>
                            </small>

                            <h3><?= e($pagesa['oferta']) ?></h3>
                        </div>
                    </div>

                    <div class="client-payment-amount">
                        <strong>
                            <?= e(number_format((float)$pagesa['shuma'], 2)) ?> €
                        </strong>

                        <span class="booking-status <?= e($statusClass) ?>">
                            <?= e($statusLabel) ?>
                        </span>
                    </div>
                </div>

                <div class="client-payment-item-footer">
                    <div class="client-payment-detail">
                        <i class="bx bx-credit-card"></i>

                        <div>
                            <span>Metoda e pagesës</span>
                            <strong><?= e($metodaLabel) ?></strong>
                        </div>
                    </div>

                    <div class="client-payment-detail">
                        <i class="bx bx-calendar"></i>
                        <div>
                            <span>Data e pagesës</span>
                            <strong>
                                <?= $pagesa['data_pageses']
                                    ? e(date('d.m.Y', strtotime($pagesa['data_pageses'])))
                                    : '—' ?>
                            </strong>
                        </div>
                    </div>

                    <div class="client-payment-document">
                        <?php if ($pagesa['statusi'] === 'Paguar'): ?>
                            <a href="../documents/payment_pdf.php?id=<?= e($pagesa['id']) ?>" class="btn primary" title="Shkarko dëshminë e pagesës">
                                <i class="bx bxs-file-pdf"></i>
                                Shkarko PDF
                            </a>

                        <?php else: ?>
                            <span class="muted"> Dokumenti nuk është i disponueshëm </span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>

        <div class="client-payment-empty" id="payment-empty" <?= $pagesat ? 'hidden' : '' ?> >
            <i class="bx bx-wallet"></i>
            <h3>Nuk u gjet asnjë pagesë</h3>

            <p class="muted">
                <?= $pagesat
                    ? 'Provo të ndryshosh kriteret e kërkimit.'
                    : 'Nuk ke ende pagesa të regjistruara.' ?>
            </p>
        </div>
    </div>
</div>

<!-- Filtrimi i pagesave -->
<script>
    const paymentSearch = document.getElementById('payment-search');
    const paymentStatus = document.getElementById('payment-status');
    const paymentMethod = document.getElementById('payment-method');

    const paymentItems = document.querySelectorAll('.client-payment-item');
    const paymentCount = document.getElementById('payment-count');
    const paymentEmpty = document.getElementById('payment-empty');

    function filterPayments() {
        const search = paymentSearch.value.trim().toLowerCase();
        const status = paymentStatus.value;
        const method = paymentMethod.value;

        let visibleCount = 0;

        paymentItems.forEach(function (item) {
            const matchesSearch = item.dataset.search.toLowerCase().includes(search);

            const matchesStatus =
                status === '' || item.dataset.status === status;

            const matchesMethod =
                method === '' || item.dataset.method === method;

            const visible =
                matchesSearch && matchesStatus && matchesMethod;

            item.hidden = !visible;

            if (visible) {
                visibleCount++;
            }
        });

        paymentCount.textContent = visibleCount + ' pagesa';
        paymentEmpty.hidden = visibleCount !== 0;
    }

    paymentSearch.addEventListener('input', filterPayments);
    paymentStatus.addEventListener('change', filterPayments);
    paymentMethod.addEventListener('change', filterPayments);
</script>

<?php page_bottom(); ?>