<?php
// admin.php - Admin Interface for Student Results System
session_start();

// Hardcoded Credentials
$ADMIN_USER = 'admin';
$ADMIN_PASS = 'admin123';

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';
    if ($user === $ADMIN_USER && $pass === $ADMIN_PASS) {
        $_SESSION['logged_in'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
}

// Check Auth
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

// Handle File Upload
$upload_message = '';
$upload_status = ''; // success or danger

if ($is_logged_in && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $grade = $_POST['grade'] ?? '';

    if (!in_array($grade, ['first', 'second'])) {
        $upload_message = "يرجى اختيار الصف الدراسي بشكل صحيح.";
        $upload_status = 'danger';
    } elseif (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {

        $uploadDir = __DIR__ . '/uploads/';
        // Ensure uploads dir exists (just in case)
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $extension = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['xls', 'xlsx'])) {
            $upload_message = "يرجى تحميل ملف Excel بصيغة .xlsx أو .xls فقط.";
            $upload_status = 'danger';
        } else {
            // Determine filename based on grade
            // Store as {grade}.{ext} e.g. first_grade.xls or first_grade.xlsx
            // First, delete ANY existing file for this grade to avoid confusion
            $baseName = ($grade === 'first' ? 'first_grade' : 'second_grade');

            // Cleanup old files
            array_map('unlink', glob($uploadDir . $baseName . '.*'));

            $targetFile = $uploadDir . $baseName . '.' . $extension;

            if (move_uploaded_file($_FILES['excel_file']['tmp_name'], $targetFile)) {
                $upload_message = "تم رفع الملف بنجاح للصف " . ($grade === 'first' ? 'الأول' : 'الثاني');
                $upload_status = 'success';
            } else {
                $upload_message = "حدث خطأ أثناء رفع الملف.";
                $upload_status = 'danger';
            }
        }
    } else {
        $upload_message = "حدث خطأ في الملف المرفوع.";
        $upload_status = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام النتائج</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="container">
        <div class="header">
            <h1>لوحة تحكم المسؤول</h1>
            <p>إدارة ملفات نتائج الطلاب</p>
        </div>

        <?php if (!$is_logged_in): ?>
            <!-- Login Form -->
            <div class="card">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="username">اسم المستخدم</label>
                        <input type="text" id="username" name="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" name="login" class="btn">تسجيل الدخول</button>
                </form>
            </div>
        <?php else: ?>
            <!-- Upload Form -->
            <div class="card">
                <div style="text-align: left; margin-bottom: 20px;">
                    <a href="?logout" class="btn btn-secondary" style="width: auto;">تسجيل الخروج</a>
                </div>

                <?php if ($upload_message): ?>
                    <div class="alert alert-<?php echo $upload_status; ?>"><?php echo htmlspecialchars($upload_message); ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="grade">اختر الصف الدراسي</label>
                        <select name="grade" id="grade" class="form-control" required>
                            <option value="" disabled selected>-- اختر الصف --</option>
                            <option value="first">الصف الأول</option>
                            <option value="second">الصف الثاني</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="excel_file">ملف النتائج (Excel .xlsx)</label>
                        <div class="alert alert-success" style="font-size: 0.9em; text-align: right;">
                            <strong>تنسيق الملف المطلوب:</strong><br>
                            العمود B: رقم الجلوس<br>
                            العمود C: اسم الطالب<br>
                            العمود E وما بعده: درجات المواد<br>
                            (يجب أن تكون أسماء المواد في الصف الرابع)
                        </div>
                        <input type="file" id="excel_file" name="excel_file" class="form-control" accept=".xlsx, .xls" required>
                    </div>

                    <button type="submit" class="btn">رفع النتيجة</button>
                </form>
            </div>

            <div style="text-align: center; margin-top: 20px;">
                <a href="index.php">الذهاب لصفحة الطلاب</a>
            </div>
        <?php endif; ?>

        <div class="footer">
            &copy; <?php echo date('Y'); ?> نظام عرض النتائج. جميع الحقوق محفوظة.
        </div>
    </div>

</body>

</html>