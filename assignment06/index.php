<?php
header('Content-Type: text/html; charset=UTF-8');

$courses = [
    'web_dev' => ['label' => 'Web Development', 'rate' => 500],
    'data_analytics' => ['label' => 'Data Analytics', 'rate' => 700],
    'ai' => ['label' => 'Artificial Intelligence', 'rate' => 900],
    'cybersecurity' => ['label' => 'Cybersecurity', 'rate' => 800],
];

$values = [
    'applicant_code' => '',
    'full_name' => '',
    'email' => '',
    'course' => '',
    'days' => '',
];

$errors = [];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$totalFee = 0;
$isValid = false;

if ($isPost) {
    foreach (array_keys($values) as $key) {
        $raw = $_POST[$key] ?? '';
        if (!is_string($raw)) {
            $errors[$key] = 'ชนิดข้อมูลไม่ถูกต้อง';
        } else {
            $values[$key] = trim($raw);
        }
    }

    if (!isset($errors['applicant_code'])) {
        if ($values['applicant_code'] === '') {
            $errors['applicant_code'] = 'กรุณากรอกรหัสผู้สมัคร';
        } elseif (preg_match('/\ATR[0-9]{3}\z/', $values['applicant_code']) !== 1) {
            $errors['applicant_code'] = 'รหัสผู้สมัครต้องขึ้นต้นด้วย TR ตามด้วยตัวเลข 3 หลัก';
        }
    }

    if (!isset($errors['full_name'])) {
        $name = $values['full_name'];
        if ($name === '') {
            $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
        } elseif (preg_match('//u', $name) !== 1) {
            $errors['full_name'] = 'ข้อความต้องเป็น UTF-8 ที่ถูกต้อง';
        } else {
            $length = function_exists('mb_strlen')
                ? mb_strlen($name, 'UTF-8')
                : preg_match_all('/./us', $name);
            if ($length === false || $length > 100) {
                $errors['full_name'] = 'ชื่อ-นามสกุลต้องไม่เกิน 100 อักขระ';
            }
        }
    }

    if (!isset($errors['email'])) {
        if ($values['email'] === '') {
            $errors['email'] = 'กรุณากรอกอีเมล';
        } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }
    }

    if (!isset($errors['course'])) {
        if (!array_key_exists($values['course'], $courses)) {
            $errors['course'] = 'กรุณาเลือกหลักสูตรที่กำหนด';
        }
    }

    if (!isset($errors['days'])) {
        if ($values['days'] === '') {
            $errors['days'] = 'กรุณากรอกจำนวนวันที่อบรม';
        } elseif (preg_match('/\A[1-3]\z/', $values['days']) !== 1) {
            $errors['days'] = 'จำนวนวันต้องอยู่ระหว่าง 1-3 วัน';
        }
    }

    $isValid = count($errors) === 0;
    if ($isValid) {
        $rate = $courses[$values['course']]['rate'];
        $daysInt = (int) $values['days'];
        $totalFee = $rate * $daysInt;
    }
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="card">
    <h1>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</h1>

    <div class="demo-bar" aria-label="ปุ่มช่วยทดสอบ">
        <span class="demo-label">โหมดช่วยตรวจ (กรอกอัตโนมัติ):</span>
        <button type="button" class="demo-btn" onclick="fillCase('valid')">
            เคส 1: ข้อมูลถูก (1,000 บาท)
        </button>
        <button type="button" class="demo-btn" onclick="fillCase('invalid')">
            เคส 2: ผิดหลายช่อง
        </button>
        <button type="button" class="demo-btn" onclick="fillCase('xss')">
            เคส 3: Escaping (&lt;b&gt;)
        </button>
        <button type="button" class="demo-btn demo-clear" onclick="fillCase('clear')">
            ล้างฟอร์ม
        </button>
    </div>

    <?php if ($isPost && !$isValid) { ?>
        <p class="error-banner">กรุณาแก้ไขข้อมูลที่ไม่ถูกต้อง</p>
    <?php } ?>

    <?php if ($isValid) { ?>
        <section class="notice">
            <h2>ข้อมูลลงทะเบียนผ่านการตรวจสอบ</h2>
            <p><strong>รหัสผู้สมัคร:</strong> <?php echo e($values['applicant_code']); ?></p>
            <p><strong>ชื่อ-นามสกุล:</strong> <?php echo e($values['full_name']); ?></p>
            <p><strong>อีเมล:</strong> <?php echo e($values['email']); ?></p>
            <p><strong>หลักสูตร:</strong> <?php echo e($courses[$values['course']]['label']); ?></p>
            <p><strong>จำนวนวัน:</strong> <?php echo e($values['days']); ?></p>
            <p><strong>ค่าลงทะเบียนทั้งหมด:</strong> <?php echo e(number_format($totalFee, 2)); ?> บาท</p>
        </section>
    <?php } ?>

    <form action="index.php" method="post" novalidate>
        <label for="applicant_code">รหัสผู้สมัคร</label>
        <input type="text" id="applicant_code" name="applicant_code" value="<?php echo e($values['applicant_code']); ?>">
        <?php if (isset($errors['applicant_code'])) { ?>
            <p class="error"><?php echo e($errors['applicant_code']); ?></p>
        <?php } ?>

        <label for="full_name">ชื่อ-นามสกุล</label>
        <input type="text" id="full_name" name="full_name" value="<?php echo e($values['full_name']); ?>">
        <?php if (isset($errors['full_name'])) { ?>
            <p class="error"><?php echo e($errors['full_name']); ?></p>
        <?php } ?>

        <label for="email">อีเมล</label>
        <input type="email" id="email" name="email" value="<?php echo e($values['email']); ?>">
        <?php if (isset($errors['email'])) { ?>
            <p class="error"><?php echo e($errors['email']); ?></p>
        <?php } ?>

        <label for="course">หลักสูตรอบรม</label>
        <select id="course" name="course">
            <option value="">-- เลือกหลักสูตร --</option>
            <?php foreach ($courses as $key => $info) { ?>
                <option value="<?php echo e($key); ?>" <?php if ($values['course'] === $key) { echo 'selected'; } ?>>
                    <?php echo e($info['label']); ?> (<?php echo e((string) $info['rate']); ?> บาท/วัน)
                </option>
            <?php } ?>
        </select>
        <?php if (isset($errors['course'])) { ?>
            <p class="error"><?php echo e($errors['course']); ?></p>
        <?php } ?>

        <label for="days">จำนวนวันที่อบรม</label>
        <input type="text" id="days" name="days" inputmode="numeric" value="<?php echo e($values['days']); ?>">
        <?php if (isset($errors['days'])) { ?>
            <p class="error"><?php echo e($errors['days']); ?></p>
        <?php } ?>

        <button type="submit">ลงทะเบียน</button>
    </form>

    <footer class="ai-note">
        <p><strong>เครื่องมือ Generative AI ที่ใช้ช่วยพัฒนา:</strong> <?php echo e('Gemini'); ?></p>
    </footer>
</main>

<script>
function fillCase(type) {
    const code = document.getElementById('applicant_code');
    const name = document.getElementById('full_name');
    const email = document.getElementById('email');
    const course = document.getElementById('course');
    const days = document.getElementById('days');

    if (type === 'valid') {
        code.value = 'TR001';
        name.value = 'สมชาย ใจดี';
        email.value = 'somchai@example.com';
        course.value = 'web_dev';
        days.value = '2';
    } else if (type === 'invalid') {
        code.value = 'AB001';
        name.value = 'สมชาย ใจดี';
        email.value = 'somchai@';
        course.value = 'web_dev';
        days.value = '4';
    } else if (type === 'xss') {
        code.value = 'TR001';
        name.value = '<b>Somchai</b>';
        email.value = 'somchai@example.com';
        course.value = 'web_dev';
        days.value = '2';
    } else {
        code.value = '';
        name.value = '';
        email.value = '';
        course.value = '';
        days.value = '';
    }
}
</script>
</body>
</html>