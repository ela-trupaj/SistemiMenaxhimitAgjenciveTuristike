<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require_client();
require __DIR__ . '/../includes/layout.php';

$user = current_user();
$clientId = (int)$user['id'];

$error = '';

// Anulimi i rezervimit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $rezervimiId = (int)($_POST['rezervimi_id'] ?? 0);

    try {
        $db->beginTransaction();
        $lock = $db->prepare('SELECT id FROM rezervimet WHERE id = ? AND perdoruesi_id = ? FOR UPDATE');
        $lock->execute([$rezervimiId, $clientId]);
        $lock->fetch();
        $stmt = $db->prepare("
            UPDATE rezervimet
            SET statusi = 'Anuluar'
            WHERE id = ?
            AND perdoruesi_id = ?
            AND statusi = 'Ne pritje'
            AND NOT EXISTS (SELECT 1 FROM pagesat p WHERE p.rezervimi_id = rezervimet.id AND p.statusi IN ('Paguar', 'Ne pritje'))
        ");

        $stmt->execute([$rezervimiId, $clientId]);

        $db->commit();
        if ($stmt->rowCount() > 0) {
            flash('Rezervimi u anulua me sukses.');
            redirect('client_bookings.php');
        } else {
            $error = 'Ky rezervim nuk mund të anulohet. Nëse ka pagesa, kontaktoni agjencinë.';
        }

    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log($e->getMessage());
        $error = 'Anulimi i rezervimit dështoi.';
    }
}

// Marrja e rezervimeve te klientit aktual
$stmt = $db->prepare("
    SELECT
        r.id,
        o.titulli AS oferta,
        d.emri AS destinacioni,
        d.shteti,
        COALESCE(NULLIF(o.foto, ''), d.foto) AS foto,
        r.numri_personave,
        r.data_rezervimit,
        o.data_nisjes,
        o.data_kthimit,
        r.cmimi_per_person * r.numri_personave AS cmimi_total,
        r.statusi,
        EXISTS (
            SELECT 1 FROM pagesat p
            WHERE p.rezervimi_id = r.id
            AND p.statusi IN ('Paguar', 'Ne pritje')
        ) AS ka_pagesa_aktive
    FROM rezervimet r
    INNER JOIN ofertat o ON o.id = r.oferta_id
    INNER JOIN destinacionet d ON d.id = o.destinacioni_id
    WHERE r.perdoruesi_id = ?
    ORDER BY r.id DESC
");

$stmt->execute([$clientId]);
$rezervimet = $stmt->fetchAll();

$statistikat = array_count_values(array_column($rezervimet, 'statusi'));
$kartat = [
    ['Gjithsej', count($rezervimet), 'bx-calendar', ''],
    ['Konfirmuar', $statistikat['Konfirmuar'] ?? 0, 'bx-calendar-check', 'status-confirmed'],
    ['Në pritje', $statistikat['Ne pritje'] ?? 0, 'bx-time-five', 'status-pending'],
    ['Anuluar', $statistikat['Anuluar'] ?? 0, 'bx-calendar-x', 'status-cancelled']
];

page_top('Rezervimet e mia');
?>

<div class="section-intro">
    <div>
        <div class="eyebrow dark"> LUNÉA Voyages / REZERVIMET </div>
        <h1> Rezervimet e mia </h1>
        <p class="muted">Shiko dhe menaxho rezervimet e udhëtimeve të tua.</p>
    </div>

    <a href="client_offers.php" class="btn primary">
        <i class="bx bx-plus"></i>
        Rezervim i ri
    </a>
</div>

<?php if ($error): ?>
    <div class="notice error">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<!-- Statistikat e rezervimeve -->
<div class="client-booking-stats">
    <?php foreach ($kartat as [$label, $total, $icon, $class]): ?>
        <div class="stat-card">
            <div class="stat-top">
                <span><?= e($label) ?></span>
                <div class="stat-icon <?= e($class) ?>"><i class="bx <?= e($icon) ?>"></i></div>
            </div>
            <strong><?= e($total) ?></strong>
        </div>
    <?php endforeach; ?>
</div>

<!-- Kerkimi dhe filtrimi -->
<div class="client-booking-filters panel">
    <div class="field">
        <label for="booking-search">Kërko rezervimin</label>
        <input type="search" id="booking-search" placeholder="Kërko ofertën ose destinacionin...">
    </div>
    <div class="field">
        <label for="booking-status-filter">Statusi</label>
        <select id="booking-status-filter">
            <option value="">Të gjitha rezervimet</option>
            <option value="Konfirmuar">Konfirmuar</option>
            <option value="Ne pritje">Në pritje</option>
            <option value="Anuluar">Anuluar</option>
        </select>
    </div>
</div>

<!-- Historiku i rezervimeve -->
<div class="panel-head client-booking-heading">
    <h2>Historiku i rezervimeve</h2>
    <span class="muted" id="booking-count" aria-live="polite"><?= count($rezervimet) ?> rezervime</span>
</div>
<div class="client-booking-list">
    <?php foreach ($rezervimet as $rezervim): ?>
        <?php
        $statusClass = match ($rezervim['statusi']) {
            'Konfirmuar' => 'status-confirmed',
            'Ne pritje' => 'status-pending',
            'Anuluar' => 'status-cancelled',
            default => ''
        };
        $statusLabel = match ($rezervim['statusi']) {
            'Konfirmuar' => 'Konfirmuar',
            'Ne pritje' => 'Në pritje',
            'Anuluar' => 'Anuluar',
            default => 'I panjohur'
        };
        ?>
        <article class="client-booking-card" data-status="<?= e($rezervim['statusi']) ?>" data-search="<?= e($rezervim['oferta'] . ' ' . $rezervim['destinacioni'] . ' ' . $rezervim['shteti'] . ' #' . $rezervim['id']) ?>">
            <div class="client-booking-image">
                <?php if (!empty($rezervim['foto'])): ?>
                    <img src="<?= e(BASE_URL . $rezervim['foto']) ?>" alt="<?= e($rezervim['destinacioni']) ?>" loading="lazy">
                <?php else: ?>
                    <i class="bx bx-image" aria-hidden="true"></i>
                <?php endif; ?>
            </div>
            <div class="client-booking-body">
                <div class="client-booking-top">
                    <span class="muted">Rezervimi #<?= e($rezervim['id']) ?></span>
                    <span class="booking-status <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                </div>
                <h3><?= e($rezervim['oferta']) ?></h3>
                <p class="muted"><i class="bx bx-map-pin"></i> <?= e($rezervim['destinacioni'] . ', ' . $rezervim['shteti']) ?></p>
                <div class="client-booking-meta">
                    <div><span>Nisja</span><strong><?= e(date('d.m.Y', strtotime($rezervim['data_nisjes']))) ?></strong></div>
                    <div><span>Kthimi</span><strong><?= e(date('d.m.Y', strtotime($rezervim['data_kthimit']))) ?></strong></div>
                    <div><span>Persona</span><strong><?= e($rezervim['numri_personave']) ?></strong></div>
                    <div><span>Data e rezervimit</span><strong><?= $rezervim['data_rezervimit'] ? e(date('d.m.Y', strtotime($rezervim['data_rezervimit']))) : '—' ?></strong></div>
                </div>
                
                <div class="client-booking-bottom">
                    <div class="client-booking-price"><span>Çmimi total</span><strong><?= e(number_format((float)$rezervim['cmimi_total'], 2)) ?> €</strong></div>
                    <?php if ($rezervim['statusi'] === 'Ne pritje' && !(bool)$rezervim['ka_pagesa_aktive']): ?>
                        <form method="POST" class="cancel-form" onsubmit="return confirm('A jeni të sigurt që dëshironi ta anuloni rezervimin?');">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                            <input type="hidden" name="rezervimi_id" value="<?= e($rezervim['id']) ?>">
                            <button type="submit" class="btn-cancel" data-loading="Duke anuluar..."><i class="bx bx-x"></i> Anulo rezervimin</button>
                        </form>

                    <?php elseif ($rezervim['statusi'] === 'Ne pritje'): ?>
                        <span class="muted">Kontaktoni agjencinë</span>

                    <?php elseif ($rezervim['statusi'] === 'Konfirmuar'): ?>
                        <a href="../documents/booking_pdf.php?id=<?= e($rezervim['id']) ?>" class="btn primary btn-pdf"><i class="bx bxs-file-pdf"></i> Shkarko PDF</a>
                    <?php endif; ?>

                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<div class="panel empty" id="booking-empty" <?= $rezervimet ? 'hidden' : '' ?>>
    <?= $rezervimet ? 'Nuk u gjet asnjë rezervim.' : 'Nuk ke ende rezervime.' ?>
</div>

<script>
    const bookingSearch = document.getElementById('booking-search');
    const bookingStatus = document.getElementById('booking-status-filter');
    const bookingCards = document.querySelectorAll('.client-booking-card');
    const bookingEmpty = document.getElementById('booking-empty');
    const bookingCount = document.getElementById('booking-count');

    function filterBookings() {
        const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const query = normalize(bookingSearch.value.trim());
        let count = 0;

        bookingCards.forEach(card => {
            const matchesSearch = normalize(card.dataset.search).includes(query);
            const matchesStatus = !bookingStatus.value || card.dataset.status === bookingStatus.value;
            card.hidden = !(matchesSearch && matchesStatus);
            if (!card.hidden) count++;
        });

        bookingCount.textContent = count + ' rezervime';
        bookingEmpty.hidden = count !== 0;
    }

    bookingSearch.addEventListener('input', filterBookings);
    bookingStatus.addEventListener('change', filterBookings);
</script>

<?php page_bottom(); ?>
