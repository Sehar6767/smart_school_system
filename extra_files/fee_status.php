<?php
session_start();
require_once 'config.php';

// Check if user is logged in as parent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'parent') {
    header('Location: login.php');
    exit();
}

$parent_id = $_SESSION['user_id'];
$success = '';
$error = '';
$student_data = null;
$payment_history = [];
$form_reset = false;
$reset_student_form = false;

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if tables exist, create only if they don't
    $tableExists = $pdo->query("SHOW TABLES LIKE 'students'")->rowCount() > 0;

    if (!$tableExists) {
        // Create students table
        $pdo->exec("
            CREATE TABLE students (
                id INT PRIMARY KEY AUTO_INCREMENT,
                parent_id INT NOT NULL,
                full_name VARCHAR(100) NOT NULL,
                class_name VARCHAR(50) NOT NULL,
                roll_number VARCHAR(20) UNIQUE NOT NULL,
                admission_number VARCHAR(30) UNIQUE,
                date_of_birth DATE,
                gender ENUM('male', 'female', 'other'),
                father_name VARCHAR(100),
                mother_name VARCHAR(100),
                phone VARCHAR(15),
                address TEXT,
                emergency_contact VARCHAR(15),
                blood_group VARCHAR(5),
                previous_school VARCHAR(100),
                academic_year VARCHAR(9),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Create fee_payments table
        $pdo->exec("
            CREATE TABLE fee_payments (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT NOT NULL,
                parent_id INT NOT NULL,
                student_name VARCHAR(100),
                class_name VARCHAR(50),
                roll_number VARCHAR(20),
                academic_year VARCHAR(9),
                admission_fee DECIMAL(10,2) DEFAULT 0.00,
                tuition_fee DECIMAL(10,2) DEFAULT 0.00,
                exam_fee DECIMAL(10,2) DEFAULT 0.00,
                library_fee DECIMAL(10,2) DEFAULT 0.00,
                sports_fee DECIMAL(10,2) DEFAULT 0.00,
                transport_fee DECIMAL(10,2) DEFAULT 0.00,
                other_fee DECIMAL(10,2) DEFAULT 0.00,
                total_fee DECIMAL(10,2) DEFAULT 0.00,
                amount_paid DECIMAL(10,2) DEFAULT 0.00,
                payment_method VARCHAR(50),
                transaction_id VARCHAR(100),
                payment_date DATE,
                parent_name VARCHAR(100),
                parent_phone VARCHAR(15),
                parent_email VARCHAR(100),
                parent_address TEXT,
                payment_status ENUM('pending', 'partial', 'paid', 'overdue') DEFAULT 'pending',
                receipt_number VARCHAR(50) UNIQUE,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Create payment_history table
        $pdo->exec("
            CREATE TABLE payment_history (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT NOT NULL,
                parent_id INT NOT NULL,
                payment_id INT NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                payment_method VARCHAR(50) NOT NULL,
                transaction_id VARCHAR(100) NOT NULL,
                payment_date DATE NOT NULL,
                receipt_number VARCHAR(50),
                academic_year VARCHAR(9),
                status VARCHAR(20) DEFAULT 'completed',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
} catch (Exception $e) {
    $error = "Database setup error: " . $e->getMessage();
}

// Handle student information submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_student'])) {
    try {
        $full_name = trim($_POST['full_name'] ?? '');
        $class_name = trim($_POST['class_name'] ?? '');
        $roll_number = trim($_POST['roll_number'] ?? '');
        $admission_number = trim($_POST['admission_number'] ?? '');
        $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $gender = $_POST['gender'] ?? '';
        $father_name = trim($_POST['father_name'] ?? '');
        $mother_name = trim($_POST['mother_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $emergency_contact = trim($_POST['emergency_contact'] ?? '');
        $blood_group = $_POST['blood_group'] ?? '';
        $previous_school = trim($_POST['previous_school'] ?? '');
        $academic_year = $_POST['academic_year'] ?? (date('Y') . '-' . (date('Y') + 1));

        if (empty($full_name) || empty($class_name) || empty($roll_number)) {
            $error = "Please fill in all required fields (Name, Class, Roll Number).";
        } else {
            // Check if student exists
            $stmt = $pdo->prepare("SELECT id FROM students WHERE roll_number = ? AND parent_id = ?");
            $stmt->execute([$roll_number, $parent_id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // Update
                $stmt = $pdo->prepare("
                    UPDATE students SET
                        full_name = ?, class_name = ?, admission_number = ?,
                        date_of_birth = ?, gender = ?, father_name = ?,
                        mother_name = ?, phone = ?, address = ?,
                        emergency_contact = ?, blood_group = ?,
                        previous_school = ?, academic_year = ?
                    WHERE id = ? AND parent_id = ?
                ");
                $stmt->execute([
                    $full_name,
                    $class_name,
                    $admission_number,
                    $date_of_birth,
                    $gender,
                    $father_name,
                    $mother_name,
                    $phone,
                    $address,
                    $emergency_contact,
                    $blood_group,
                    $previous_school,
                    $academic_year,
                    $existing['id'],
                    $parent_id
                ]);
                $student_id = $existing['id'];
                $success = "Student information updated successfully!";
            } else {
                // Insert
                $stmt = $pdo->prepare("
                    INSERT INTO students (
                        parent_id, full_name, class_name, roll_number, admission_number,
                        date_of_birth, gender, father_name, mother_name, phone, address,
                        emergency_contact, blood_group, previous_school, academic_year
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $parent_id,
                    $full_name,
                    $class_name,
                    $roll_number,
                    $admission_number,
                    $date_of_birth,
                    $gender,
                    $father_name,
                    $mother_name,
                    $phone,
                    $address,
                    $emergency_contact,
                    $blood_group,
                    $previous_school,
                    $academic_year
                ]);
                $student_id = $pdo->lastInsertId();
                $success = "Student information saved successfully!";
            }

            // Fetch student data
            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND parent_id = ?");
            $stmt->execute([$student_id, $parent_id]);
            $student_data = $stmt->fetch(PDO::FETCH_ASSOC);

            // Redirect to clear form
            header("Location: fee_status.php?saved=1");
            exit();
        }
    } catch (Exception $e) {
        $error = "Error saving student information: " . $e->getMessage();
    }
}

// Handle fee payment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_fee'])) {
    try {
        if (empty($_POST['student_id'])) {
            $error = "Student ID is required.";
        } else {
            $student_id = $_POST['student_id'];
            $student_name = $_POST['student_name'] ?? '';
            $class_name = $_POST['class_name'] ?? '';
            $roll_number = $_POST['roll_number'] ?? '';
            $academic_year = $_POST['academic_year'] ?? (date('Y') . '-' . (date('Y') + 1));

            // Fee details
            $admission_fee = floatval($_POST['admission_fee'] ?? 0);
            $tuition_fee = floatval($_POST['tuition_fee'] ?? 0);
            $exam_fee = floatval($_POST['exam_fee'] ?? 0);
            $library_fee = floatval($_POST['library_fee'] ?? 0);
            $sports_fee = floatval($_POST['sports_fee'] ?? 0);
            $transport_fee = floatval($_POST['transport_fee'] ?? 0);
            $other_fee = floatval($_POST['other_fee'] ?? 0);
            $total_fee = $admission_fee + $tuition_fee + $exam_fee + $library_fee +
                $sports_fee + $transport_fee + $other_fee;

            // Payment details
            $amount_paid = floatval($_POST['amount_paid'] ?? 0);
            $payment_method = $_POST['payment_method'] ?? '';
            $transaction_id = trim($_POST['transaction_id'] ?? '');
            $payment_date = $_POST['payment_date'] ?? date('Y-m-d');

            // Parent information
            $parent_name = $_SESSION['username'] ?? '';
            $parent_phone = trim($_POST['parent_phone'] ?? '');
            $parent_email = trim($_POST['parent_email'] ?? '');
            $parent_address = trim($_POST['parent_address'] ?? '');

            // Generate receipt number
            $receipt_number = 'REC' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            // Payment status
            if ($amount_paid >= $total_fee) {
                $payment_status = 'paid';
            } elseif ($amount_paid > 0) {
                $payment_status = 'partial';
            } else {
                $payment_status = 'pending';
            }

            // Validate
            if ($total_fee <= 0) {
                $error = "Please enter fee amounts.";
            } elseif ($amount_paid <= 0) {
                $error = "Please enter payment amount.";
            } elseif (empty($payment_method)) {
                $error = "Please select a payment method.";
            } elseif (empty($transaction_id)) {
                $error = "Please enter transaction/receipt ID.";
            } else {
                // Insert into fee_payments
                $stmt = $pdo->prepare("
                    INSERT INTO fee_payments (
                        student_id, parent_id, student_name, class_name, roll_number, academic_year,
                        admission_fee, tuition_fee, exam_fee, library_fee, sports_fee, transport_fee, other_fee, total_fee,
                        amount_paid, payment_method, transaction_id, payment_date,
                        parent_name, parent_phone, parent_email, parent_address,
                        payment_status, receipt_number
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $student_id,
                    $parent_id,
                    $student_name,
                    $class_name,
                    $roll_number,
                    $academic_year,
                    $admission_fee,
                    $tuition_fee,
                    $exam_fee,
                    $library_fee,
                    $sports_fee,
                    $transport_fee,
                    $other_fee,
                    $total_fee,
                    $amount_paid,
                    $payment_method,
                    $transaction_id,
                    $payment_date,
                    $parent_name,
                    $parent_phone,
                    $parent_email,
                    $parent_address,
                    $payment_status,
                    $receipt_number
                ]);

                $payment_id = $pdo->lastInsertId();

                // Insert into payment_history
                $stmt = $pdo->prepare("
                    INSERT INTO payment_history (
                        student_id, parent_id, payment_id, amount, payment_method,
                        transaction_id, payment_date, receipt_number, academic_year, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $student_id,
                    $parent_id,
                    $payment_id,
                    $amount_paid,
                    $payment_method,
                    $transaction_id,
                    $payment_date,
                    $receipt_number,
                    $academic_year,
                    'completed'
                ]);

                // ========== FIX: Redirect with reset flag ==========
                header("Location: fee_status.php?reset=1");
                exit();
            }
        }
    } catch (Exception $e) {
        $error = "Error submitting fee payment: " . $e->getMessage();
    }
}

// Check for reset flags
if (isset($_GET['reset']) && $_GET['reset'] == 1) {
    $form_reset = true;
    $success = "✅ Fee payment submitted successfully!";
    $student_data = null; // Clear student data to reset the form
}

if (isset($_GET['saved']) && $_GET['saved'] == 1) {
    $success = "✅ Student information saved successfully!";
}

// Fetch existing student data (only if not reset)
if (!$student_data && !$form_reset) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE parent_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$parent_id]);
        $student_data = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Table might not exist yet, ignore
    }
}

// Fetch payment history (always fetch regardless of reset)
if ($student_data && isset($student_data['id'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM fee_payments 
            WHERE student_id = ? AND parent_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$student_data['id'], $parent_id]);
        $payment_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Table might not exist yet, ignore
    }
} else {
    // If no student data, try to fetch payment history from any student of this parent
    try {
        $stmt = $pdo->prepare("
            SELECT fp.* FROM fee_payments fp
            INNER JOIN students s ON fp.student_id = s.id
            WHERE fp.parent_id = ?
            ORDER BY fp.created_at DESC
        ");
        $stmt->execute([$parent_id]);
        $payment_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Ignore errors
    }
}

// Include header
include 'header.php';
?>

<!-- Fee Payment System Styles -->
<style>
    :root {
        --primary: #4b6cb7;
        --secondary: #182848;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --dark: #1e293b;
        --gray: #64748b;
        --light: #f8fafc;
        --radius: 12px;
        --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    .page-title {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid var(--light);
    }

    .title-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 2rem;
        box-shadow: 0 10px 20px rgba(75, 108, 183, 0.3);
    }

    .page-title h1 {
        color: var(--dark);
        font-size: 2rem;
        margin: 0;
    }

    .page-title p {
        color: var(--gray);
        margin-top: 5px;
    }

    .alert {
        padding: 18px 25px;
        border-radius: var(--radius);
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: slideIn 0.5s ease;
        box-shadow: var(--shadow);
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .alert-success {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border-left: 5px solid var(--success);
    }

    .alert-error {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #991b1b;
        border-left: 5px solid var(--danger);
    }

    .summary-cards {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    @media (max-width: 768px) {
        .summary-cards {
            grid-template-columns: 1fr;
        }
    }

    .summary-card {
        background: white;
        padding: 25px;
        border-radius: var(--radius);
        text-align: center;
        box-shadow: var(--shadow);
    }

    .summary-card.total {
        border-top: 4px solid var(--primary);
    }

    .summary-card.paid {
        border-top: 4px solid var(--success);
    }

    .summary-card.pending {
        border-top: 4px solid var(--warning);
    }

    .summary-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        font-size: 1.5rem;
    }

    .summary-card.total .summary-icon {
        background: #e0e7ff;
        color: var(--primary);
    }

    .summary-card.paid .summary-icon {
        background: #d1fae5;
        color: var(--success);
    }

    .summary-card.pending .summary-icon {
        background: #fef3c7;
        color: var(--warning);
    }

    .summary-amount {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 10px;
    }

    .summary-label {
        color: var(--gray);
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .main-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        margin-bottom: 30px;
    }

    @media (max-width: 1200px) {
        .main-layout {
            grid-template-columns: 1fr;
        }
    }

    .card {
        background: white;
        border-radius: var(--radius);
        padding: 30px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }

    .card-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid var(--light);
    }

    .card-header i {
        color: var(--primary);
        font-size: 1.5rem;
        background: #f0f4ff;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .card-header h2 {
        color: var(--dark);
        font-size: 1.5rem;
        margin: 0;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 25px;
    }

    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-label {
        display: block;
        margin-bottom: 8px;
        color: var(--dark);
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-label i {
        color: var(--primary);
        width: 18px;
    }

    .required::after {
        content: ' *';
        color: var(--danger);
    }

    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s;
        background: var(--light);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        background: white;
        box-shadow: 0 0 0 4px rgba(75, 108, 183, 0.1);
    }

    textarea.form-control {
        min-height: 100px;
        resize: vertical;
    }

    .fee-breakdown {
        background: #f8fafc;
        padding: 20px;
        border-radius: var(--radius);
        margin-bottom: 25px;
        border-left: 4px solid var(--primary);
    }

    .fee-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .fee-item:last-child {
        border-bottom: none;
        font-weight: bold;
        font-size: 1.1rem;
        color: var(--primary);
    }

    .fee-amount input {
        width: 150px;
        text-align: right;
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
    }

    .payment-methods {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 12px;
        margin-top: 15px;
    }

    .payment-method {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        padding: 15px 10px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        text-align: center;
    }

    .payment-method:hover {
        border-color: var(--primary);
        background: #f0f4ff;
    }

    .payment-method.selected {
        border-color: var(--primary);
        background: #f0f4ff;
        box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.1);
    }

    .payment-method input {
        display: none;
    }

    .payment-method i {
        font-size: 1.5rem;
        color: var(--primary);
    }

    .btn {
        padding: 14px 30px;
        border: none;
        border-radius: 10px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(75, 108, 183, 0.4);
    }

    .btn-success {
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
        color: white;
    }

    .btn-success:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);
    }

    .student-info-display {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        padding: 25px;
        border-radius: var(--radius);
        border-left: 4px solid var(--primary);
        margin-bottom: 25px;
    }

    .student-basic h3 {
        color: var(--dark);
        font-size: 1.4rem;
        margin-bottom: 8px;
    }

    .history-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    .history-table th {
        background: var(--light);
        padding: 15px;
        text-align: left;
        color: var(--dark);
        font-weight: 600;
        border-bottom: 2px solid #e2e8f0;
    }

    .history-table td {
        padding: 15px;
        border-bottom: 1px solid #e2e8f0;
        color: var(--gray);
    }

    .history-table tr:hover {
        background: #f8fafc;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-paid {
        background: #d1fae5;
        color: #065f46;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-partial {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .empty-state {
        text-align: center;
        padding: 40px;
        color: var(--gray);
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
        opacity: 0.3;
    }
</style>

<!-- Page Title -->
<!-- <div class="page-title">
    <div class="title-icon">
        <i class="fas fa-credit-card"></i>
    </div>
    <div>
        <h1>Fee Payment System</h1>
        <p>Manage student information and fee payments</p>
    </div>
</div> -->

<!-- Page Title - بالکل پیرنٹ ڈیش بورڈ جیسا ڈیزائن -->
<div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); padding: 25px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; align-items: center; gap: 20px; box-shadow: 0 10px 30px rgba(75, 108, 183, 0.3);">
    <div style="width: 70px; height: 70px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #4b6cb7; font-size: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.2);">
        <i class="fas fa-credit-card"></i>
    </div>
    <div style="flex: 1;">
        <h1 style="color: white; font-size: 2rem; margin: 0; font-weight: 700;">Fee Payment System</h1>
        <p style="color: rgba(255,255,255,0.9); margin-top: 5px; font-size: 1rem;">Manage student information and fee payments</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <span style="background: rgba(255,255,255,0.2); color: white; padding: 8px 18px; border-radius: 25px; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; backdrop-filter: blur(5px);">
            <i class="fas fa-shield-alt"></i> Parent Portal
        </span>
        <span style="background: rgba(255,255,255,0.2); color: white; padding: 8px 18px; border-radius: 25px; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; backdrop-filter: blur(5px);">
            <i class="fas fa-clock"></i> <?php echo date('d M Y'); ?>
        </span>
    </div>
</div>


<!-- Alerts -->
<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <div><?php echo $success; ?></div>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <div><?php echo $error; ?></div>
    </div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="summary-cards">
    <?php
    $total_fee_sum = 0;
    $total_fee_paid = 0;
    foreach ($payment_history as $payment) {
        $total_fee_sum += $payment['total_fee'] ?? 0;
        $total_fee_paid += $payment['amount_paid'] ?? 0;
    }
    $total_fee_due = $total_fee_sum - $total_fee_paid;
    ?>
    <div class="summary-card total">
        <div class="summary-icon"><i class="fas fa-file-invoice-dollar"></i></div>
        <div class="summary-amount">₹<?php echo number_format($total_fee_sum, 2); ?></div>
        <div class="summary-label">Total Fee</div>
    </div>
    <div class="summary-card paid">
        <div class="summary-icon"><i class="fas fa-check-circle"></i></div>
        <div class="summary-amount">₹<?php echo number_format($total_fee_paid, 2); ?></div>
        <div class="summary-label">Total Paid</div>
    </div>
    <div class="summary-card pending">
        <div class="summary-icon"><i class="fas fa-exclamation-circle"></i></div>
        <div class="summary-amount">₹<?php echo number_format($total_fee_due, 2); ?></div>
        <div class="summary-label">Pending</div>
    </div>
</div>

<!-- Main Layout - Two Columns -->
<div class="main-layout">

    <!-- Student Information Card -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-user-graduate"></i>
            <h2>Student Information</h2>
        </div>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label required"><i class="fas fa-user"></i>Full Name</label>
                    <input type="text" name="full_name" class="form-control"
                        value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['full_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label required"><i class="fas fa-graduation-cap"></i>Class</label>
                    <select name="class_name" class="form-control" required>
                        <option value="">Select Class</option>
                        <?php
                        $classes = ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10'];
                        foreach ($classes as $class) {
                            $selected = (!$form_reset && ($student_data['class_name'] ?? '') == $class) ? 'selected' : '';
                            echo "<option value='$class' $selected>$class</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required"><i class="fas fa-hashtag"></i>Roll Number</label>
                    <input type="text" name="roll_number" class="form-control"
                        value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['roll_number'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-id-card"></i>Admission Number</label>
                    <input type="text" name="admission_number" class="form-control"
                        value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['admission_number'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-birthday-cake"></i>Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control"
                        value="<?php echo $form_reset ? '' : ($student_data['date_of_birth'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-venus-mars"></i>Gender</label>
                    <select name="gender" class="form-control">
                        <option value="">Select Gender</option>
                        <option value="male" <?php echo (!$form_reset && ($student_data['gender'] ?? '') == 'male') ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo (!$form_reset && ($student_data['gender'] ?? '') == 'female') ? 'selected' : ''; ?>>Female</option>
                        <option value="other" <?php echo (!$form_reset && ($student_data['gender'] ?? '') == 'other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-user-friends"></i>Father's Name</label>
                    <input type="text" name="father_name" class="form-control"
                        value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['father_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-user-friends"></i>Mother's Name</label>
                    <input type="text" name="mother_name" class="form-control"
                        value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['mother_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-phone"></i>Phone Number</label>
                    <input type="tel" name="phone" class="form-control"
                        value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['phone'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-map-marker-alt"></i>Address</label>
                    <textarea name="address" class="form-control"><?php echo $form_reset ? '' : htmlspecialchars($student_data['address'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-calendar-alt"></i>Academic Year</label>
                    <select name="academic_year" class="form-control">
                        <?php
                        $year = date('Y');
                        $selected_year = (!$form_reset && isset($student_data['academic_year'])) ? $student_data['academic_year'] : '';
                        for ($i = $year - 1; $i <= $year + 2; $i++) {
                            $academic = $i . '-' . ($i + 1);
                            $selected = ($selected_year == $academic) ? 'selected' : '';
                            echo "<option value='$academic' $selected>$academic</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            <button type="submit" name="save_student" class="btn btn-primary">
                <i class="fas fa-save"></i> <?php echo ($student_data && !$form_reset) ? 'Update' : 'Save'; ?> Student
            </button>
        </form>
    </div>

    <!-- Fee Payment Card -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-credit-card"></i>
            <h2>Fee Payment</h2>
        </div>
        <?php if ($student_data && !$form_reset): ?>
            <form method="POST" id="feeForm">
                <input type="hidden" name="student_id" value="<?php echo $student_data['id']; ?>">
                <input type="hidden" name="student_name" value="<?php echo htmlspecialchars($student_data['full_name'] ?? ''); ?>">
                <input type="hidden" name="class_name" value="<?php echo htmlspecialchars($student_data['class_name'] ?? ''); ?>">
                <input type="hidden" name="roll_number" value="<?php echo htmlspecialchars($student_data['roll_number'] ?? ''); ?>">
                <input type="hidden" name="academic_year" value="<?php echo $student_data['academic_year'] ?? (date('Y') . '-' . (date('Y') + 1)); ?>">

                <div class="student-info-display">
                    <div class="student-basic">
                        <h3><?php echo htmlspecialchars($student_data['full_name'] ?? ''); ?></h3>
                        <div>
                            <i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($student_data['class_name'] ?? ''); ?> |
                            <i class="fas fa-hashtag"></i> Roll No: <?php echo htmlspecialchars($student_data['roll_number'] ?? ''); ?>
                        </div>
                    </div>
                </div>

                <div class="fee-breakdown">
                    <h4><i class="fas fa-calculator"></i> Fee Breakdown</h4>
                    <div class="fee-item">
                        <span>Admission Fee</span>
                        <div class="fee-amount"><input type="number" name="admission_fee" id="admission_fee" value="5000" onchange="calculateTotal()"></div>
                    </div>
                    <div class="fee-item">
                        <span>Tuition Fee</span>
                        <div class="fee-amount"><input type="number" name="tuition_fee" id="tuition_fee" value="2000" onchange="calculateTotal()"></div>
                    </div>
                    <div class="fee-item">
                        <span>Exam Fee</span>
                        <div class="fee-amount"><input type="number" name="exam_fee" id="exam_fee" value="1000" onchange="calculateTotal()"></div>
                    </div>
                    <div class="fee-item">
                        <span>Library Fee</span>
                        <div class="fee-amount"><input type="number" name="library_fee" id="library_fee" value="500" onchange="calculateTotal()"></div>
                    </div>
                    <div class="fee-item">
                        <span>Sports Fee</span>
                        <div class="fee-amount"><input type="number" name="sports_fee" id="sports_fee" value="300" onchange="calculateTotal()"></div>
                    </div>
                    <div class="fee-item">
                        <span>Transport Fee</span>
                        <div class="fee-amount"><input type="number" name="transport_fee" id="transport_fee" value="0" onchange="calculateTotal()"></div>
                    </div>
                    <div class="fee-item">
                        <span>Other Fee</span>
                        <div class="fee-amount"><input type="number" name="other_fee" id="other_fee" value="0" onchange="calculateTotal()"></div>
                    </div>
                    <div class="fee-item">
                        <span><strong>Total Fee</strong></span>
                        <div class="fee-amount"><input type="number" id="total_fee" readonly value="8800"></div>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-user-tie"></i>Parent Name</label>
                        <input type="text" name="parent_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label class="form-label required"><i class="fas fa-phone"></i>Parent Phone</label>
                        <input type="tel" name="parent_phone" id="parent_phone" class="form-control" value="<?php echo htmlspecialchars($student_data['phone'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-envelope"></i>Parent Email</label>
                        <input type="email" name="parent_email" id="parent_email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-map-marker-alt"></i>Parent Address</label>
                        <textarea name="parent_address" id="parent_address" class="form-control"><?php echo htmlspecialchars($student_data['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label required"><i class="fas fa-money-bill-wave"></i>Amount to Pay</label>
                        <input type="number" name="amount_paid" id="amount_paid" class="form-control" required onchange="checkPaymentStatus()">
                    </div>
                    <div class="form-group">
                        <label class="form-label required"><i class="fas fa-credit-card"></i>Payment Method</label>
                        <div class="payment-methods">
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="jazzcash" required>
                                <i class="fas fa-mobile-alt"></i><span>JazzCash</span>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="easypaisa">
                                <i class="fas fa-wallet"></i><span>Easypaisa</span>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="bank_transfer">
                                <i class="fas fa-university"></i><span>Bank Transfer</span>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="cash">
                                <i class="fas fa-money-bill"></i><span>Cash</span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required"><i class="fas fa-receipt"></i>Transaction ID</label>
                        <input type="text" name="transaction_id" id="transaction_id" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-calendar-day"></i>Payment Date</label>
                        <input type="date" name="payment_date" id="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <div id="paymentStatus" style="display: none; padding: 15px; border-radius: var(--radius); margin: 20px 0; text-align: center; font-weight: bold;"></div>

                <button type="submit" name="submit_fee" class="btn btn-success">
                    <i class="fas fa-paper-plane"></i> Submit Fee Payment
                </button>
            </form>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-user-graduate"></i>
                <h3>No Student Information</h3>
                <p>Please add student information first to proceed with fee payment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Payment History -->
<div class="card">
    <div class="card-header">
        <i class="fas fa-history"></i>
        <h2>Payment History</h2>
    </div>
    <?php if (empty($payment_history)): ?>
        <div class="empty-state">
            <i class="fas fa-file-invoice"></i>
            <h3>No Payment History</h3>
            <p>Your fee payments will appear here once submitted.</p>
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt No</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Roll No</th>
                        <th>Total Fee</th>
                        <th>Paid Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payment_history as $payment): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($payment['payment_date'] ?? $payment['created_at'])); ?></td>
                            <td><code style="background: var(--primary); color: white; padding: 4px 8px; border-radius: 4px;"><?php echo htmlspecialchars($payment['receipt_number'] ?? ''); ?></code></td>
                            <td><?php echo htmlspecialchars($payment['student_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($payment['class_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($payment['roll_number'] ?? ''); ?></td>
                            <td>₹<?php echo number_format($payment['total_fee'] ?? 0, 2); ?></td>
                            <td>₹<?php echo number_format($payment['amount_paid'] ?? 0, 2); ?></td>
                            <td><?php echo ucwords(str_replace('_', ' ', $payment['payment_method'] ?? '')); ?></td>
                            <td><span class='status-badge status-<?php echo $payment['payment_status'] ?? 'pending'; ?>'><?php echo ucfirst($payment['payment_status'] ?? 'pending'); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
    function calculateTotal() {
        let total = 0;
        document.querySelectorAll('input[name="admission_fee"], input[name="tuition_fee"], input[name="exam_fee"], input[name="library_fee"], input[name="sports_fee"], input[name="transport_fee"], input[name="other_fee"]').forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        document.getElementById('total_fee').value = total;
        document.getElementById('amount_paid').max = total;
        document.getElementById('amount_paid').placeholder = 'Max: ₹' + total;
    }

    function checkPaymentStatus() {
        const total = parseFloat(document.getElementById('total_fee').value) || 0;
        const paid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const statusDiv = document.getElementById('paymentStatus');

        if (paid >= total) {
            statusDiv.style.background = '#d1fae5';
            statusDiv.style.color = '#065f46';
            statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> Full Payment - No Balance';
            statusDiv.style.display = 'block';
        } else if (paid > 0) {
            const balance = total - paid;
            statusDiv.style.background = '#fef3c7';
            statusDiv.style.color = '#92400e';
            statusDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> Partial Payment - Balance: ₹${balance.toFixed(2)}`;
            statusDiv.style.display = 'block';
        } else {
            statusDiv.style.display = 'none';
        }
    }

    // Payment method selection
    document.querySelectorAll('.payment-method').forEach(method => {
        method.addEventListener('click', function() {
            document.querySelectorAll('.payment-method').forEach(el => el.classList.remove('selected'));
            this.classList.add('selected');
            this.querySelector('input').checked = true;

            const prefix = {
                jazzcash: 'JC',
                easypaisa: 'EP',
                bank_transfer: 'BT',
                cash: 'CASH'
            } [this.querySelector('input').value] || 'TXN';
            document.getElementById('transaction_id').value = prefix + Date.now().toString().slice(-8) + Math.floor(Math.random() * 1000);
        });
    });

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        calculateTotal();

        // Auto-select first payment method
        const firstMethod = document.querySelector('.payment-method');
        if (firstMethod && !document.querySelector('input[name="payment_method"]:checked')) {
            firstMethod.click();
        }
    });

    // Clear URL parameters after page load
    if (window.location.search.includes('reset=1') || window.location.search.includes('saved=1')) {
        setTimeout(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 100);
    }
</script>

<?php
// Include footer
include 'footer.php';
?>