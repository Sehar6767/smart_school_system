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

<!-- ========== MAIN CONTAINER - PERFECT SIZE (REDUCED BY 10%) ========== -->
<div style="max-width: 1400px; margin: 0 auto; padding: 25px 30px;">

    <!-- Fee Payment System Styles - Perfect Spacing -->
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
            --radius: 14px;
            --shadow: 0 8px 20px -5px rgba(0, 0, 0, 0.1);
        }

        /* ========== GLOBAL SPACING ========== */
        body {
            background: #f0f4f8;
        }

        .container {
            max-width: 100% !important;
            padding: 0 !important;
        }

        .main-content {
            padding: 0 !important;
            background: transparent !important;
        }

        /* ========== PAGE TITLE - PARENT DASHBOARD STYLE ========== */
        .fee-title-container {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            padding: 25px 30px;
            border-radius: 18px;
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 12px 30px rgba(75, 108, 183, 0.3);
        }

        .fee-title-icon {
            width: 75px;
            height: 75px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4b6cb7;
            font-size: 2.1rem;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        }

        .fee-title-text h1 {
            color: white;
            font-size: 2rem;
            margin: 0;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .fee-title-text p {
            color: rgba(255, 255, 255, 0.9);
            margin-top: 6px;
            font-size: 1rem;
        }

        .fee-badges {
            display: flex;
            gap: 10px;
        }

        .fee-badge {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            padding: 8px 18px;
            border-radius: 30px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* ========== ALERTS ========== */
        .fee-alert {
            padding: 18px 25px;
            border-radius: 14px;
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideIn 0.5s ease;
            box-shadow: var(--shadow);
            font-size: 0.95rem;
        }

        .fee-alert i {
            font-size: 1.5rem;
        }

        .fee-alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border-left: 5px solid var(--success);
        }

        .fee-alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border-left: 5px solid var(--danger);
        }

        /* ========== SUMMARY CARDS - PERFECT SIZE ========== */
        .fee-summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 35px;
        }

        @media (max-width: 768px) {
            .fee-summary-cards {
                grid-template-columns: 1fr;
            }
        }

        .fee-stat-card {
            background: white;
            border-radius: 18px;
            padding: 25px 22px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s;
            border-bottom: 4px solid transparent;
        }

        .fee-stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px -8px rgba(0, 0, 0, 0.15);
        }

        .fee-stat-card.total {
            border-bottom-color: #4b6cb7;
        }

        .fee-stat-card.paid {
            border-bottom-color: #10b981;
        }

        .fee-stat-card.pending {
            border-bottom-color: #f59e0b;
        }

        .fee-stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
        }

        .fee-stat-card.total .fee-stat-icon {
            background: #dbeafe;
            color: #1e40af;
        }

        .fee-stat-card.paid .fee-stat-icon {
            background: #d1fae5;
            color: #065f46;
        }

        .fee-stat-card.pending .fee-stat-icon {
            background: #fef3c7;
            color: #92400e;
        }

        .fee-stat-content {
            flex: 1;
        }

        .fee-stat-content h3 {
            color: var(--gray);
            font-size: 0.95rem;
            margin-bottom: 6px;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        .fee-stat-number {
            font-size: 2.2rem;
            font-weight: bold;
            color: var(--dark);
            margin: 5px 0;
            line-height: 1;
        }

        .fee-stat-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            margin-top: 8px;
            color: var(--gray);
        }

        .fee-stat-trend.positive {
            color: #10b981;
        }

        /* ========== MAIN LAYOUT - PERFECT COLUMNS ========== */
        .fee-main-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 35px;
        }

        @media (max-width: 1200px) {
            .fee-main-layout {
                grid-template-columns: 1fr;
            }
        }

        /* ========== CARD STYLES - PERFECT SIZE ========== */
        .fee-card {
            background: white;
            border-radius: 20px;
            padding: 30px 30px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            transition: all 0.3s;
        }

        .fee-card:hover {
            box-shadow: 0 15px 30px -8px rgba(0, 0, 0, 0.15);
        }

        .fee-card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 18px;
            border-bottom: 2px solid var(--light);
        }

        .fee-card-header i {
            color: var(--primary);
            font-size: 1.6rem;
            background: #f0f4ff;
            width: 55px;
            height: 55px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .fee-card-header h2 {
            color: var(--dark);
            font-size: 1.6rem;
            margin: 0;
            font-weight: 700;
        }

        .fee-card-header p {
            color: var(--gray);
            margin-top: 5px;
            font-size: 0.9rem;
        }

        /* ========== FORM STYLES ========== */
        .fee-form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 25px;
        }

        @media (max-width: 768px) {
            .fee-form-grid {
                grid-template-columns: 1fr;
            }
        }

        .fee-form-group {
            margin-bottom: 20px;
        }

        .fee-form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .fee-form-label i {
            color: var(--primary);
            width: 18px;
            font-size: 0.95rem;
        }

        .fee-required::after {
            content: ' *';
            color: var(--danger);
            font-weight: bold;
        }

        .fee-form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s;
            background: var(--light);
        }

        .fee-form-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(75, 108, 183, 0.1);
        }

        textarea.fee-form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* ========== FEE BREAKDOWN ========== */
        .fee-breakdown-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 25px;
            border-radius: 18px;
            margin-bottom: 25px;
            border-left: 5px solid var(--primary);
        }

        .fee-breakdown-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .fee-breakdown-header i {
            color: var(--primary);
            font-size: 1.6rem;
        }

        .fee-breakdown-header h4 {
            color: var(--dark);
            font-size: 1.3rem;
            margin: 0;
            font-weight: 600;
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
            padding-top: 18px;
        }

        .fee-amount input {
            width: 160px;
            text-align: right;
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: white;
            font-size: 0.95rem;
        }

        /* ========== PAYMENT METHODS ========== */
        .fee-payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }

        .fee-payment-method {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 15px 10px;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            background: white;
        }

        .fee-payment-method:hover {
            border-color: var(--primary);
            background: #f0f4ff;
            transform: translateY(-3px);
        }

        .fee-payment-method.selected {
            border-color: var(--primary);
            background: #f0f4ff;
            box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.15);
        }

        .fee-payment-method i {
            font-size: 1.6rem;
            color: var(--primary);
        }

        .fee-payment-method span {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--dark);
        }

        /* ========== BUTTONS ========== */
        .fee-btn {
            padding: 14px 30px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .fee-btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }

        .fee-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(75, 108, 183, 0.4);
        }

        .fee-btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            color: white;
        }

        .fee-btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(16, 185, 129, 0.4);
        }

        .fee-btn-block {
            display: block;
            width: 100%;
        }

        /* ========== STUDENT DISPLAY ========== */
        .fee-student-display {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            padding: 25px;
            border-radius: 18px;
            border-left: 5px solid var(--primary);
            margin-bottom: 25px;
        }

        .fee-student-name {
            color: var(--dark);
            font-size: 1.5rem;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .fee-student-details {
            display: flex;
            gap: 25px;
            color: var(--gray);
            font-size: 0.95rem;
            flex-wrap: wrap;
        }

        .fee-student-details i {
            color: var(--primary);
            margin-right: 6px;
        }

        /* ========== HISTORY TABLE ========== */
        .fee-history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .fee-history-table th {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 15px;
            text-align: left;
            color: var(--dark);
            font-weight: 600;
            border-bottom: 2px solid #e2e8f0;
            font-size: 0.9rem;
        }

        .fee-history-table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .fee-history-table tr:hover {
            background: #f8fafc;
        }

        /* ========== STATUS BADGES ========== */
        .fee-status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .fee-status-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .fee-status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .fee-status-partial {
            background: #dbeafe;
            color: #1d4ed8;
        }

        /* ========== RECEIPT CODE ========== */
        .fee-receipt-code {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        /* ========== EMPTY STATE ========== */
        .fee-empty-state {
            text-align: center;
            padding: 60px 30px;
            color: var(--gray);
            background: #f8fafc;
            border-radius: 18px;
        }

        .fee-empty-state i {
            font-size: 4.5rem;
            margin-bottom: 20px;
            opacity: 0.3;
            color: var(--primary);
        }

        .fee-empty-state h3 {
            color: var(--dark);
            margin-bottom: 12px;
            font-size: 1.6rem;
        }

        .fee-empty-state p {
            font-size: 1rem;
        }

        /* ========== PROGRESS BAR ========== */
        .fee-progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 8px;
            margin: 15px 0 12px;
            overflow: hidden;
        }

        .fee-progress-fill {
            height: 100%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 8px;
        }

        /* ========== ANIMATIONS ========== */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-25px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>

    <!-- Page Title - Parent Dashboard Style (Perfect Size) -->
    <div class="fee-title-container">
        <div class="fee-title-icon">
            <i class="fas fa-credit-card"></i>
        </div>
        <div class="fee-title-text" style="flex: 1;">
            <h1>Fee Payment System</h1>
            <p>Manage student information and fee payments</p>
        </div>
        <div class="fee-badges">
            <span class="fee-badge">
                <i class="fas fa-shield-alt"></i> Parent Portal
            </span>
            <span class="fee-badge">
                <i class="fas fa-clock"></i> <?php echo date('d M Y'); ?>
            </span>
        </div>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
        <div class="fee-alert fee-alert-success">
            <i class="fas fa-check-circle"></i>
            <div><?php echo $success; ?></div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="fee-alert fee-alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <div><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <!-- Summary Cards - Perfect Size -->
    <div class="fee-summary-cards">
        <?php
        $total_fee_sum = 0;
        $total_fee_paid = 0;
        foreach ($payment_history as $payment) {
            $total_fee_sum += $payment['total_fee'] ?? 0;
            $total_fee_paid += $payment['amount_paid'] ?? 0;
        }
        $total_fee_due = $total_fee_sum - $total_fee_paid;
        ?>

        <div class="fee-stat-card total">
            <div class="fee-stat-icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div class="fee-stat-content">
                <h3>TOTAL FEE</h3>
                <div class="fee-stat-number">₹<?php echo number_format($total_fee_sum, 2); ?></div>
                <div class="fee-stat-trend">
                    <i class="fas fa-chart-line"></i> Overall amount
                </div>
            </div>
        </div>

        <div class="fee-stat-card paid">
            <div class="fee-stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="fee-stat-content">
                <h3>TOTAL PAID</h3>
                <div class="fee-stat-number">₹<?php echo number_format($total_fee_paid, 2); ?></div>
                <div class="fee-stat-trend positive">
                    <i class="fas fa-arrow-up"></i> Successfully paid
                </div>
            </div>
        </div>

        <div class="fee-stat-card pending">
            <div class="fee-stat-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="fee-stat-content">
                <h3>PENDING</h3>
                <div class="fee-stat-number">₹<?php echo number_format($total_fee_due, 2); ?></div>
                <div class="fee-stat-trend">
                    <i class="fas fa-clock"></i> Due amount
                </div>
            </div>
        </div>
    </div>

    <!-- Main Layout - Two Columns (Perfect Size) -->
    <div class="fee-main-layout">

        <!-- Student Information Card -->
        <div class="fee-card">
            <div class="fee-card-header">
                <i class="fas fa-user-graduate"></i>
                <div>
                    <h2>Student Information</h2>
                    <p>Add or update student details</p>
                </div>
            </div>

            <form method="POST">
                <div class="fee-form-grid">
                    <div class="fee-form-group">
                        <label class="fee-form-label fee-required"><i class="fas fa-user"></i>Full Name</label>
                        <input type="text" name="full_name" class="fee-form-control"
                            value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['full_name'] ?? ''); ?>" placeholder="Enter student's full name" required>
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label fee-required"><i class="fas fa-graduation-cap"></i>Class</label>
                        <select name="class_name" class="fee-form-control" required>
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

                    <div class="fee-form-group">
                        <label class="fee-form-label fee-required"><i class="fas fa-hashtag"></i>Roll Number</label>
                        <input type="text" name="roll_number" class="fee-form-control"
                            value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['roll_number'] ?? ''); ?>" placeholder="Enter roll number" required>
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-id-card"></i>Admission Number</label>
                        <input type="text" name="admission_number" class="fee-form-control"
                            value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['admission_number'] ?? ''); ?>" placeholder="Admission number">
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-birthday-cake"></i>Date of Birth</label>
                        <input type="date" name="date_of_birth" class="fee-form-control"
                            value="<?php echo $form_reset ? '' : ($student_data['date_of_birth'] ?? ''); ?>">
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-venus-mars"></i>Gender</label>
                        <select name="gender" class="fee-form-control">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo (!$form_reset && ($student_data['gender'] ?? '') == 'male') ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo (!$form_reset && ($student_data['gender'] ?? '') == 'female') ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo (!$form_reset && ($student_data['gender'] ?? '') == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-user-friends"></i>Father's Name</label>
                        <input type="text" name="father_name" class="fee-form-control"
                            value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['father_name'] ?? ''); ?>" placeholder="Father's full name">
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-user-friends"></i>Mother's Name</label>
                        <input type="text" name="mother_name" class="fee-form-control"
                            value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['mother_name'] ?? ''); ?>" placeholder="Mother's full name">
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-phone"></i>Phone Number</label>
                        <input type="tel" name="phone" class="fee-form-control"
                            value="<?php echo $form_reset ? '' : htmlspecialchars($student_data['phone'] ?? ''); ?>" placeholder="03XX XXXXXXX">
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-map-marker-alt"></i>Address</label>
                        <textarea name="address" class="fee-form-control" placeholder="Complete residential address"><?php echo $form_reset ? '' : htmlspecialchars($student_data['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="fee-form-group">
                        <label class="fee-form-label"><i class="fas fa-calendar-alt"></i>Academic Year</label>
                        <select name="academic_year" class="fee-form-control">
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

                <button type="submit" name="save_student" class="fee-btn fee-btn-primary fee-btn-block">
                    <i class="fas fa-save"></i> <?php echo ($student_data && !$form_reset) ? 'Update Student Information' : 'Save Student Information'; ?>
                </button>
            </form>
        </div>

        <!-- Fee Payment Card -->
        <div class="fee-card">
            <div class="fee-card-header">
                <i class="fas fa-credit-card"></i>
                <div>
                    <h2>Fee Payment</h2>
                    <p>Submit fee payment online</p>
                </div>
            </div>

            <?php if ($student_data && !$form_reset): ?>
                <form method="POST" id="feeForm">
                    <input type="hidden" name="student_id" value="<?php echo $student_data['id']; ?>">
                    <input type="hidden" name="student_name" value="<?php echo htmlspecialchars($student_data['full_name'] ?? ''); ?>">
                    <input type="hidden" name="class_name" value="<?php echo htmlspecialchars($student_data['class_name'] ?? ''); ?>">
                    <input type="hidden" name="roll_number" value="<?php echo htmlspecialchars($student_data['roll_number'] ?? ''); ?>">
                    <input type="hidden" name="academic_year" value="<?php echo $student_data['academic_year'] ?? (date('Y') . '-' . (date('Y') + 1)); ?>">

                    <!-- Student Information Display -->
                    <div class="fee-student-display">
                        <div class="fee-student-name">
                            <?php echo htmlspecialchars($student_data['full_name'] ?? ''); ?>
                        </div>
                        <div class="fee-student-details">
                            <span><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($student_data['class_name'] ?? ''); ?></span>
                            <span><i class="fas fa-hashtag"></i> Roll No: <?php echo htmlspecialchars($student_data['roll_number'] ?? ''); ?></span>
                            <span><i class="fas fa-calendar-alt"></i> <?php echo $student_data['academic_year'] ?? (date('Y') . '-' . (date('Y') + 1)); ?></span>
                        </div>
                    </div>

                    <!-- Fee Breakdown -->
                    <div class="fee-breakdown-card">
                        <div class="fee-breakdown-header">
                            <i class="fas fa-calculator"></i>
                            <h4>Fee Breakdown</h4>
                        </div>

                        <div class="fee-item">
                            <span>Admission Fee</span>
                            <div class="fee-amount">
                                <input type="number" name="admission_fee" id="admission_fee" value="5000" min="0" step="0.01" onchange="calculateTotal()">
                            </div>
                        </div>

                        <div class="fee-item">
                            <span>Tuition Fee (Monthly)</span>
                            <div class="fee-amount">
                                <input type="number" name="tuition_fee" id="tuition_fee" value="2000" min="0" step="0.01" onchange="calculateTotal()">
                            </div>
                        </div>

                        <div class="fee-item">
                            <span>Examination Fee</span>
                            <div class="fee-amount">
                                <input type="number" name="exam_fee" id="exam_fee" value="1000" min="0" step="0.01" onchange="calculateTotal()">
                            </div>
                        </div>

                        <div class="fee-item">
                            <span>Library Fee</span>
                            <div class="fee-amount">
                                <input type="number" name="library_fee" id="library_fee" value="500" min="0" step="0.01" onchange="calculateTotal()">
                            </div>
                        </div>

                        <div class="fee-item">
                            <span>Sports Fee</span>
                            <div class="fee-amount">
                                <input type="number" name="sports_fee" id="sports_fee" value="300" min="0" step="0.01" onchange="calculateTotal()">
                            </div>
                        </div>

                        <div class="fee-item">
                            <span>Transport Fee (Optional)</span>
                            <div class="fee-amount">
                                <input type="number" name="transport_fee" id="transport_fee" value="0" min="0" step="0.01" onchange="calculateTotal()">
                            </div>
                        </div>

                        <div class="fee-item">
                            <span>Other Charges</span>
                            <div class="fee-amount">
                                <input type="number" name="other_fee" id="other_fee" value="0" min="0" step="0.01" onchange="calculateTotal()">
                            </div>
                        </div>

                        <div class="fee-item">
                            <span><strong>Total Fee</strong></span>
                            <div class="fee-amount">
                                <input type="number" id="total_fee" readonly value="8800" style="font-weight: bold; color: var(--primary); background: #f0f4ff; border: 2px solid var(--primary);">
                            </div>
                        </div>
                    </div>

                    <!-- Parent Information -->
                    <div class="fee-form-grid">
                        <div class="fee-form-group">
                            <label class="fee-form-label"><i class="fas fa-user-tie"></i>Parent Name</label>
                            <input type="text" name="parent_name" class="fee-form-control" value="<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>" readonly>
                        </div>

                        <div class="fee-form-group">
                            <label class="fee-form-label fee-required"><i class="fas fa-phone"></i>Parent Phone</label>
                            <input type="tel" name="parent_phone" id="parent_phone" class="fee-form-control" value="<?php echo htmlspecialchars($student_data['phone'] ?? ''); ?>" placeholder="03XX XXXXXXX" required>
                        </div>

                        <div class="fee-form-group">
                            <label class="fee-form-label"><i class="fas fa-envelope"></i>Parent Email</label>
                            <input type="email" name="parent_email" id="parent_email" class="fee-form-control" placeholder="your@email.com">
                        </div>

                        <div class="fee-form-group">
                            <label class="fee-form-label"><i class="fas fa-map-marker-alt"></i>Parent Address</label>
                            <textarea name="parent_address" id="parent_address" class="fee-form-control" placeholder="Parent's address"><?php echo htmlspecialchars($student_data['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Payment Details -->
                    <div class="fee-form-grid">
                        <div class="fee-form-group">
                            <label class="fee-form-label fee-required"><i class="fas fa-money-bill-wave"></i>Amount to Pay (₹)</label>
                            <input type="number" name="amount_paid" id="amount_paid" class="fee-form-control" placeholder="Enter amount" min="0" step="0.01" required onchange="checkPaymentStatus()">
                            <small style="color: var(--gray); margin-top: 8px; display: block;">
                                Maximum: <span id="max_amount" style="font-weight: bold; color: var(--primary);">₹8,800.00</span>
                            </small>
                        </div>

                        <div class="fee-form-group">
                            <label class="fee-form-label fee-required"><i class="fas fa-credit-card"></i>Payment Method</label>
                            <div class="fee-payment-methods">
                                <label class="fee-payment-method">
                                    <input type="radio" name="payment_method" value="jazzcash" required>
                                    <i class="fas fa-mobile-alt"></i>
                                    <span>JazzCash</span>
                                </label>

                                <label class="fee-payment-method">
                                    <input type="radio" name="payment_method" value="easypaisa">
                                    <i class="fas fa-wallet"></i>
                                    <span>Easypaisa</span>
                                </label>

                                <label class="fee-payment-method">
                                    <input type="radio" name="payment_method" value="bank_transfer">
                                    <i class="fas fa-university"></i>
                                    <span>Bank Transfer</span>
                                </label>

                                <label class="fee-payment-method">
                                    <input type="radio" name="payment_method" value="cash">
                                    <i class="fas fa-money-bill"></i>
                                    <span>Cash</span>
                                </label>
                            </div>
                        </div>

                        <div class="fee-form-group">
                            <label class="fee-form-label fee-required"><i class="fas fa-receipt"></i>Transaction ID</label>
                            <input type="text" name="transaction_id" id="transaction_id" class="fee-form-control" placeholder="Enter transaction ID or receipt number" required>
                            <small style="color: var(--gray); margin-top: 8px; display: block;">
                                For online: Transaction ID | For cash: Receipt number
                            </small>
                        </div>

                        <div class="fee-form-group">
                            <label class="fee-form-label"><i class="fas fa-calendar-day"></i>Payment Date</label>
                            <input type="date" name="payment_date" id="payment_date" class="fee-form-control" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>

                    <!-- Payment Status -->
                    <div id="paymentStatus" style="display: none; padding: 18px; border-radius: 14px; margin: 25px 0; text-align: center; font-weight: bold; font-size: 1rem;"></div>

                    <!-- Submit Button -->
                    <button type="submit" name="submit_fee" class="fee-btn fee-btn-success fee-btn-block">
                        <i class="fas fa-paper-plane"></i> Submit Fee Payment
                    </button>
                </form>
            <?php else: ?>
                <div class="fee-empty-state">
                    <i class="fas fa-user-graduate"></i>
                    <h3>No Student Information</h3>
                    <p>Please add student information first to proceed with fee payment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Payment History -->
    <div class="fee-card">
        <div class="fee-card-header">
            <i class="fas fa-history"></i>
            <div>
                <h2>Payment History</h2>
                <p>Your complete fee payment record</p>
            </div>
        </div>

        <?php if (empty($payment_history)): ?>
            <div class="fee-empty-state">
                <i class="fas fa-file-invoice"></i>
                <h3>No Payment History</h3>
                <p>Your fee payments will appear here once submitted.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="fee-history-table">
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
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payment_history as $payment): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($payment['payment_date'] ?? $payment['created_at'])); ?></td>
                                <td>
                                    <span class="fee-receipt-code">
                                        <?php echo htmlspecialchars($payment['receipt_number'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($payment['student_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($payment['class_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($payment['roll_number'] ?? ''); ?></td>
                                <td style="font-weight: 600; color: var(--primary);">₹<?php echo number_format($payment['total_fee'] ?? 0, 2); ?></td>
                                <td style="font-weight: 700; color: var(--success);">₹<?php echo number_format($payment['amount_paid'] ?? 0, 2); ?></td>
                                <td><?php echo ucwords(str_replace('_', ' ', $payment['payment_method'] ?? '')); ?></td>
                                <td>
                                    <?php
                                    $status = $payment['payment_status'] ?? 'pending';
                                    $status_class = 'fee-status-' . $status;
                                    $status_text = ucfirst($status);
                                    echo "<span class='fee-status-badge $status_class'>$status_text</span>";
                                    ?>
                                </td>
                                <td>
                                    <button onclick="alert('Receipt #<?php echo $payment['receipt_number'] ?? ''; ?>')"
                                        style="padding: 8px 16px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; border: none; border-radius: 10px; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: all 0.3s; font-weight: 500; font-size: 0.9rem;"
                                        onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 15px rgba(75,108,183,0.4)';"
                                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Payment Summary -->
            <div style="margin-top: 30px; padding: 20px 25px; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 18px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                    <div>
                        <h4 style="color: var(--dark); margin-bottom: 12px; display: flex; align-items: center; gap: 10px; font-size: 1.1rem;">
                            <i class="fas fa-chart-pie" style="color: var(--primary);"></i>
                            Payment Summary
                        </h4>
                        <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                            <div>
                                <span style="color: var(--gray);">Total Transactions:</span>
                                <span style="font-weight: bold; color: var(--dark); margin-left: 6px; font-size: 1rem;"><?php echo count($payment_history); ?></span>
                            </div>
                            <div>
                                <span style="color: var(--gray);">Total Paid:</span>
                                <span style="font-weight: bold; color: var(--success); margin-left: 6px; font-size: 1rem;">₹<?php echo number_format($total_fee_paid, 2); ?></span>
                            </div>
                            <div>
                                <span style="color: var(--gray);">Last Payment:</span>
                                <span style="font-weight: bold; color: var(--dark); margin-left: 6px; font-size: 1rem;">
                                    <?php
                                    if (!empty($payment_history)) {
                                        echo date('d M Y', strtotime($payment_history[0]['payment_date'] ?? $payment_history[0]['created_at']));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div style="width: 220px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span style="color: var(--gray);">Payment Progress</span>
                            <span style="font-weight: bold; color: var(--primary);">
                                <?php
                                $payment_percentage = ($total_fee_sum > 0) ? round(($total_fee_paid / $total_fee_sum) * 100) : 0;
                                echo $payment_percentage; ?>%
                            </span>
                        </div>
                        <div class="fee-progress-bar">
                            <div class="fee-progress-fill" style="width: <?php echo $payment_percentage; ?>%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div> <!-- End Main Container -->

<script>
    function calculateTotal() {
        const admission = parseFloat(document.querySelector('input[name="admission_fee"]').value) || 0;
        const tuition = parseFloat(document.querySelector('input[name="tuition_fee"]').value) || 0;
        const exam = parseFloat(document.querySelector('input[name="exam_fee"]').value) || 0;
        const library = parseFloat(document.querySelector('input[name="library_fee"]').value) || 0;
        const sports = parseFloat(document.querySelector('input[name="sports_fee"]').value) || 0;
        const transport = parseFloat(document.querySelector('input[name="transport_fee"]').value) || 0;
        const other = parseFloat(document.querySelector('input[name="other_fee"]').value) || 0;

        const total = admission + tuition + exam + library + sports + transport + other;

        document.getElementById('total_fee').value = total.toFixed(2);
        document.getElementById('max_amount').innerHTML = '₹' + total.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        document.getElementById('amount_paid').max = total;
        document.getElementById('amount_paid').placeholder = 'Max: ₹' + total;

        checkPaymentStatus();
    }

    function checkPaymentStatus() {
        const total = parseFloat(document.getElementById('total_fee').value) || 0;
        const paid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const statusDiv = document.getElementById('paymentStatus');

        if (total > 0) {
            if (paid >= total) {
                statusDiv.style.background = '#d1fae5';
                statusDiv.style.color = '#065f46';
                statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 10px;"></i> Full Payment - No Balance';
                statusDiv.style.display = 'block';
            } else if (paid > 0) {
                const balance = total - paid;
                statusDiv.style.background = '#fef3c7';
                statusDiv.style.color = '#92400e';
                statusDiv.innerHTML = `<i class="fas fa-exclamation-circle" style="margin-right: 10px;"></i> Partial Payment - Balance: ₹${balance.toFixed(2)}`;
                statusDiv.style.display = 'block';
            } else {
                statusDiv.style.display = 'none';
            }
        }
    }

    // Payment method selection
    document.querySelectorAll('.fee-payment-method').forEach(method => {
        method.addEventListener('click', function() {
            document.querySelectorAll('.fee-payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            this.classList.add('selected');
            this.querySelector('input').checked = true;

            // Auto-generate transaction ID
            const methodValue = this.querySelector('input').value;
            const prefixes = {
                'jazzcash': 'JC',
                'easypaisa': 'EP',
                'bank_transfer': 'BT',
                'cash': 'CASH'
            };
            const prefix = prefixes[methodValue] || 'TXN';
            const timestamp = Date.now().toString().slice(-8);
            const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
            document.getElementById('transaction_id').value = `${prefix}${timestamp}${random}`;
        });
    });

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        calculateTotal();

        // Auto-select first payment method
        const firstMethod = document.querySelector('.fee-payment-method');
        if (firstMethod && !document.querySelector('input[name="payment_method"]:checked')) {
            firstMethod.click();
        }

        // Set payment date to today
        const paymentDate = document.querySelector('input[name="payment_date"]');
        if (paymentDate) {
            paymentDate.valueAsDate = new Date();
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