<?php

declare(strict_types=1);

const ENTITIES = [
    'equipment' => [
        'title' => 'อุปกรณ์',
        'plural' => 'ทะเบียนอุปกรณ์',
        'fields' => [
            'name' => ['ชื่ออุปกรณ์', 'text', 100],
            'location' => ['จุดจัดเก็บ', 'text', 150],
            'replacement_value' => ['มูลค่าทดแทน (บาท)', 'number', 2147483647],
        ],
        'list' => 'SELECT id, name, location, replacement_value FROM equipment ORDER BY name, id',
    ],
    'loans' => [
        'title' => 'รายการยืม',
        'plural' => 'รายการยืมอุปกรณ์',
        'fields' => [
            'equipment_id' => ['อุปกรณ์', 'select', 0],
            'borrower' => ['ชื่อผู้ยืม', 'text', 100],
            'purpose' => ['วัตถุประสงค์', 'text', 200],
            'borrowed_at' => ['เวลารับอุปกรณ์', 'datetime-local', 0],
            'due_at' => ['กำหนดคืน', 'datetime-local', 0],
        ],
        'list' => 'SELECT b.*, r.name AS equipment_name FROM loans b
                   JOIN equipment r ON r.id = b.equipment_id ORDER BY b.borrowed_at DESC, b.id DESC',
    ],
];

function database(): PDO
{
    return new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_NAME')),
        (string) getenv('DB_USER'),
        (string) getenv('DB_PASSWORD'),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    );
}

function query(PDO $pdo, string $sql, array $parameters = []): PDOStatement
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function escape(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $input, string $key): string
{
    return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
}

function positiveInteger(string $value, int $max = 4294967295): int|false
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
}

function loanTime(string $value): ?string
{
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D', $value)) {
        return null;
    }
    $format = 'Y-m-d\TH:i';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
    if (!$date || $date->format($format) !== $value || (int) $date->format('Y') < 1000) {
        return null;
    }
    return $date->format('Y-m-d H:i:s');
}

function validate(PDO $pdo, array $fields, array $input): array
{
    $values = [];
    $data = [];
    $errors = [];

    foreach ($fields as $key => [$label, $type, $limit]) {
        $value = $values[$key] = field($input, $key);
        switch ($type) {
            case 'text':
                if ($value === '' || !preg_match('//u', $value) || preg_match('/[\x00-\x1F\x7F]/', $value)
                    || strlen($value) > $limit * 4 || preg_match_all('/./us', $value) > $limit) {
                    $errors[$key] = "กรุณากรอก{$label} ความยาว 1–{$limit} ตัวอักษร";
                }
                $data[$key] = $value;
                break;
            case 'number':
                $data[$key] = positiveInteger($value, $limit);
                if ($data[$key] === false) {
                    $errors[$key] = "{$label}ต้องเป็นจำนวนเต็มตั้งแต่ 1 ถึง {$limit}";
                }
                break;
            case 'select':
                $data[$key] = positiveInteger($value);
                if ($data[$key] === false
                    || !query($pdo, 'SELECT 1 FROM equipment WHERE id = ?', [$data[$key]])->fetchColumn()) {
                    $errors[$key] = 'กรุณาเลือกอุปกรณ์ที่มีอยู่ในระบบ';
                }
                break;
            case 'datetime-local':
                $data[$key] = loanTime($value);
                if ($data[$key] === null) {
                    $errors[$key] = "กรุณาระบุ{$label}ให้ถูกต้อง";
                }
                break;
        }
    }

    if (isset($data['borrowed_at'], $data['due_at']) && $data['due_at'] <= $data['borrowed_at']) {
        $errors['due_at'] = 'กำหนดคืนต้องอยู่หลังเวลารับอุปกรณ์';
    }

    return [$values, $data, $errors];
}

function pageUrl(string $entity, string $action = 'list', ?int $id = null): string
{
    return '/?' . http_build_query(array_filter(
        ['entity' => $entity, 'action' => $action, 'id' => $id],
        static fn ($value) => $value !== null,
    ));
}

function redirectToList(string $entity, string $message): never
{
    $_SESSION['message'] = $message;
    header('Location: ' . pageUrl($entity), true, 303);
    exit;
}

function failRequest(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $message;
    exit;
}

function displayTime(string $value): string
{
    return substr($value, 0, 16);
}
