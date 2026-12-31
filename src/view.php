<?php
$title = match ($action) {
    'add' => 'เพิ่ม' . $config['title'],
    'edit' => 'แก้ไข' . $config['title'],
    'delete' => 'ลบ' . $config['title'],
    default => $config['plural'],
};
$hasEquipment = $entity === 'equipment' || count($equipment) > 0;
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> · ระบบทะเบียนยืมอุปกรณ์</title>
    <link rel="stylesheet" href="/styles.css">
    <script src="/list-search.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="/">
            <span class="brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="M3 8l9-4 9 4v8l-9 4-9-4zm0 0l9 4 9-4m-9 4v8m-4-13 9 4"/>
                </svg>
            </span>
            ระบบทะเบียนยืมอุปกรณ์
        </a>
        <nav aria-label="เมนูหลัก">
            <a href="<?= escape(pageUrl('equipment')) ?>" <?= $entity === 'equipment' ? 'aria-current="page"' : '' ?>>อุปกรณ์</a>
            <a href="<?= escape(pageUrl('loans')) ?>" <?= $entity === 'loans' ? 'aria-current="page"' : '' ?>>รายการยืม</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <?php if ($action !== 'list'): ?>
        <a class="back-link" href="<?= escape(pageUrl($entity)) ?>">← <?= escape($config['plural']) ?></a>
    <?php endif ?>

    <div class="page-heading<?= $action === 'list' ? ' page-heading--list' : '' ?>">
        <div>
            <?php if ($action === 'list'): ?>
                <p class="course">DIT312 · 6703492</p>
            <?php endif ?>
            <h1><?= escape($title) ?></h1>
        </div>
        <?php if ($action === 'list'): ?>
            <a class="button primary" href="<?= escape(pageUrl($entity, 'add')) ?>">+ เพิ่ม<?= escape($config['title']) ?></a>
        <?php endif ?>
    </div>

    <?php if ($message !== ''): ?>
        <p class="notice" role="status"><?= escape($message) ?></p>
    <?php endif ?>

    <?php if ($action === 'list'): ?>
        <?php
        $isEquipment = $entity === 'equipment';
        $secondaryTotal = $isEquipment
            ? array_sum(array_column($rows, 'replacement_value'))
            : count(array_unique(array_column($rows, 'equipment_id')));
        ?>
        <dl class="list-summary">
            <div>
                <dt><?= $isEquipment ? 'อุปกรณ์ทั้งหมด' : 'รายการยืมทั้งหมด' ?></dt>
                <dd><?= number_format(count($rows)) ?></dd>
            </div>
            <div>
                <dt><?= $isEquipment ? 'มูลค่าทดแทนรวม (บาท)' : 'อุปกรณ์ที่มีประวัติยืม' ?></dt>
                <dd><?= number_format($secondaryTotal) ?></dd>
            </div>
        </dl>
        <section class="panel" aria-labelledby="list-title">
            <div class="list-toolbar">
                <h2 id="list-title"><?= $isEquipment ? 'รายละเอียดอุปกรณ์' : 'รายละเอียดการยืม' ?></h2>
                <?php if ($rows): ?>
                    <label class="visually-hidden" for="list-search">ค้นหาข้อมูลในตาราง</label>
                    <input type="search" id="list-search" maxlength="150" autocomplete="off"
                           placeholder="<?= $isEquipment ? 'ค้นหาชื่ออุปกรณ์หรือจุดจัดเก็บ' : 'ค้นหาอุปกรณ์ ผู้ยืม หรือวัตถุประสงค์' ?>">
                    <p class="visually-hidden" id="filter-announcement" role="status"></p>
                <?php endif ?>
            </div>
            <?php if (!$rows): ?>
                <p class="empty">ยังไม่มีข้อมูล</p>
            <?php else: ?>
                <div class="table-scroll" tabindex="0" aria-label="<?= escape($title) ?>">
                <table id="record-table">
                    <thead>
                    <tr>
                        <?php foreach ($fields as [$label]): ?>
                            <th scope="col"><?= escape($label) ?></th>
                        <?php endforeach ?>
                        <th scope="col">จัดการ</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($fields as $key => [, $type]): ?>
                                <?php
                                $value = match ($type) {
                                    'select' => $row['equipment_name'],
                                    'datetime-local' => displayTime($row[$key]),
                                    default => $row[$key],
                                };
                                ?>
                                <td><?= escape($value) ?></td>
                            <?php endforeach ?>
                            <td class="actions">
                                <a href="<?= escape(pageUrl($entity, 'edit', (int) $row['id'])) ?>">แก้ไข</a>
                                <a class="danger-link" href="<?= escape(pageUrl($entity, 'delete', (int) $row['id'])) ?>">ลบ</a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
                </div>
                <p id="no-search-results" class="empty" hidden>ไม่พบรายการที่ตรงกับคำค้น</p>
            <?php endif ?>
        </section>
    <?php elseif ($action === 'delete'): ?>
        <section class="panel form-panel">
            <p>ยืนยันการลบ <strong><?= escape($record['name'] ?? $record['purpose']) ?></strong> หรือไม่</p>
            <?php if (isset($errors['delete'])): ?>
                <p class="error" role="alert"><?= escape($errors['delete']) ?></p>
            <?php endif ?>
            <form method="post" action="<?= escape(pageUrl($entity, $action, $id)) ?>" class="form-actions">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <button class="button danger" type="submit">ยืนยันการลบ</button>
                <a class="button secondary" href="<?= escape(pageUrl($entity)) ?>">ยกเลิก</a>
            </form>
        </section>
    <?php else: ?>
        <section class="panel form-panel">
            <?php if (!$hasEquipment): ?>
                <p class="error">กรุณาเพิ่มอุปกรณ์ก่อนสร้างรายการยืม</p>
                <a class="button primary" href="<?= escape(pageUrl('equipment', 'add')) ?>">เพิ่มอุปกรณ์</a>
            <?php else: ?>
                <form method="post" action="<?= escape(pageUrl($entity, $action, $id)) ?>">
                    <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                    <?php if ($entity === 'loans'): ?>
                        <p class="form-note">ระบุวันและเวลาตามเวลาไทย (UTC+7)</p>
                    <?php endif ?>
                    <?php foreach ($fields as $key => [$label, $type, $limit]): ?>
                        <div class="field">
                            <label for="<?= escape($key) ?>"><?= escape($label) ?></label>
                            <?php $errorAttributes = isset($errors[$key])
                                ? ' aria-invalid="true" aria-describedby="error-' . escape($key) . '"' : ''; ?>
                            <?php if ($type === 'select'): ?>
                                <select id="<?= escape($key) ?>" name="<?= escape($key) ?>" required<?= $errorAttributes ?>>
                                    <option value="">เลือกอุปกรณ์</option>
                                    <?php foreach ($equipment as $item): ?>
                                        <option value="<?= escape($item['id']) ?>" <?= $values[$key] === (string) $item['id'] ? 'selected' : '' ?>>
                                            <?= escape($item['name']) ?> · <?= escape($item['location']) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                            <?php else: ?>
                                <input id="<?= escape($key) ?>" name="<?= escape($key) ?>"
                                       type="<?= escape($type) ?>" value="<?= escape($values[$key]) ?>" required<?= $errorAttributes ?>
                                    <?= $type === 'text' ? 'maxlength="' . escape($limit) . '"' : '' ?>
                                    <?= $type === 'number' ? 'min="1" max="' . escape($limit) . '" step="1"' : '' ?>
                                    <?= $type === 'datetime-local' ? 'min="1000-01-01T00:00" max="9999-12-31T23:59"' : '' ?>>
                            <?php endif ?>
                            <?php if (isset($errors[$key])): ?>
                                <p class="error" id="error-<?= escape($key) ?>"><?= escape($errors[$key]) ?></p>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                    <div class="form-actions">
                        <button class="button primary" type="submit">บันทึก</button>
                        <a class="button secondary" href="<?= escape(pageUrl($entity)) ?>">ยกเลิก</a>
                    </div>
                </form>
            <?php endif ?>
        </section>
    <?php endif ?>
</main>
</body>
</html>
