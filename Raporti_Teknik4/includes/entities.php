<?php
$entities = [
    'destinacionet' => [
        'title' => 'Destinacionet',
        'fields' => [
            'emri' => ['Emri', 'text', true],
            'shteti' => ['Shteti', 'text', true],
            'pershkrimi' => ['Përshkrimi', 'textarea', false],
            'foto' => ['Fotografia', 'file', false],
            'statusi' => ['Statusi', 'enum:Aktiv|Joaktiv', true]
        ],
        'list' => 'SELECT * FROM destinacionet ORDER BY id DESC'
    ],
    'ofertat' => [
    'title' => 'Ofertat turistike',
    'fields' => [
        'destinacioni_id' => ['Destinacioni', 'select:destinacionet:emri', true],
        'titulli' => ['Titulli', 'text', true],
        'pershkrimi' => ['Përshkrimi', 'textarea', false],
        'cmimi' => ['Çmimi për person (€)', 'decimal', true],
        'kapaciteti' => ['Kapaciteti', 'integer', true],
        'data_nisjes' => ['Data e nisjes', 'date', true],
        'data_kthimit' => ['Data e kthimit', 'date', true],
        'vendi_nisjes' => ['Vendi i nisjes', 'text', true],
        'transporti' => ['Transporti', 'enum:Aeroplan|Autobus|Anije|Transport individual', true],
        'akomodimi' => ['Akomodimi', 'text', false],
        'paketa_perfshin' => ['Paketa përfshin', 'textarea', true],
        'paketa_nuk_perfshin' => ['Paketa nuk përfshin', 'textarea', false],
        'foto' => ['Fotografia e ofertës', 'file', false],
        'statusi' => ['Statusi', 'enum:Aktive|Joaktive', true]
    ],
    'list' => 'SELECT o.*, d.emri AS destinacioni FROM ofertat o JOIN destinacionet d ON d.id = o.destinacioni_id ORDER BY o.id DESC'
],
    'rezervimet' => [
        'title' => 'Rezervimet',
        'fields' => [
            'perdoruesi_id' => ['Përdoruesi', 'select:perdoruesit:emri', true],
            'oferta_id' => ['Oferta', 'select:ofertat:titulli', true],
            'numri_personave' => ['Numri i personave', 'integer', true],
            'statusi' => ['Statusi', 'enum:Ne pritje|Konfirmuar|Anuluar', true]
        ],
        'list' => 'SELECT r.*, u.emri AS perdoruesi, o.titulli AS oferta FROM rezervimet r JOIN perdoruesit u ON u.id = r.perdoruesi_id JOIN ofertat o ON o.id = r.oferta_id ORDER BY r.id DESC'
    ],
    'pagesat' => [
        'title' => 'Pagesat',
        'fields' => [
            'rezervimi_id' => ['Rezervimi', 'select:rezervimet:id', true],
            'shuma' => ['Shuma (€)', 'decimal', true],
            'metoda' => ['Metoda', 'enum:Kartelë|Cash|Transfer|Transfer bankar', true],
            'statusi' => ['Statusi', 'enum:Ne pritje|Paguar|Deshtuar', true]
        ],
        'list' => 'SELECT p.*, r.statusi AS rezervimi_status FROM pagesat p JOIN rezervimet r ON r.id = p.rezervimi_id ORDER BY p.id DESC'
    ]
];

function validate_entity(PDO $db, string $entity, array $fields, array $input, bool $fieldErrors = false): array {
    $clean = [];
    $errors = [];

    foreach ($fields as $key => $f) {

        if ($f[1] === 'file') {
            continue;
        }

        if (isset($input[$key]) && !is_scalar($input[$key])) {
            $errors[$key] = 'Vlerë e pavlefshme.';
            continue;
        }
        $v = trim((string)($input[$key] ?? ''));
        $type = $f[1];

        if ($f[2] && $v === '') {
            $errors[$key] = $f[0] . ' është e detyrueshme.';
            continue;
        }

        if ($v === '') {
            $clean[$key] = null;
            continue;
        }

        if (str_starts_with($type, 'select:')) {
            $parts = explode(':', $type);

            if (!ctype_digit($v)) {
                $errors[$key] = 'ID e pavlefshme.';
            } else {
                $s = $db->prepare('SELECT COUNT(*) FROM ' . $parts[1] . ' WHERE id = ?');
                $s->execute([$v]);

                if (!$s->fetchColumn()) {
                    $errors[$key] = $f[0] . ' nuk ekziston.';
                }
            }

            $clean[$key] = (int)$v;
        } elseif ($type === 'integer') {
            if (
                filter_var($v, FILTER_VALIDATE_INT) === false ||
                (int)$v < 0 ||
                ($key === 'numri_personave' && (int)$v < 1)
            ) {
                $errors[$key] = $f[0] . ' duhet të jetë numër i vlefshëm.';
            }

            $clean[$key] = (int)$v;
        } elseif ($type === 'decimal') {
            if (!is_numeric($v) || (float)$v < 0) {
                $errors[$key] = $f[0] . ' duhet të jetë shumë pozitive.';
            }

            $clean[$key] = $v;
        } elseif ($type === 'date') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $v);

            if (!$date || $date->format('Y-m-d') !== $v) {
                $errors[$key] = 'Data nuk është e vlefshme.';
            }

            $clean[$key] = $v;
        } elseif (str_starts_with($type, 'enum:')) {
            if (!in_array($v, explode('|', substr($type, 5)), true)) {
                $errors[$key] = 'Vlerë e pavlefshme për ' . $f[0];
            }

            $clean[$key] = $v;
        } else {
            $clean[$key] = $v;
        }
    }

    if (
        $entity === 'ofertat' &&
        isset($clean['data_nisjes'], $clean['data_kthimit']) &&
        $clean['data_kthimit'] < $clean['data_nisjes']
    ) {
        $errors['data_kthimit'] = 'Data e kthimit nuk mund të jetë para nisjes.';
    }

    return [$clean, $fieldErrors ? $errors : array_values($errors)];
}

// Validimi i programit te udhetimit
function validate_itinerary(array $input, array $clean): array {
    $days = $input['itinerari'] ?? [];
    if (!is_array($days)) return [[], 'Programi nuk është i vlefshëm.'];
    $itinerary = [];
    foreach ($days as $day) {
        if (!is_array($day) || !is_string($day['titulli'] ?? null) || !is_string($day['pershkrimi'] ?? null)) return [[], 'Të dhëna të pavlefshme.'];
        $title = trim($day['titulli']);
        $description = trim($day['pershkrimi']);
        if ($title === '' || $description === '' || mb_strlen($title) > 150) return [[], 'Plotësoni titullin (maksimumi 150 karaktere) dhe përshkrimin.'];
        $itinerary[] = ['titulli' => $title, 'pershkrimi' => $description];
    }
    $total = (new DateTimeImmutable($clean['data_nisjes']))->diff(new DateTimeImmutable($clean['data_kthimit']))->days + 1;
    if ($itinerary && count($itinerary) !== $total) return [[], 'Programi duhet të ketë ' . $total . ' ditë.'];
    return [$itinerary, null];
}

function persist_entity(PDO $db, string $entity, array $fields, array $input, ?int $id, bool $fieldErrors = false, ?int &$savedId = null): array {
    [$clean, $errors] = validate_entity($db, $entity, $fields, $input, $fieldErrors);

    if ($errors) {
        return $errors;
    }

    // Ruajtja e fotografive te destinacioneve dhe ofertave
    if (
        in_array($entity, ['destinacionet', 'ofertat'], true) &&
        isset($input['foto'])
    ) {
        $clean['foto'] = $input['foto'];
    }

    $saveItinerary = $entity === 'ofertat' && isset($input['itinerari_form']);
    if ($saveItinerary) {
        [$itinerary, $error] = validate_itinerary($input, $clean);
        if ($error) return $fieldErrors ? ['itinerari' => $error] : [$error];
    }
    try {
        $db->beginTransaction();
        validate_business_rules($db, $entity, $clean, $id);
        $keys = array_keys($clean);
        if ($id) {
            $sql = 'UPDATE ' . $entity . ' SET ' .
                implode(',', array_map(fn($k) => $k . ' = ?', $keys)) .
                ' WHERE id = ?';

            $params = array_values($clean);
            $params[] = $id;
        } else {
            $sql = 'INSERT INTO ' . $entity .
                ' (' . implode(',', $keys) . ') VALUES (' .
                implode(',', array_fill(0, count($keys), '?')) . ')';

            $params = array_values($clean);
        }

        $db->prepare($sql)->execute($params);
        $savedId = $id ?: (int)$db->lastInsertId();
        if ($saveItinerary) {
            $recordId = $savedId;
            $db->prepare('DELETE FROM itineraret WHERE oferta_id = ?')->execute([$recordId]);
            $stmt = $db->prepare('INSERT INTO itineraret (oferta_id, dita, titulli, pershkrimi) VALUES (?, ?, ?, ?)');
            foreach ($itinerary as $index => $day) {
                $stmt->execute([$recordId, $index + 1, $day['titulli'], $day['pershkrimi']]);
            }
        }
        $db->commit();
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        return $fieldErrors
            ? ['general' => 'Ruajtja dështoi. Ju lutemi, provoni përsëri.']
            : ['Ruajtja dështoi. Kontrolloni lidhjet, vlerat unike dhe kufizimet e databazës.'];
    } catch (RuntimeException $e) {
        if ($db->inTransaction()) $db->rollBack();
        return $fieldErrors ? ['general' => $e->getMessage()] : [$e->getMessage()];
    }

    return [];
}

// Leximi dhe bllokimi i regjistrit gjatë transaksionit
function locked_record(PDO $db, string $table, int $id): array {
    $stmt = $db->prepare('SELECT * FROM ' . $table . ' WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $record = $stmt->fetch();
    if (!$record) {
        throw new RuntimeException('Regjistri nuk ekziston.');
    }
    return $record;
}

// Konvertimi i shumave në centë
function money_cents($value): int {
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', (string)$value)) {
        throw new RuntimeException('Shuma duhet të ketë maksimumi dy shifra pas presjes.');
    }
    $parts = explode('.', (string)$value);
    return (int)$parts[0] * 100 + (int)str_pad($parts[1] ?? '', 2, '0');
}

function occupied_seats(PDO $db, int $offerId, int $exclude = 0): int {
    $stmt = $db->prepare("SELECT numri_personave FROM rezervimet
        WHERE oferta_id = ? AND id <> ? AND statusi IN ('Ne pritje', 'Konfirmuar') FOR UPDATE");
    $stmt->execute([$offerId, $exclude]);
    return (int)array_sum($stmt->fetchAll(PDO::FETCH_COLUMN));
}

function booking_payments(PDO $db, int $bookingId): array {
    $stmt = $db->prepare('SELECT * FROM pagesat WHERE rezervimi_id = ? FOR UPDATE');
    $stmt->execute([$bookingId]);
    return $stmt->fetchAll();
}

// Validimi i rregullave të biznesit
function validate_business_rules(PDO $db, string $entity, array &$clean, ?int $id): void {
    $old = $id ? locked_record($db, $entity, $id) : null;
    if ($entity === 'ofertat') {
        money_cents($clean['cmimi']);
        if ($id && $clean['kapaciteti'] < occupied_seats($db, $id)) {
            throw new RuntimeException('Kapaciteti nuk mund të jetë më i vogël se vendet e rezervuara.');
        }
    }
    if ($entity === 'rezervimet') {
        $client = locked_record($db, 'perdoruesit', (int)$clean['perdoruesi_id']);
        if ((int)$client['roli_id'] !== ROLE_CLIENT) {
            throw new RuntimeException('Zgjidhni një klient të vlefshëm.');
        }
        $offer = locked_record($db, 'ofertat', (int)$clean['oferta_id']);
        $changed = !$old || (int)$old['oferta_id'] !== (int)$clean['oferta_id'];
        $payments = $id ? booking_payments($db, $id) : [];
        if ($old && $old['statusi'] === 'Anuluar') {
            throw new RuntimeException('Rezervimi i anuluar nuk mund të ndryshohet.');
        }
        if ($old && $old['statusi'] === 'Konfirmuar' && $clean['statusi'] === 'Ne pritje') {
            throw new RuntimeException('Rezervimi i konfirmuar nuk mund të kthehet në pritje.');
        }
        if ($payments && ($changed || (int)$old['perdoruesi_id'] !== (int)$clean['perdoruesi_id'])) {
            throw new RuntimeException('Klienti dhe oferta nuk mund të ndryshohen pas regjistrimit të pagesave.');
        }
        $clean['cmimi_per_person'] = $changed ? $offer['cmimi'] : $old['cmimi_per_person'];
        if ($clean['statusi'] !== 'Anuluar') {
            if (($changed || (int)$clean['numri_personave'] > (int)($old['numri_personave'] ?? 0)) &&
                ($offer['statusi'] !== 'Aktive' || $offer['data_nisjes'] < date('Y-m-d'))) {
                throw new RuntimeException('Oferta nuk është e disponueshme.');
            }
            if (occupied_seats($db, (int)$offer['id'], $id ?? 0) + $clean['numri_personave'] > $offer['kapaciteti']) {
                throw new RuntimeException('Nuk ka vende të mjaftueshme.');
            }
        }
        $committed = 0;
        foreach ($payments as $payment) {
            if (in_array($payment['statusi'], ['Paguar', 'Ne pritje'], true)) {
                $committed += money_cents($payment['shuma']);
            }
        }
        if ($committed > money_cents($clean['cmimi_per_person']) * $clean['numri_personave']) {
            throw new RuntimeException('Vlera e rezervimit nuk mund të jetë më e vogël se pagesat e regjistruara.');
        }
        if ($clean['statusi'] === 'Anuluar' && $id) {
            $db->prepare("UPDATE pagesat SET statusi = 'Deshtuar' WHERE rezervimi_id = ? AND statusi = 'Ne pritje'")->execute([$id]);
        }
    }
    if ($entity === 'pagesat') {
        $amount = money_cents($clean['shuma']);
        if ($amount <= 0) {
            throw new RuntimeException('Shuma e pagesës duhet të jetë pozitive.');
        }
        if ($old && $old['statusi'] === 'Paguar') {
            throw new RuntimeException('Pagesat e përfunduara nuk mund të ndryshohen.');
        }
        if ($old && (int)$old['rezervimi_id'] !== (int)$clean['rezervimi_id']) {
            throw new RuntimeException('Rezervimi i lidhur me pagesën nuk mund të ndryshohet.');
        }
        $booking = locked_record($db, 'rezervimet', (int)$clean['rezervimi_id']);
        if ($booking['statusi'] === 'Anuluar') {
            throw new RuntimeException('Nuk lejohen pagesa për rezervime të anuluara.');
        }
        $committed = 0;
        foreach (booking_payments($db, (int)$booking['id']) as $payment) {
            if ((int)$payment['id'] !== $id && in_array($payment['statusi'], ['Paguar', 'Ne pritje'], true)) {
                $committed += money_cents($payment['shuma']);
            }
        }
        if ($clean['statusi'] !== 'Deshtuar' && $committed + $amount > money_cents($booking['cmimi_per_person']) * $booking['numri_personave']) {
            throw new RuntimeException('Pagesa tejkalon shumën e mbetur të rezervimit.');
        }
    }
}

// Fshirja me mbrojtje të historikut financiar
function delete_entity(PDO $db, string $entity, int $id): bool {
    global $entities;
    if (!isset($entities[$entity])) {
        throw new RuntimeException('Moduli nuk ekziston.');
    }
    try {
        $db->beginTransaction();
        $record = locked_record($db, $entity, $id);
        if ($entity === 'pagesat' && $record['statusi'] === 'Paguar') {
            throw new RuntimeException('Pagesat e përfunduara nuk mund të fshihen.');
        }
        if ($entity === 'rezervimet' && booking_payments($db, $id)) {
            throw new RuntimeException('Rezervimi ka histori pagesash.');
        }
        if ($entity === 'ofertat' || $entity === 'destinacionet') {
            $sql = $entity === 'ofertat' ? 'SELECT id FROM rezervimet WHERE oferta_id = ? FOR UPDATE' : 'SELECT id FROM ofertat WHERE destinacioni_id = ? FOR UPDATE';
            $stmt = $db->prepare($sql);
            $stmt->execute([$id]);
            if ($stmt->fetch()) {
                throw new RuntimeException('Regjistri ka të dhëna të lidhura.');
            }
        }
        $stmt = $db->prepare('DELETE FROM ' . $entity . ' WHERE id = ?');
        $stmt->execute([$id]);
        $deleted = $stmt->rowCount() > 0;
        $db->commit();
        return $deleted;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
