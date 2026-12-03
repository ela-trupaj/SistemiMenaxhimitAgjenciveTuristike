<?php
declare(strict_types=1);

function page_top(string $title): void
{
    $user = current_user();
    $roleId = (int)($user['roli_id'] ?? 0);
    $baseUrl = BASE_URL;

    // Identifikimi i rolit
    $roleName = match ($roleId) {
        ROLE_ADMIN => 'Administrator',
        ROLE_STAFF => 'Staf',
        ROLE_CLIENT => 'Klient',
        default => 'Përdorues'
    };

    $isAdmin = $roleId === ROLE_ADMIN;
    $isStaff = $roleId === ROLE_STAFF;
    $isClient = $roleId === ROLE_CLIENT;

    // Titulli i panelit sipas rolit
    $panelTitle = match ($roleId) {
        ROLE_ADMIN => 'Paneli i administrimit',
        ROLE_STAFF => 'Paneli i stafit',
        ROLE_CLIENT => 'Paneli i klientit',
        default => 'Paneli'
    };

    // Faqja kryesore sipas rolit
    $homeLink = match ($roleId) {
        ROLE_ADMIN => $baseUrl . 'admin/admin.php',
        ROLE_STAFF => $baseUrl . 'staff/staff.php',
        ROLE_CLIENT => $baseUrl . 'client/client.php',
        default => $baseUrl . 'index.php'
    };

    $homeLabel = match ($roleId) {
        ROLE_ADMIN => 'Përmbledhja',
        ROLE_STAFF => 'Përmbledhja',
        ROLE_CLIENT => 'Ballina',
        default => 'Paneli'
    };

    // Identifikimi i faqes dhe modulit aktiv
    $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $currentEntity = $_GET['entity'] ?? '';
    $homePage = basename($homeLink);

    // Kontrollimi i linkut aktiv
    $isActive = function (string $page, string $entity = '') use ($currentPage, $currentEntity): string {
        if ($currentPage !== $page) {
            return '';
        }

        if ($entity !== '' && $currentEntity !== $entity) {
            return '';
        }

        return 'active';
    };
?>

<!DOCTYPE html>
<html lang="sq">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · LUNÉA Voyages</title>

    <!-- CSS Link -->
    <link rel="stylesheet" href="<?= e($baseUrl) ?>assets/css/dashboard.css">

    <!-- CSS sipas rolit -->
    <?php if ($isAdmin): ?>
        <link rel="stylesheet" href="<?= e($baseUrl) ?>admin/admin.css">
    <?php elseif ($isStaff): ?>
        <link rel="stylesheet" href="<?= e($baseUrl) ?>staff/staff.css">
    <?php elseif ($isClient): ?>
        <link rel="stylesheet" href="<?= e($baseUrl) ?>client/client.css">
    <?php endif; ?>

    <!-- Boxicons Link -->
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
</head>

<body>

<div class="app">

    <!-- Sidebar -->
    <aside class="sidebar" id="dashboard-sidebar">
        <div class="brand">
            <div>
                <b>LUNÉA Voyages<span class="accent">.</span></b>
                <small>TRAVEL MANAGEMENT</small>
            </div>
        </div>

        <nav>
            <!-- Faqja kryesore sipas rolit -->
            <a href="<?= e($homeLink) ?>" class="<?= $isActive($homePage) ?>">
                <i class="bx bx-grid-alt"></i>
                <span><?= e($homeLabel) ?></span>
            </a>

            <!-- Modulet e Administratorit -->
            <?php if ($isAdmin): ?>
                <div class="nav-label">MENAXHIMI</div>

                <a href="<?= e($baseUrl) ?>admin/admin_destinations.php" class="<?= $isActive('admin_destinations.php') ?: $isActive('destinations_details.php') ?>">
                    <i class="bx bx-map-pin"></i>
                    <span>Destinacionet</span>
                </a>

                <a href="<?= e($baseUrl) ?>admin/admin_offers.php" class="<?= $isActive('admin_offers.php') ?: $isActive('offer_details.php') ?>">
                    <i class="bx bx-purchase-tag-alt"></i>
                    <span>Ofertat turistike</span>
                </a>

                <a href="<?= e($baseUrl) ?>admin/admin_bookings.php" class="<?= $isActive('admin_bookings.php') ?: $isActive('reservation_details.php') ?>">
                    <i class="bx bx-calendar-check"></i>
                    <span>Rezervimet</span>
                </a>

                <a href="<?= e($baseUrl) ?>admin/admin_payments.php" class="<?= $isActive('admin_payments.php') ?: $isActive('payment_details.php') ?>">
                    <i class="bx bx-credit-card"></i>
                    <span>Pagesat</span>
                </a>

                <div class="nav-label">ADMINISTRIMI</div>

                <a href="<?= e($baseUrl) ?>admin/admin_staff.php" class="<?= $isActive('admin_staff.php') ?>">
                    <i class="bx bx-group"></i>
                    <span>Menaxhimi i stafit</span>
                </a>
            <?php endif; ?>

            <!-- Modulet e Stafit -->
            <?php if ($isStaff): ?>
                <div class="nav-label">MENAXHIMI</div>

                <a href="<?= e($baseUrl) ?>staff/staff_destinations.php" class="<?= $isActive('staff_destinations.php') ?: $isActive('destinations_details.php') ?>">
                    <i class="bx bx-map-pin"></i>
                    <span>Destinacionet</span>
                </a>

                <a href="<?= e($baseUrl) ?>staff/staff_offers.php" class="<?= $isActive('staff_offers.php') ?: $isActive('offer_details.php') ?>">
                    <i class="bx bx-purchase-tag-alt"></i>
                    <span>Ofertat turistike</span>
                </a>

                <a href="<?= e($baseUrl) ?>staff/staff_bookings.php" class="<?= $isActive('staff_bookings.php') ?: $isActive('reservation_details.php') ?>">
                    <i class="bx bx-calendar-check"></i>
                    <span>Rezervimet</span>
                </a>

                <a href="<?= e($baseUrl) ?>staff/staff_payments.php" class="<?= $isActive('staff_payments.php') ?: $isActive('payment_details.php') ?>">
                    <i class="bx bx-credit-card"></i>
                    <span>Pagesat</span>
                </a>
            <?php endif; ?>

            <!-- Modulet e Klientit -->
            <?php if ($isClient): ?>
                <div class="nav-label">UDHËTIMET</div>

                <a href="<?= e($baseUrl) ?>client/client_destinations.php" class="<?= $isActive('client_destinations.php') ?: $isActive('destinations_details.php') ?>">
                    <i class="bx bx-map-pin"></i>
                    <span>Destinacionet</span>
                </a>

                <a href="<?= e($baseUrl) ?>client/client_offers.php" class="<?= $isActive('client_offers.php') ?: $isActive('offer_details.php') ?>">
                    <i class="bx bx-purchase-tag-alt"></i>
                    <span>Ofertat turistike</span>
                </a>

                <a href="<?= e($baseUrl) ?>client/client_bookings.php" class="<?= $isActive('client_bookings.php') ?>">
                    <i class="bx bx-calendar-check"></i>
                    <span>Rezervimet e mia</span>
                </a>

                <a href="<?= e($baseUrl) ?>client/client_payments.php" class="<?= $isActive('client_payments.php') ?>">
                    <i class="bx bx-credit-card"></i>
                    <span>Pagesat e mia</span>
                </a>

                <div class="nav-label">LLOGARIA IME</div>

                <a href="<?= e($baseUrl) ?>client/client_profile.php" class="<?= $isActive('client_profile.php') ?>">
                    <i class="bx bx-user-circle"></i>
                    <span>Profili im</span>
                </a>
            <?php endif; ?>
        </nav>

        <!-- Te dhenat e perdoruesit -->
        <div class="side-bottom">
            <div class="avatar">
                <?= e(mb_substr($user['emri'] ?? 'U', 0, 1)) ?>
            </div>

            <div>
                <b><?= e($user['emri'] ?? 'Përdorues') ?></b>
                <small><?= e($roleName) ?></small>
            </div>
        </div>

        <!-- Logout per te gjitha rolet -->
        <form method="POST" action="<?= e($baseUrl) ?>logout.php">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

            <button type="submit" class="logout">
                Dil nga sistemi
                <i class="bx bx-log-out"></i>
            </button>
        </form>
    </aside>

    <!-- Permbajtja kryesore -->
    <main class="main">
        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <!-- Topbar -->
        <header class="topbar">
            <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Hap menynë" aria-controls="dashboard-sidebar" aria-expanded="false">
                <i class="bx bx-menu"></i>
            </button>

            <span>
                <?= e($panelTitle) ?>
                <span class="slash">/</span>
                <?= e($title) ?>
            </span>

            <span class="top-pill">
                <span class="dot"></span>
                Sistemi aktiv
            </span>
        </header>

        <!-- Permbajtja e faqes -->
        <div class="content">

            <!-- Mesazhet e sistemit -->
            <?php if (isset($_SESSION['flash'])): ?>
                <?php
                [$message, $kind] = $_SESSION['flash'];
                unset($_SESSION['flash']);
                ?>

                <div class="notice <?= e($kind) ?>">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>
<?php
}

function page_bottom(): void
{
    $baseUrl = BASE_URL;
?>

            <!-- Footer -->
            <footer class="footer">
                © <?= date('Y') ?> LUNÉA Voyages. Të gjitha të drejtat e rezervuara.
            </footer>
        </div>
    </main>
</div>

<!-- JavaScript -->
<script src="<?= e($baseUrl) ?>assets/auth.js"></script>

</body>
</html>

<?php
}
?>
