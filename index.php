<?php
// index.php - Student Search Interface
require_once __DIR__ . '/vendor/SimpleXLSX.php';
require_once __DIR__ . '/vendor/SimpleXLS.php';

use Shuchkin\SimpleXLSX;
use Shuchkin\SimpleXLS;

$result = null;
$error_msg = null;

// Search Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $seat_no = trim($_POST['seat_no'] ?? '');
    $grade = $_POST['grade'] ?? '';

    if (empty($seat_no) || empty($grade)) {
        $error_msg = "يرجى إدخال رقم الجلوس واختيار الصف.";
    } else {
        $baseName = ($grade === 'first' ? 'first_grade' : 'second_grade');
        $filePathXlsx = __DIR__ . '/uploads/' . $baseName . '.xlsx';
        $filePathXls = __DIR__ . '/uploads/' . $baseName . '.xls';

        $filePath = null;
        $parser = null;

        if (file_exists($filePathXlsx)) {
            $filePath = $filePathXlsx;
            $parser = 'SimpleXLSX';
        } elseif (file_exists($filePathXls)) {
            $filePath = $filePathXls;
            $parser = 'SimpleXLS';
        }

        if (!$filePath) {
            $error_msg = "لم يتم رفع نتائج لهذا الصف حتى الآن.";
        } else {
            // Parse Excel
            $xlsx = ($parser === 'SimpleXLSX')
                ? SimpleXLSX::parse($filePath)
                : SimpleXLS::parse($filePath);

            if ($xlsx) {
                $found = false;
                $rows = $xlsx->rows();

                if (!empty($rows)) {
                    // Extract Headers from Row 3
                    $headerRowIndex = 3;
                    if (isset($rows[$headerRowIndex])) {
                        $headers = $rows[$headerRowIndex];
                    } else {
                        $headers = []; // Fallback
                    }

                    // Search for student
                    foreach ($rows as $index => $row) {
                        if ($index <= $headerRowIndex) continue; // Skip headers and metadata

                        // Check Seat Number (Column B -> Index 1)
                        // Cast to string for safe comparison
                        if (isset($row[1]) && (string)$row[1] === $seat_no) {
                            $found = true;

                            // Build Result Data
                            $subjects = [];
                            $total_score = 0;
                            $max_total_guess = 0; // Just for counting subjects * 100? Or just sum valid numbers

                            // Iterate columns starting from E (Index 4)
                            $colCount = count($row);
                            for ($i = 4; $i < $colCount; $i++) {
                                $subjectName = $headers[$i] ?? "مادة $i";
                                $score = $row[$i];

                                // Only add if subject name is not empty
                                if (!empty(trim($subjectName))) {
                                    $subjects[] = [
                                        'name' => $subjectName,
                                        'score' => $score
                                    ];
                                    if (is_numeric($score)) {
                                        $total_score += $score;
                                    }
                                }
                            }

                            $result = [
                                'name' => $row[2], // Name is now in column C (Index 2)
                                'seat_no' => $row[1], // Seat number is now in column B (Index 1)
                                'subjects' => $subjects,
                                'total' => $total_score
                            ];
                            break;
                        }
                    }
                }

                if (!$found) {
                    $error_msg = "رقم الجلوس غير موجود في الصف المحدد.";
                }
            } else {
                $error_msg = SimpleXLSX::parseError();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نتيجة الطلاب</title>
    <link rel="stylesheet" href="style.css">
    <style>
        @media print {
            .no-print {
                display: none;
            }

            .card {
                box-shadow: none;
                border: 1px solid #ccc;
            }
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="header">
            <h1>نظام الاستعلام عن النتائج</h1>
            <p>مدرسة التفوق</p>
        </div>

        <!-- Search Form -->
        <div class="card no-print">
            <form method="POST">
                <div class="form-group">
                    <label for="seat_no">رقم الجلوس</label>
                    <input type="text" id="seat_no" name="seat_no" class="form-control" placeholder="أدخل رقم الجلوس" value="<?php echo htmlspecialchars($_POST['seat_no'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="grade">الصف الدراسي</label>
                    <select name="grade" id="grade" class="form-control" required>
                        <option value="" disabled selected>-- اختر الصف --</option>
                        <option value="first" <?php if (($_POST['grade'] ?? '') == 'first') echo 'selected'; ?>>الصف الأول</option>
                        <option value="second" <?php if (($_POST['grade'] ?? '') == 'second') echo 'selected'; ?>>الصف الثاني</option>
                    </select>
                </div>

                <button type="submit" name="search" class="btn">بحث عن النتيجة</button>
            </form>
        </div>

        <?php if ($error_msg): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <?php if ($result): ?>
            <div class="card result-card">
                <div class="header">
                    <h2>بيان درجات الطالب</h2>
                </div>

                <div class="student-info">
                    <div class="info-item">
                        <h3>اسم الطالب</h3>
                        <span><?php echo htmlspecialchars($result['name']); ?></span>
                    </div>
                    <div class="info-item">
                        <h3>رقم الجلوس</h3>
                        <span><?php echo htmlspecialchars($result['seat_no']); ?></span>
                    </div>
                </div>

                <table class="results-table">
                    <thead>
                        <tr>
                            <th>المادة</th>
                            <th>الدرجة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($result['subjects'])): ?>
                            <tr>
                                <td colspan="2">لا توجد مواد مسجلة لهذا الطالب</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($result['subjects'] as $subject): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['score']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="total-score">
                    المجموع الكلي: <?php echo htmlspecialchars($result['total']); ?>
                    <!-- Pass/Fail Logic can be added here if we know max score. 
                      For now, just showing Total. -->
                </div>

                <div class="no-print" style="margin-top: 20px; text-align: center;">
                    <button onclick="window.print()" class="btn btn-secondary" style="width: auto;">طباعة النتيجة</button>
                </div>
            </div>
        <?php endif; ?>

        <div class="footer">
            &copy; <?php echo date('Y'); ?> نظام عرض النتائج. جميع الحقوق محفوظة.
        </div>
    </div>

</body>

</html>