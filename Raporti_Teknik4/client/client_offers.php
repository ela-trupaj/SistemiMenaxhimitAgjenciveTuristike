<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require_client();
require __DIR__ . '/../includes/layout.php';

$user = current_user();
$clientId = (int)$user['id'];

$error = '';

// Rezervimi i ofertes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $ofertaId = filter_var($_POST['oferta_id'] ?? null, FILTER_VALIDATE_INT);
    $numriPersonave = filter_var($_POST['numri_personave'] ?? null, FILTER_VALIDATE_INT);

    if ($ofertaId <= 0 || $numriPersonave <= 0) {
        $error = 'Ju lutem plotësoni të dhënat saktë.';
    } else {
        try {
            $db->beginTransaction();

            // Kontrollimi i ofertes
            $stmt = $db->prepare("
                SELECT id, kapaciteti, cmimi
                FROM ofertat
                WHERE id = ?
                AND EXISTS (SELECT 1 FROM destinacionet d WHERE d.id = ofertat.destinacioni_id AND d.statusi = 'Aktiv')
                AND statusi = 'Aktive'
                AND data_nisjes >= CURDATE()
                FOR UPDATE
            ");

            $stmt->execute([$ofertaId]);
            $oferta = $stmt->fetch();

            if (!$oferta) {
                throw new RuntimeException('Oferta nuk është e disponueshme.');
            }

            // Kontrollimi i vendeve te rezervuara
            $stmt = $db->prepare("
                SELECT COALESCE(SUM(numri_personave), 0)
                FROM rezervimet
                WHERE oferta_id = ?
                AND statusi IN ('Ne pritje', 'Konfirmuar')
            ");

            $stmt->execute([$ofertaId]);

            $vendeRezervuara = (int)$stmt->fetchColumn();
            $vendeLira = (int)$oferta['kapaciteti'] - $vendeRezervuara;

            if ($numriPersonave > $vendeLira) {
                throw new RuntimeException('Nuk ka vende të mjaftueshme për këtë ofertë.');
            }

            // Regjistrimi i rezervimit
            $stmt = $db->prepare("
                INSERT INTO rezervimet
                (perdoruesi_id, oferta_id, numri_personave, cmimi_per_person, statusi)
                VALUES (?, ?, ?, ?, 'Ne pritje')
            ");

            $stmt->execute([
                $clientId,
                $ofertaId,
                $numriPersonave,
                $oferta['cmimi']
            ]);

            $db->commit();

            flash('Rezervimi u realizua me sukses! Prisni konfirmimin nga agjencia.');
            redirect('client_offers.php');

        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log($e->getMessage());
            $error = 'Rezervimi dështoi. Provoni përsëri.';

        } catch (RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

// Marrja e ofertave aktive
$destinationId = filter_var(
    $_GET['destination_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: null;

$offerId = filter_var(
    $_GET['offer_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: null;

$search = trim((string) ($_GET['search'] ?? ''));

$maxPrice = filter_var(
    $_GET['max_price'] ?? null,
    FILTER_VALIDATE_FLOAT
);

$maxPrice = ($maxPrice !== false && $maxPrice > 0)
    ? $maxPrice
    : null;
$pattern = '%' . $search . '%';
$stmt = $db->prepare("
    SELECT
        o.id,
        o.titulli,
        o.pershkrimi,
        o.foto,
        d.id AS destinacioni_id,
        d.emri AS destinacioni,
        d.shteti,
        o.cmimi,
        o.data_nisjes,
        o.data_kthimit,
        o.kapaciteti,
        GREATEST(
            o.kapaciteti - (
                SELECT COALESCE(SUM(r.numri_personave), 0)
                FROM rezervimet r
                WHERE r.oferta_id = o.id
                AND r.statusi IN ('Ne pritje', 'Konfirmuar')
            ), 0
        ) AS vende_lira
    FROM ofertat o
    INNER JOIN destinacionet d ON d.id = o.destinacioni_id
    WHERE o.statusi = 'Aktive'
    AND o.data_nisjes >= CURDATE()
    AND d.statusi = 'Aktiv'
    AND (? IS NULL OR d.id = ?)
    AND (? IS NULL OR o.id = ?)
    AND (o.titulli LIKE ? OR d.emri LIKE ? OR d.shteti LIKE ?)
    AND (? IS NULL OR o.cmimi <= ?)
    ORDER BY o.data_nisjes ASC
");

$stmt->execute([$destinationId, $destinationId, $offerId, $offerId, $pattern, $pattern, $pattern, $maxPrice, $maxPrice]);
$ofertat = $stmt->fetchAll();

page_top('Ofertat turistike');
?>

<div class="section-intro">
    <div>
        <div class="eyebrow dark"> LUNÉA Voyages / OFERTAT </div>
        <h1> Eksploro ofertat turistike </h1>
        <p class="muted">Zgjidh destinacionin tënd të preferuar dhe rezervo udhëtimin tënd të ardhshëm.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="notice error">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<section class="client-offers-catalog">
    <?php if (!$offerId): ?>
        <form method="GET" class="panel client-offer-filters">
            <?php if ($destinationId): ?>
                <input type="hidden" name="destination_id" value="<?= e($destinationId) ?>">
            <?php endif; ?>

            <div class="field">
                <label for="offer-search">Kërko ofertën</label>
                <input id="offer-search" name="search" value="<?= e($search) ?>" placeholder="Destinacioni ose emri i ofertës">
            </div>

            <div class="field">
                <label for="max-price">Çmimi maksimal (€)</label>
                <input id="max-price" type="number" name="max_price" min="1" step="0.01" value="<?= e($maxPrice ?? '') ?>" placeholder="Pa kufizim">
            </div>

            <button class="btn primary" type="submit"><i class="bx bx-search"></i> Kërko</button>
            <a class="btn ghost" href="client_offers.php">Pastro</a>
        </form>
    <?php endif; ?>

    <div class="panel-head">
        <h2><?= $offerId ? 'Rezervo udhëtimin' : 'Ofertat e disponueshme' ?></h2>

        <?php if ($destinationId || $offerId): ?>
            <a class="text-link" href="client_offers.php">Shiko të gjitha ofertat</a>
        <?php else: ?>
            <span class="muted"><?= count($ofertat) ?> oferta</span>
        <?php endif; ?>
    </div>

    <div class="client-offer-grid">
        <?php foreach ($ofertat as $oferta): ?>
            <article class="client-offer-card" id="booking-<?= e($oferta['id']) ?>">
                <a class="client-offer-photo" href="../offer_details.php?id=<?= e($oferta['id']) ?>">
                    <?php if (!empty($oferta['foto'])): ?>
                        <img src="<?= e(BASE_URL . $oferta['foto']) ?>" alt="<?= e($oferta['titulli']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="client-offer-placeholder"><i class="bx bx-image"></i> Pa fotografi</div>
                    <?php endif; ?>
                </a>

                <div class="client-offer-body">
                    <a class="client-offer-location" href="../destinations_details.php?id=<?= e($oferta['destinacioni_id']) ?>">
                        <i class="bx bx-map-pin"></i> <?= e($oferta['destinacioni']) ?>, <?= e($oferta['shteti']) ?>
                    </a>

                    <h3><?= e($oferta['titulli']) ?></h3>

                    <div class="client-offer-meta">
                        <span><i class="bx bx-calendar"></i> <?= date('d.m.Y', strtotime($oferta['data_nisjes'])) ?> – <?= date('d.m.Y', strtotime($oferta['data_kthimit'])) ?></span>
                        <span><i class="bx bx-group"></i> <?= (int)$oferta['vende_lira'] ?> vende të lira</span>
                    </div>
                    
                    <div class="client-offer-bottom">
                        <div class="client-offer-price"><?= number_format((float)$oferta['cmimi'], 2, ',', '.') ?> € <small>/ person</small></div>
                        <?php if ($offerId && $oferta['vende_lira'] > 0): ?>
                            <form method="POST" class="client-offer-booking" action="client_offers.php?offer_id=<?= e($oferta['id']) ?>">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                <input type="hidden" name="oferta_id" value="<?= e($oferta['id']) ?>">
                                <label for="persons-<?= e($oferta['id']) ?>">Numri i personave</label>
                                <input id="persons-<?= e($oferta['id']) ?>" type="number" name="numri_personave" min="1" max="<?= e($oferta['vende_lira']) ?>" value="1" required>
                                <button type="submit" class="btn primary" data-loading="Duke rezervuar...">Rezervo <i class="bx bx-calendar-check"></i></button>
                            </form>
                        <?php elseif ($offerId): ?>
                            <p class="muted">Nuk ka vende të lira.</p>
                        <?php else: ?>
                            <a class="btn primary" href="../offer_details.php?id=<?= e($oferta['id']) ?>">Shiko detajet <i class="bx bx-right-arrow-alt"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (!$ofertat): ?>
        <div class="panel empty">Nuk ka oferta turistike që përputhen me kërkimin.</div>
    <?php endif; ?>
</section>

<?php page_bottom(); ?>
