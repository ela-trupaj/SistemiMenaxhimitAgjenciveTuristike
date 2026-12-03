<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require_staff();

require __DIR__ . '/includes/layout.php';

$isAdmin = (int)current_user()['roli_id'] === ROLE_ADMIN;

// Marrja e rezervimit
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if (!$id) {
    http_response_code(400);
    exit('ID e pavlefshme.');
}

$stmt = $db->prepare("
    SELECT r.*, u.emri AS klienti, u.email,
           o.titulli AS oferta, o.cmimi, o.data_nisjes,
           o.data_kthimit, o.transporti, o.vendi_nisjes,
           o.akomodimi, o.foto AS oferta_foto,
           d.emri AS destinacioni, d.shteti,
           d.foto AS destinacioni_foto
    FROM rezervimet r
    JOIN perdoruesit u ON u.id = r.perdoruesi_id
    JOIN ofertat o ON o.id = r.oferta_id
    JOIN destinacionet d ON d.id = o.destinacioni_id
    WHERE r.id = ?
");

$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    http_response_code(404);
    exit('Rezervimi nuk ekziston.');
}

// Kodi identifikues
$bookingCode = 'REZ-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);

// Formatimi i te dhenave
function reservation_status_label(?string $status): string
{
    return match ($status) {
        'Ne pritje' => 'Në pritje',
        'Deshtuar' => 'Dështuar',
        default => $status ?? '—'
    };
}

function reservation_status_class(?string $status): string
{
    return match ($status) {
        'Konfirmuar', 'Paguar' => 'success',
        'Ne pritje' => 'warning',
        'Anuluar', 'Deshtuar' => 'error',
        default => ''
    };
}

function reservation_money(float $amount): string
{
    return number_format($amount, 2) . ' €';
}

function reservation_date(?string $date, bool $withTime = false): string
{
    return $date ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', strtotime($date)) : '—';
}

function reservation_method(string $method): string
{
    return match ($method) {
        'Cash' => 'Para të gatshme',
        'Transfer' => 'Transfer bankar',
        default => $method
    };
}

// Kohezgjatja e udhetimit
$departure = new DateTimeImmutable($r['data_nisjes']);
$arrival = new DateTimeImmutable($r['data_kthimit']);

$nights = $departure->diff($arrival)->days;
$days = $nights + 1;

// Fotografia e udhetimit
$photo = $r['oferta_foto'] ?: $r['destinacioni_foto'];

// Historiku i pagesave
$stmt = $db->prepare("
    SELECT *
    FROM pagesat
    WHERE rezervimi_id = ?
    ORDER BY data_pageses DESC, id DESC
");

$stmt->execute([$id]);
$payments = $stmt->fetchAll();

// Permbledhja financiare
$totalAmount = round((float)$r['cmimi_per_person'] * (int)$r['numri_personave'], 2);
$totalPaid = 0;

foreach ($payments as $payment) {
    if ($payment['statusi'] === 'Paguar') {
        $totalPaid += (float)$payment['shuma'];
    }
}

$totalPaid = round($totalPaid, 2);
$remainingAmount = max(0, round($totalAmount - $totalPaid, 2));
$overpaidAmount = max(0, round($totalPaid - $totalAmount, 2));
$percentage = $totalAmount > 0 ? min(100, max(0, ($totalPaid / $totalAmount) * 100)) : 0;

// Gjendja financiare
if ($r['statusi'] === 'Anuluar') {
    $financialStatus = 'Rezervim i anuluar';
    $financialClass = 'error';
} elseif ($overpaidAmount > 0) {
    $financialStatus = 'Pagesë mbi vlerën e rezervimit';
    $financialClass = 'warning';
} elseif ($remainingAmount <= 0) {
    $financialStatus = 'Plotësisht i paguar';
    $financialClass = 'success';
} elseif ($totalPaid > 0) {
    $financialStatus = 'Pjesërisht i paguar';
    $financialClass = 'warning';
} else {
    $financialStatus = 'I papaguar';
    $financialClass = 'error';
}

// Lidhjet sipas rolit
$backLink = $isAdmin
    ? 'admin/admin_bookings.php'
    : 'staff/staff_bookings.php';

$editLink = $isAdmin
    ? 'admin/admin_bookings.php?action=edit'
    : 'staff/staff_bookings.php?action=edit';

$paymentLink = $isAdmin
    ? 'admin/admin_payments.php?action=create'
    : 'staff/staff_payments.php?action=create';

page_top('Detajet e rezervimit');
?>

<div class="payment-details-page reservation-details-page">

    <!-- Titulli i faqes -->
    <div class="section-intro">
        <div>
            <div class="eyebrow dark">LUNÉA Voyages / REZERVIMET</div>
            <h1>Detajet e rezervimit</h1>
            <p>Informacioni i plotë i rezervimit <?= e($bookingCode) ?>.</p>
        </div>

        <a class="btn ghost" href="<?= e(BASE_URL . $backLink) ?>">
            <i class="bx bx-arrow-back"></i>
            Kthehu te rezervimet
        </a>
    </div>

    <!-- Permbledhja e rezervimit -->
    <section class="payment-summary">
        <div class="payment-summary-icon">
            <i class="bx bx-calendar-check"></i>
        </div>

        <div class="payment-summary-content">
            <span>Vlera totale e rezervimit</span>
            <strong><?= e(reservation_money($totalAmount)) ?></strong>
            <span><?= e($r['numri_personave']) ?> udhëtarë · <?= e($bookingCode) ?></span>
        </div>

        <span class="badge <?= e(reservation_status_class($r['statusi'])) ?>">
            <?= e(reservation_status_label($r['statusi'])) ?>
        </span>
    </section>

    <!-- Informacioni i rezervimit -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-clipboard"></i>
            <h2>Informacioni i rezervimit</h2>
        </div>

        <div class="booking-detail-grid">
            <?php foreach ([
                'Kodi i rezervimit' => $bookingCode,
                'Data e rezervimit' => reservation_date($r['data_rezervimit'], true),
                'Numri i personave' => $r['numri_personave'] . ' persona'
            ] as $label => $value): ?>
                <div>
                    <span class="muted"><?= e($label) ?></span>
                    <strong><?= e($value) ?></strong>
                </div>
            <?php endforeach; ?>

            <div>
                <span class="muted">Statusi i rezervimit</span>
                <span class="badge <?= e(reservation_status_class($r['statusi'])) ?>">
                    <?= e(reservation_status_label($r['statusi'])) ?>
                </span>
            </div>
        </div>
    </section>

    <!-- Informacioni i klientit -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-user"></i>
            <h2>Informacioni i klientit</h2>
        </div>

        <div class="booking-detail-grid">
            <div>
                <span class="muted">Emri i klientit</span>
                <strong><?= e($r['klienti']) ?></strong>
            </div>

            <div>
                <span class="muted">Email</span>
                <strong><?= e($r['email']) ?></strong>
            </div>
        </div>
    </section>

    <!-- Informacioni i udhetimit -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-map"></i>
            <h2>Informacioni i udhëtimit</h2>
        </div>

        <div class="reservation-offer-card">
            <?php if ($photo): ?>
                <div class="reservation-offer-image">
                    <img src="<?= e(BASE_URL . $photo) ?>" alt="<?= e($r['destinacioni']) ?>">
                </div>
            <?php else: ?>
                <div class="reservation-offer-image reservation-image-placeholder">
                    <i class="bx bx-image"></i>
                    <span>Fotografia nuk është e disponueshme</span>
                </div>
            <?php endif; ?>

            <div class="reservation-offer-content">
                <h2><?= e($r['oferta']) ?></h2>

                <p class="muted">
                    <i class="bx bx-map"></i>
                    <?= e($r['destinacioni']) ?>, <?= e($r['shteti']) ?>
                </p>

                <a class="btn ghost" href="<?= e(BASE_URL) ?>offer_details.php?id=<?= e($r['oferta_id']) ?>">
                    <i class="bx bx-show"></i>
                    Shiko ofertën
                </a>
            </div>
        </div>

        <div class="booking-detail-grid">
            <?php foreach ([
                'Data e nisjes' => reservation_date($r['data_nisjes']),
                'Data e kthimit' => reservation_date($r['data_kthimit']),
                'Kohëzgjatja' => $days . ' ditë / ' . $nights . ' net',
                'Transporti' => $r['transporti'] ?: '—',
                'Vendi i nisjes' => $r['vendi_nisjes'] ?: '—',
                'Akomodimi' => $r['akomodimi'] ?: '—'
            ] as $label => $value): ?>
                <div>
                    <span class="muted"><?= e($label) ?></span>
                    <strong><?= e($value) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Permbledhja financiare -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-wallet"></i>
            <h2>Përmbledhja financiare</h2>
        </div>

        <div class="payment-finance">
            <div class="payment-finance-row">
                <span>Çmimi i rezervuar për person</span>
                <strong><?= e(reservation_money((float)$r['cmimi_per_person'])) ?></strong>
            </div>

            <div class="payment-finance-row">
                <span>Numri i personave</span>
                <strong><?= e($r['numri_personave']) ?></strong>
            </div>

            <div class="payment-finance-row">
                <span>Vlera totale e rezervimit</span>
                <strong><?= e(reservation_money($totalAmount)) ?></strong>
            </div>

            <div class="payment-finance-row">
                <span>Gjithsej paguar</span>
                <strong class="payment-paid"><?= e(reservation_money($totalPaid)) ?></strong>
            </div>

            <div class="payment-progress">
                <div class="payment-progress-fill" style="width: <?= e(number_format($percentage, 2, '.', '')) ?>%"></div>
            </div>

            <p class="payment-progress-text">
                <?= e(number_format($percentage, 2)) ?>% e vlerës së rezervimit është paguar.
            </p>

            <?php if ($r['statusi'] !== 'Anuluar'): ?>
                <div class="payment-finance-row payment-remaining">
                    <span>Shuma e mbetur</span>
                    <strong><?= e(reservation_money($remainingAmount)) ?></strong>
                </div>

                <?php if ($overpaidAmount > 0): ?>
                    <div class="payment-finance-row">
                        <span>Shuma e paguar tepër</span>
                        <strong><?= e(reservation_money($overpaidAmount)) ?></strong>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <span class="badge <?= e($financialClass) ?>">
                <?= e($financialStatus) ?>
            </span>

            <?php if ($r['statusi'] === 'Anuluar' && $totalPaid > 0): ?>
                <div class="payment-warning">
                    <i class="bx bx-info-circle"></i>
                    <p>
                        Ky rezervim është anuluar, por klienti ka realizuar pagesa
                        në vlerë prej <?= e(reservation_money($totalPaid)) ?>.
                        Duhet të shqyrtohet mundësia e rimbursimit.
                    </p>
                </div>
            <?php endif; ?>

            <p class="muted reservation-price-note">
                Vlera totale është llogaritur sipas çmimit të ruajtur në rezervim.
            </p>
        </div>
    </section>

    <!-- Historiku i pagesave -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-history"></i>
            <h2>Historiku i pagesave</h2>
        </div>

        <p class="muted">Të gjitha transaksionet e rezervimit <?= e($bookingCode) ?>.</p>

        <?php if ($payments): ?>
            <div class="payment-history-wrapper">
                <table class="payment-history-table">
                    <thead>
                        <tr>
                            <th>Kodi</th>
                            <th>Data</th>
                            <th>Metoda</th>
                            <th>Shuma</th>
                            <th>Statusi</th>
                            <th>Dokumenti</th>
                            <th>Veprime</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td>PAY-<?= e(str_pad((string)$payment['id'], 4, '0', STR_PAD_LEFT)) ?></td>
                                <td><?= e(reservation_date($payment['data_pageses'])) ?></td>
                                <td><?= e(reservation_method($payment['metoda'])) ?></td>
                                <td><?= e(reservation_money((float)$payment['shuma'])) ?></td>

                                <td>
                                    <span class="badge <?= e(reservation_status_class($payment['statusi'])) ?>">
                                        <?= e(reservation_status_label($payment['statusi'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($payment['statusi'] === 'Paguar'): ?>
                                        <a href="<?= e(BASE_URL) ?>documents/payment_pdf.php?id=<?= e($payment['id']) ?>">
                                            <i class="bx bxs-file-pdf"></i>
                                            PDF
                                        </a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="<?= e(BASE_URL) ?>payment_details.php?id=<?= e($payment['id']) ?>">
                                        <i class="bx bx-show"></i>
                                        Detajet
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="reservation-empty-payments">
                <i class="bx bx-wallet"></i>
                <h3>Nuk ka pagesa të regjistruara</h3>
                <p>Ende nuk është regjistruar asnjë pagesë për këtë rezervim.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Veprimet -->
    <div class="payment-detail-actions">
        <?php if ($r['statusi'] === 'Konfirmuar'): ?>
            <a class="btn primary" href="<?= e(BASE_URL) ?>documents/booking_pdf.php?id=<?= e($id) ?>">
                <i class="bx bxs-file-pdf"></i>
                Shkarko PDF
            </a>
        <?php endif; ?>

        <a class="btn ghost" href="<?= e(BASE_URL . $editLink) ?>&amp;id=<?= e($id) ?>">
            <i class="bx bx-edit-alt"></i>
            Ndrysho rezervimin
        </a>

        <?php if ($r['statusi'] !== 'Anuluar' && $remainingAmount > 0): ?>
            <a class="btn ghost" href="<?= e(BASE_URL . $paymentLink) ?>&amp;rezervimi_id=<?= e($id) ?>">
                <i class="bx bx-plus"></i>
                Regjistro pagesë
            </a>
        <?php endif; ?>
    </div>
</div>

<?php page_bottom(); ?>
