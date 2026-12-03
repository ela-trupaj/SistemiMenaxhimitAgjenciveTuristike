<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require_client();
require __DIR__ . '/../includes/layout.php';

$user = current_user();
$clientId = (int)$user['id'];

// Ofertat turistike te fundit
$stmt = $db->query("
    SELECT
        o.id,
        o.titulli,
        d.id AS destinacioni_id,
        d.emri AS destinacioni,
        d.shteti,
        COALESCE(NULLIF(o.foto, ''), d.foto) AS foto,
        o.cmimi,
        o.data_nisjes,
        o.data_kthimit,
        o.kapaciteti AS vende
    FROM ofertat o
    INNER JOIN destinacionet d ON d.id = o.destinacioni_id
    WHERE o.statusi = 'Aktive'
        AND d.statusi = 'Aktiv'
        AND o.data_nisjes >= CURDATE()
    ORDER BY o.id DESC
    LIMIT 6
");

$ofertat = $stmt->fetchAll();

// Statistikat e rezervimeve
$stmt = $db->prepare("
    SELECT COUNT(*) AS gjithsej,
        COUNT(CASE WHEN statusi = 'Konfirmuar' THEN 1 END) AS konfirmuar
    FROM rezervimet
    WHERE perdoruesi_id = ?
");
$stmt->execute([$clientId]);
$statistikat = $stmt->fetch();

// Pagesat e kryera
$stmt = $db->prepare("
    SELECT COALESCE(SUM(p.shuma), 0)
    FROM pagesat p
    INNER JOIN rezervimet r ON r.id = p.rezervimi_id
    WHERE r.perdoruesi_id = ? AND p.statusi = 'Paguar'
");
$stmt->execute([$clientId]);
$totalPaguar = (float)$stmt->fetchColumn();

// Rezervimet vetem te klientit aktual
$stmt = $db->prepare("
    SELECT r.id, o.titulli AS oferta, r.numri_personave, r.statusi
    FROM rezervimet r
    INNER JOIN ofertat o ON o.id = r.oferta_id
    WHERE r.perdoruesi_id = ?
    ORDER BY r.id DESC
    LIMIT 5
");
$stmt->execute([$clientId]);
$rezervimet = $stmt->fetchAll();

page_top('Ballina');
?>

<div class="eyebrow dark">LUNÉA Voyages / KLIENTI</div>

<section class="client-home-hero">
    <div class="client-home-welcome">
        <h1>Mirë se erdhe, <?= e($user['emri']) ?>!</h1>
        <p>Zbulo destinacione të reja, eksploro ofertat turistike dhe planifiko udhëtimin tënd.</p>
        <a href="client_offers.php" class="btn">Eksploro ofertat <i class="bx bx-right-arrow-alt"></i></a>
    </div>
    <img class="client-home-hero-image" src="<?= e(BASE_URL . 'assets/images/ClBallina.jpg') ?>" alt="Destinacione turistike">
</section>

<!-- Statistikat e klientit -->
<div class="client-home-stats">
    <a href="client_bookings.php" class="client-home-stat">
        <div><i class="bx bx-calendar"></i><strong><?= e($statistikat['gjithsej']) ?></strong></div>
        <span>Rezervimet e mia</span>
    </a>

    <a href="client_bookings.php" class="client-home-stat confirmed">
        <div><i class="bx bx-check-circle"></i><strong><?= e($statistikat['konfirmuar']) ?></strong></div>
        <span>Të konfirmuara</span>
    </a>

    <a href="client_payments.php" class="client-home-stat">
        <div><i class="bx bx-wallet"></i><strong><?= e(number_format($totalPaguar, 2)) ?> €</strong></div>
        <span>Pagesat e kryera</span>
    </a>
</div>

<!-- Ofertat turistike -->
<section class="client-home-section">
    <div class="client-home-heading">
        <div><h2>Zbulo ofertat turistike</h2><p>Frymëzohu për udhëtimin tënd të ardhshëm.</p></div>
        <a class="text-link" href="client_offers.php">Të gjitha ofertat <i class="bx bx-right-arrow-alt"></i></a>
    </div>

    <div class="client-home-offers<?= count($ofertat) === 2 ? ' two-offers' : '' ?>">
        <?php foreach ($ofertat as $oferta): ?>
            <article class="client-home-offer">
                <a class="client-home-photo" href="../offer_details.php?id=<?= e($oferta['id']) ?>">
                    <?php if (!empty($oferta['foto'])): ?>
                        <img src="<?= e(BASE_URL . $oferta['foto']) ?>" alt="<?= e($oferta['titulli']) ?>" loading="lazy">
                    <?php else: ?>
                        <i class="bx bx-image" aria-hidden="true"></i>
                    <?php endif; ?>
                </a>

                <div class="client-home-offer-body">
                    <a class="client-home-location" href="../destinations_details.php?id=<?= e($oferta['destinacioni_id']) ?>"><i class="bx bx-map"></i> <?= e($oferta['destinacioni']) ?>, <?= e($oferta['shteti']) ?></a>
                    <h3><?= e($oferta['titulli']) ?></h3>
                    <p><i class="bx bx-calendar"></i> <?= e(date('d.m.Y', strtotime($oferta['data_nisjes']))) ?> – <?= e(date('d.m.Y', strtotime($oferta['data_kthimit']))) ?></p>
                    <p><i class="bx bx-group"></i> Kapaciteti: <?= e($oferta['vende']) ?></p>
                    <div class="client-home-offer-footer">
                        <div><strong><?= e(number_format((float)$oferta['cmimi'], 2)) ?> €</strong><small>Për person</small></div>
                        <a class="btn primary" href="../offer_details.php?id=<?= e($oferta['id']) ?>">Shiko detajet</a>
                    </div>
                </div>

            </article>
        <?php endforeach; ?>
    </div>
    <?php if (!$ofertat): ?>
        <div class="panel empty">Nuk ka ende oferta turistike.</div>
    <?php endif; ?>
</section>

<!-- Rezervimet e fundit -->
<section class="client-home-section">
    <div class="client-home-heading">
        <h2>Rezervimet e fundit</h2>
        <a class="text-link" href="client_bookings.php">Të gjitha rezervimet <i class="bx bx-right-arrow-alt"></i></a>
    </div>
    <div class="client-home-bookings">
        <?php foreach ($rezervimet as $rezervim): ?>
            <?php
            $statusClass = match ($rezervim['statusi']) {
                'Konfirmuar' => 'status-confirmed',
                'Ne pritje' => 'status-pending',
                'Anuluar' => 'status-cancelled',
                default => ''
            };
            $statusLabel = $rezervim['statusi'] === 'Ne pritje' ? 'Në pritje' : $rezervim['statusi'];
            ?>

            <article class="client-home-booking">
                <i class="bx bx-calendar-event" aria-hidden="true"></i>
                <div class="client-home-booking-info">
                    <small>Rezervimi #<?= e($rezervim['id']) ?></small>
                    <h3><?= e($rezervim['oferta']) ?></h3>
                    <small><?= e($rezervim['numri_personave']) ?> persona</small>
                </div>
                <span class="booking-status <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
            </article>

        <?php endforeach; ?>
        <?php if (!$rezervimet): ?>
            <p class="empty">Nuk ke ende rezervime.</p>
        <?php endif; ?>
        
    </div>
</section>

<?php page_bottom(); ?>
