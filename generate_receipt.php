<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'parent') {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['payment_id'])) {
    die('Invalid request');
}

$payment_id = $_GET['payment_id'];
$parent_id = $_SESSION['user_id'];

// Fetch payment details with verification
$stmt = $pdo->prepare("
    SELECT ph.*, s.full_name as student_name, s.admission_number, s.roll_number,
           c.class_name, c.section, u.username as parent_name, u.phone as parent_phone,
           u.address as parent_address
    FROM payment_history ph
    JOIN students s ON ph.student_id = s.id
    JOIN classes c ON s.class_id = c.id
    JOIN users u ON s.parent_id = u.id
    WHERE ph.id = ? AND ph.created_by = ? AND ph.status = 'completed'
");

$stmt->execute([$payment_id, $parent_id]);
$payment = $stmt->fetch();

if (!$payment) {
    die('Payment not found or unauthorized');
}

// Generate receipt HTML
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }

        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #4b6cb7;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .school-name {
            color: #4b6cb7;
            font-size: 28px;
            font-weight: bold;
            margin: 0;
        }

        .school-address {
            color: #666;
            margin: 5px 0;
        }

        .receipt-title {
            text-align: center;
            color: #182848;
            font-size: 24px;
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .receipt-number {
            text-align: right;
            color: #666;
            margin-bottom: 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .info-section h3 {
            color: #4b6cb7;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }

        .info-row {
            display: flex;
            margin-bottom: 8px;
        }

        .label {
            font-weight: bold;
            min-width: 150px;
            color: #555;
        }

        .value {
            color: #333;
        }

        .payment-details {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin: 30px 0;
            border-left: 4px solid #4b6cb7;
        }

        .amount {
            font-size: 32px;
            font-weight: bold;
            color: #10b981;
            text-align: center;
            margin: 20px 0;
        }

        .in-words {
            text-align: center;
            color: #666;
            font-style: italic;
            margin-bottom: 30px;
            padding: 10px;
            border-top: 1px dashed #ddd;
            border-bottom: 1px dashed #ddd;
        }

        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #ddd;
        }

        .signature-box {
            text-align: center;
        }

        .signature-line {
            width: 200px;
            border-top: 1px solid #333;
            margin: 20px auto;
            padding-top: 10px;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }

        .print-button {
            text-align: center;
            margin-top: 20px;
        }

        .btn-print {
            background: #4b6cb7;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        @media print {
            body {
                background: white;
            }

            .receipt-container {
                box-shadow: none;
            }

            .print-button {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="receipt-container">
        <div class="header">
            <h1 class="school-name">Smart School</h1>
            <p class="school-address">123 Education Street, Knowledge City, 400001</p>
            <p class="school-address">Phone: (022) 1234-5678 | Email: info@smartschool.edu</p>
        </div>

        <h2 class="receipt-title">Payment Receipt</h2>

        <div class="receipt-number">
            <strong>Receipt No:</strong> REC<?php echo str_pad($payment['id'], 6, '0', STR_PAD_LEFT); ?>
            <br>
            <strong>Date:</strong> <?php echo date('d F Y', strtotime($payment['payment_date'])); ?>
        </div>

        <div class="info-grid">
            <div class="info-section">
                <h3>Student Information</h3>
                <div class="info-row">
                    <span class="label">Name:</span>
                    <span class="value"><?php echo htmlspecialchars($payment['student_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Class:</span>
                    <span class="value"><?php echo htmlspecialchars($payment['class_name'] . ' ' . $payment['section']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Roll No:</span>
                    <span class="value"><?php echo htmlspecialchars($payment['roll_number']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Admission No:</span>
                    <span class="value"><?php echo htmlspecialchars($payment['admission_number']); ?></span>
                </div>
            </div>

            <div class="info-section">
                <h3>Parent Information</h3>
                <div class="info-row">
                    <span class="label">Name:</span>
                    <span class="value"><?php echo htmlspecialchars($payment['parent_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Phone:</span>
                    <span class="value"><?php echo htmlspecialchars($payment['parent_phone']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Address:</span>
                    <span class="value"><?php echo nl2br(htmlspecialchars($payment['parent_address'])); ?></span>
                </div>
            </div>
        </div>

        <div class="payment-details">
            <h3 style="text-align: center; color: #182848; margin-bottom: 20px;">Payment Details</h3>

            <div class="info-grid">
                <div class="info-row">
                    <span class="label">Transaction ID:</span>
                    <span class="value" style="font-family: monospace;"><?php echo htmlspecialchars($payment['transaction_id']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Payment Method:</span>
                    <span class="value"><?php echo ucwords(str_replace('_', ' ', $payment['payment_method'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Payment Date:</span>
                    <span class="value"><?php echo date('d F Y', strtotime($payment['payment_date'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Academic Year:</span>
                    <span class="value"><?php echo date('Y'); ?>-<?php echo date('Y') + 1; ?></span>
                </div>
            </div>

            <div class="amount">
                ₹<?php echo number_format($payment['amount'], 2); ?>
            </div>

            <div class="in-words">
                <strong>In Words:</strong> <?php echo amountToWords($payment['amount']); ?> Only
            </div>
        </div>

        <div class="signatures">
            <div class="signature-box">
                <p>Parent's Signature</p>
                <div class="signature-line"></div>
            </div>
            <div class="signature-box">
                <p>School Authority</p>
                <div class="signature-line"></div>
            </div>
        </div>

        <div class="footer">
            <p><strong>Note:</strong> This is a computer generated receipt. No signature required.</p>
            <p>For any queries, contact accounts@smartschool.edu</p>
            <p>Receipt Generated On: <?php echo date('d F Y h:i A'); ?></p>
        </div>
    </div>

    <div class="print-button">
        <button class="btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Print Receipt
        </button>
    </div>

    <script>
        // Auto print option
        window.onload = function() {
            // Uncomment below line to auto-print
            // window.print();
        };
    </script>
</body>

</html>

<?php
// Function to convert amount to words
function amountToWords($number)
{
    $no = floor($number);
    $point = round($number - $no, 2) * 100;
    $hundred = null;
    $digits_1 = strlen($no);
    $i = 0;
    $str = array();
    $words = array(
        '0' => '',
        '1' => 'One',
        '2' => 'Two',
        '3' => 'Three',
        '4' => 'Four',
        '5' => 'Five',
        '6' => 'Six',
        '7' => 'Seven',
        '8' => 'Eight',
        '9' => 'Nine',
        '10' => 'Ten',
        '11' => 'Eleven',
        '12' => 'Twelve',
        '13' => 'Thirteen',
        '14' => 'Fourteen',
        '15' => 'Fifteen',
        '16' => 'Sixteen',
        '17' => 'Seventeen',
        '18' => 'Eighteen',
        '19' => 'Nineteen',
        '20' => 'Twenty',
        '30' => 'Thirty',
        '40' => 'Forty',
        '50' => 'Fifty',
        '60' => 'Sixty',
        '70' => 'Seventy',
        '80' => 'Eighty',
        '90' => 'Ninety'
    );

    $digits = array('', 'Hundred', 'Thousand', 'Lakh', 'Crore');

    while ($i < $digits_1) {
        $divider = ($i == 2) ? 10 : 100;
        $number = floor($no % $divider);
        $no = floor($no / $divider);
        $i += ($divider == 10) ? 1 : 2;

        if ($number) {
            $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
            $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
            $str[] = ($number < 21) ? $words[$number] .
                " " . $digits[$counter] . $plural . " " . $hundred
                :
                $words[floor($number / 10) * 10]
                . " " . $words[$number % 10] . " "
                . $digits[$counter] . $plural . " " . $hundred;
        } else $str[] = null;
    }

    $str = array_reverse($str);
    $result = implode('', $str);
    $points = ($point) ?
        "." . $words[$point / 10] . " " .
        $words[$point = $point % 10] : '';

    return $result . "Rupees" . $points . " Paise";
}
?>