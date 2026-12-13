<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require_role([ROLE_ADMIN, ROLE_STAFF, ROLE_CLIENT]);

require __DIR__ . '/includes/layout.php';

$user = current_user();
$roleId = (int)$user['roli_id'];

$isClient = $roleId === ROLE_CLIENT;
$isAdmin = $roleId === ROLE_ADMIN;

// Marrja e ID-se se ofertes
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if (!$id) {
    http_response_code(400);
    exit('ID e pavlefshme.');
}

// Marrja e detajeve te ofertes
$stmt = $db->prepare(
    'SELECT o.*, d.emri AS destinacioni, d.shteti, d.statusi AS destination_status,
            (o.data_nisjes >= CURDATE()) AS bookable_date
     FROM ofertat o
     JOIN destinacionet d ON d.id = o.destinacioni_id
     WHERE o.id = ?'
);

$stmt->execute([$id]);
$offer = $stmt->fetch();

if (!$offer || ($isClient && ($offer['statusi'] !== 'Aktive' || $offer['destination_status'] !== 'Aktiv' || !$offer['bookable_date']))) {
    http_response_code(404);
    exit('Oferta nuk ekziston.');
}

// Kontrollimi i statusit
$isActive = $offer['statusi'] === 'Aktive';

// Marrja e programit te udhetimit
$stmt = $db->prepare(
    'SELECT dita, titulli, pershkrimi
     FROM itineraret
     WHERE oferta_id = ?
     ORDER BY dita ASC'
);

$stmt->execute([$id]);
$itinerary = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Llogaritja e kohezgjatjes se udhetimit
$departure = new DateTimeImmutable($offer['data_nisjes']);
$arrival = new DateTimeImmutable($offer['data_kthimit']);

$totalNights = $departure->diff($arrival)->days;
$totalDays = $totalNights + 1;

// Kthimi sipas rolit
$backLink = match ($roleId) {
    ROLE_ADMIN => 'admin/admin_offers.php',
    ROLE_STAFF => 'staff/staff_offers.php',
    ROLE_CLIENT => 'client/client_offers.php',
    default => 'index.php'
};

$editLink = $isAdmin
    ? 'admin/admin_offers.php?action=edit'
    : 'staff/staff_offers.php?action=edit';

page_top('Detajet e ofertës');
?>

<!-- Titulli i faqes -->
<div class="section-intro">
    <div>
        <div class="eyebrow dark">LUNÉA Voyages / OFERTAT TURISTIKE</div>
        <h1>Detajet e ofertës</h1>
        <p class="muted">Informacionet e plota të paketës turistike.</p>
    </div>

    <a class="btn ghost" href="<?= e(BASE_URL . $backLink) ?>">
        <i class="bx bx-arrow-back"></i>
        Kthehu
    </a>
</div>

<!-- Detajet kryesore te ofertes -->
<div class="panel offer-details">
    <div class="offer-details-header">
        <div class="offer-details-image">
            <?php if (!empty($offer['foto'])): ?>
                <img src="<?= e(BASE_URL . $offer['foto']) ?>" alt="<?= e($offer['titulli']) ?>">
            <?php else: ?>
                <div class="offer-details-placeholder">
                    <i class="bx bx-image"></i>
                    <span>Pa fotografi</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="offer-details-info">
            <span class="badge <?= $isActive ? 'success' : 'error' ?>">
                <?= e($offer['statusi']) ?>
            </span>

            <h2><?= e($offer['titulli']) ?></h2>

            <p class="offer-location">
                <i class="bx bx-map"></i>
                <?= e($offer['destinacioni']) ?>, <?= e($offer['shteti']) ?>
            </p>

            <div class="offer-price">
                <?= number_format((float)$offer['cmimi'], 2, ',', '.') ?> €
                <span>/ person</span>
            </div>

            <!-- Veprimet sipas rolit -->
            <?php if (!$isClient): ?>
                <a class="btn primary" href="<?= e(BASE_URL . $editLink) ?>&amp;id=<?= e($offer['id']) ?>">
                    <i class="bx bx-edit-alt"></i>
                    Ndrysho ofertën
                </a>
            <?php else: ?>
                <a class="btn primary" href="<?= e(BASE_URL) ?>client/client_offers.php?offer_id=<?= e($offer['id']) ?>#booking-<?= e($offer['id']) ?>">
                    <i class="bx bx-calendar-check"></i>
                    Rezervo ofertën
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Informacionet e udhetimit -->
    <div class="offer-details-grid">
        <div class="offer-detail-item">
            <i class="bx bx-calendar"></i>
            <div>
                <span>Data e nisjes</span>
                <strong><?= date('d.m.Y', strtotime($offer['data_nisjes'])) ?></strong>
            </div>
        </div>

        <div class="offer-detail-item">
            <i class="bx bx-calendar-check"></i>
            <div>
                <span>Data e kthimit</span>
                <strong><?= date('d.m.Y', strtotime($offer['data_kthimit'])) ?></strong>
            </div>
        </div>

        <div class="offer-detail-item">
            <i class="bx bx-group"></i>
            <div>
                <span>Kapaciteti</span>
                <strong><?= e($offer['kapaciteti']) ?> persona</strong>
            </div>
        </div>

        <div class="offer-detail-item">
            <i class="bx bx-trip"></i>
            <div>
                <span>Transporti</span>
                <strong><?= e($offer['transporti'] ?: '—') ?></strong>
            </div>
        </div>

        <div class="offer-detail-item">
            <i class="bx bx-map-pin"></i>
            <div>
                <span>Vendi i nisjes</span>
                <strong><?= e($offer['vendi_nisjes'] ?: '—') ?></strong>
            </div>
        </div>

        <div class="offer-detail-item">
            <i class="bx bx-building-house"></i>
            <div>
                <span>Akomodimi</span>
                <strong><?= e($offer['akomodimi'] ?: '—') ?></strong>
            </div>
        </div>
    </div>

    <!-- Pershkrimi i ofertes -->
    <div class="offer-details-section">
        <h3>Përshkrimi i ofertës</h3>
        <p><?= nl2br(e($offer['pershkrimi'] ?: 'Nuk ka përshkrim.')) ?></p>
    </div>

    <!-- Programi i udhetimit -->
    <div class="offer-details-section itinerary-section">
        <div class="itinerary-section-head">
            <h3>Programi i udhëtimit</h3>

            <span class="itinerary-duration">
                <i class="bx bx-calendar"></i>
                <?= $totalDays ?> ditë · <?= $totalNights ?> net
            </span>
        </div>

        <?php if ($itinerary): ?>
            <div class="itinerary-timeline">
                <?php foreach ($itinerary as $day): ?>
                    <?php
                    $dayDate = $departure->modify(
                        '+' . ((int)$day['dita'] - 1) . ' days'
                    );
                    ?>

                    <div class="itinerary-timeline-item">
                        <div class="itinerary-marker">
                            <?= e($day['dita']) ?>
                        </div>

                        <div class="itinerary-day-content">
                            <span class="itinerary-date">
                                Dita <?= e($day['dita']) ?> · <?= $dayDate->format('d.m.Y') ?>
                            </span>

                            <h4><?= e($day['titulli']) ?></h4>
                            <p><?= nl2br(e($day['pershkrimi'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="itinerary-empty">
                <i class="bx bx-calendar-event"></i>
                <div>
                    <strong>Programi nuk është përcaktuar ende.</strong>
                    <p>Programi i udhëtimit mund të shtohet duke ndryshuar ofertën.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Permbajtja e paketes -->
    <div class="offer-package-grid">
        <div class="offer-package included">
            <h3>Paketa përfshin</h3>

            <?php if (!empty(trim($offer['paketa_perfshin'] ?? ''))): ?>
                <ul class="package-list">
                    <?php foreach (preg_split('/\R/', $offer['paketa_perfshin']) as $item): ?>
                        <?php if (preg_match('/[\p{L}\p{N}]/u', $item)): ?>
                            <li>
                                <i class="bx bx-check"></i>
                                <span><?= e(trim($item)) ?></span>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">Nuk ka informacione.</p>
            <?php endif; ?>
        </div>

        <div class="offer-package excluded">
            <h3>Paketa nuk përfshin</h3>

            <?php if (!empty(trim($offer['paketa_nuk_perfshin'] ?? ''))): ?>
                <ul class="package-list">
                    <?php foreach (preg_split('/\R/', $offer['paketa_nuk_perfshin']) as $item): ?>
                        <?php if (preg_match('/[\p{L}\p{N}]/u', $item)): ?>
                            <li>
                                <i class="bx bx-x"></i>
                                <span><?= e(trim($item)) ?></span>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">Nuk ka informacione.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php page_bottom(); ?>