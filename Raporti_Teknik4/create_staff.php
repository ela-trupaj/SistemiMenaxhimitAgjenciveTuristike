<?php
declare(strict_types=1);

require 'includes/bootstrap.php';

// Vetem administratori mund ta hape kete faqe
require_admin();

require 'includes/layout.php';

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim((string)($_POST['emri'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['fjalekalimi'] ?? '');
    $confirmPassword = (string)($_POST['konfirmo_fjalekalimin'] ?? '');

    $nameParts = preg_split('/\s+/u', $name, 2);
    $firstName = $nameParts[0] ?? '';
    $lastName = $nameParts[1] ?? '';

    // Validimi i te dhenave
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Emri duhet te kete nga 1 deri ne 100 karaktere.';
    } elseif ($firstName === '' || $lastName === '') {
        $errors[] = 'Shkruaj emrin dhe mbiemrin.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Shkruaj nje email te vlefshem.';
    } elseif (!preg_match('/^[a-z0-9._-]{1,64}@staf\.com$/', $email)) {
        $errors[] = 'Emaili duhet te perfundoje me @staf.com.';
    }

    if (strlen($password) < 12) {
        $errors[] = 'Fjalekalimi duhet te kete te pakten 12 karaktere.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Fjalekalimi nuk mund te kaloje 72 bajte.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Fjalekalimet nuk perputhen.';
    }

    // Kontrollo nese email-i ekziston
    if (!$errors) {
        $stmt = $db->prepare('SELECT id FROM perdoruesit WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$email]);

        if ($stmt->fetchColumn()) {
            $errors[] = 'Ky email eshte i regjistruar.';
        }
    }

    // Regjistro perdoruesin me rolin Staf
    if (!$errors) {
        try {
            $stmt = $db->prepare(
                'INSERT INTO perdoruesit
                (emri, mbiemri, email, fjalekalimi, roli_id)
                VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $firstName,
                $lastName,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                ROLE_STAFF
            ]);

            flash('Llogaria e stafit u krijua me sukses!', 'ok');
            redirect('dashboard.php');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Llogaria nuk u krijua. Kontrollo te dhenat dhe provo perseri.';
        }
    }
}

page_top('Shto anëtar të stafit');
?>

<div class="section-intro">
    <div>
        <div class="eyebrow dark">LUNÉA Voyages / STAFI</div>
        <h1>Shto anëtar të stafit</h1>
        <p class="muted">Regjistro një anëtar të ri të stafit të agjencisë.</p>
    </div>

    <a class="btn" href="dashboard.php">
        <i class="bx bx-arrow-back"></i>
        Kthehu te paneli
    </a>
</div>

<div class="panel" style="max-width: 650px; padding: 30px;">

    <h2>Të dhënat e llogarisë</h2>

    <?php if ($errors): ?>
        <div role="alert" style="background: #fff0f0; color: #9b2020; padding: 15px; border-radius: 10px; margin: 20px 0;">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="create_staff.php" class="staff-form">

        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

        <div style="margin: 20px 0;">
            <label for="emri">Emri dhe mbiemri</label>
            <input id="emri" type="text" name="emri" value="<?= e($name) ?>" placeholder="Vendosni emrin dhe mbiemrin" maxlength="100" required style="width: 100%; padding: 12px; margin-top: 8px;">
        </div>

        <div style="margin: 20px 0;">
            <label for="email">Adresa e emailit</label>
            <input id="email" type="email" name="email" value="<?= e($email) ?>" placeholder="emri.mbiemri@staf.com" maxlength="73" pattern="[a-zA-Z0-9._\-]{1,64}@staf\.com" required style="width: 100%; padding: 12px; margin-top: 8px;">
        </div>

        <div style="margin: 20px 0;">
            <label for="fjalekalimi">Fjalëkalimi</label>
            <input id="fjalekalimi" type="password" name="fjalekalimi" placeholder="Të paktën 12 karaktere" minlength="12" maxlength="72" autocomplete="new-password" required style="width: 100%; padding: 12px; margin-top: 8px;">
        </div>

        <div style="margin: 20px 0;">
            <label for="konfirmo_fjalekalimin">Konfirmo fjalëkalimin</label>
            <input id="konfirmo_fjalekalimin" type="password" name="konfirmo_fjalekalimin" placeholder="Konfirmo fjalëkalimin" minlength="12" maxlength="72" autocomplete="new-password" required style="width: 100%; padding: 12px; margin-top: 8px;">
        </div>

        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <button class="btn primary" type="submit" data-loading="Duke krijuar...">
                <i class="bx bx-user-plus"></i>
                Krijo llogarinë
            </button>

            <a class="btn" href="dashboard.php">Anulo</a>
        </div>

    </form>
</div>

<?php page_bottom(); ?>