<?php
// submit_vote.php
include("admin/dbcon.php");
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

/* ------------------- Helpers ------------------- */
function pdo_fetch_one(PDO $pdo, string $sql, array $params = [], int $fetchStyle = PDO::FETCH_ASSOC) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch($fetchStyle);
}

function table_exists(PDO $pdo, string $table): bool {
    try {
        $stmt = $pdo->query("SELECT 1 FROM `$table` LIMIT 0");
        return $stmt !== false;
    } catch (Throwable $e) {
        return false;
    }
}

function column_exists(PDO $pdo, string $table, string $column): bool {
    try {
        $stmt = $pdo->query("SELECT `$column` FROM `$table` LIMIT 0");
        return $stmt !== false;
    } catch (Throwable $e) {
        return false;
    }
}

/* ------------------- Auth: voter in session ------------------- */
$voterId = $_SESSION['voters_id'] ?? null;
if (!$voterId) {
    echo "<script>alert('Voter session expired. Please log in again.'); window.location='dashboard.php';</script>";
    exit;
}

/* ------------------- Resolve email column ------------------- */
$emailCol = null;
if (column_exists($pdo, 'voters', 'voters_email')) {
    $emailCol = 'voters_email';
} elseif (column_exists($pdo, 'voters', 'email')) {
    $emailCol = 'email';
} else {
    echo "<script>alert('No email column found on voters table.'); window.location='dashboard.php';</script>";
    exit;
}

/* ------------------- Candidate table + party column ------------------- */
$candidateTable = table_exists($pdo, 'candidate') ? 'candidate' : 'candidates';
$partyCol = column_exists($pdo, $candidateTable, 'partylist') ? 'partylist' : 
            (column_exists($pdo, $candidateTable, 'party') ? 'party' : null);

/* ------------------- Voter info ------------------- */
$row = pdo_fetch_one($pdo, "SELECT `$emailCol` AS email, firstname, lastname FROM voters WHERE voters_id=? LIMIT 1", [$voterId]);
$toEmail   = trim($row['email']);
$voterName = trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));

/* ------------------- Expected positions ------------------- */
$positions = [
    'pres_id'       => 'President',
    'vpinternal_id' => 'Vice President Internal',
    'secretary_id'  => 'Secretary',
    'treasurer_id'  => 'Treasurer',
    'auditor_id'    => 'Auditor',
    'pio_id'        => 'PIO',
];

/* ------------------- Save votes ------------------- */
$pdo->beginTransaction();
try {
    foreach ($positions as $field => $label) {
        if (!empty($_POST[$field])) {
            $candidateId = (int)$_POST[$field];

            // Avoid duplicate row
            $exists = pdo_fetch_one(
                $pdo,
                "SELECT COUNT(*) AS cnt FROM votes WHERE candidate_id=? AND voters_id=?",
                [$candidateId, $voterId],
                PDO::FETCH_NUM
            );

            if ((int)$exists[0] === 0) {
                $ins = $pdo->prepare("INSERT INTO votes (candidate_id, voters_id) VALUES (?, ?)");
                $ins->execute([$candidateId, $voterId]);
            }
        }
    }
    // Mark voter as voted
    $pdo->prepare("UPDATE voters SET status='Voted' WHERE voters_id=?")->execute([$voterId]);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    echo "<script>alert('Failed to record votes.'); window.location='vote.php';</script>";
    exit;
}

/* ------------------- Send email ------------------- */
$fromEmail   = "digivotesystem@gmail.com";
$appPassword = "ntaizjmrinckdgoa";

$mail = new PHPMailer(true);
$mailSent = false;

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $fromEmail;
    $mail->Password   = $appPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom($fromEmail, 'Voting System');
    $mail->addAddress($toEmail, $voterName);
    $mail->isHTML(true);
    $mail->Subject = "Voting Confirmation - DigiVote";
    $mail->Body = "<div style='font-family:Arial,Helvetica,sans-serif;color:#0f172a;font-size:14px;'>
        <p>Hello <strong>{$voterName}</strong>,</p>
        <p>Your vote has been <b>successfully recorded</b>!</p>
        <p style='margin-top:16px;'>Thank you for participating in the election.</p>
        <p style='color:#64748b;'>– DigiVote Team</p>
    </div>";
    $mail->AltBody = "Hello {$voterName},\n\nYour vote has been successfully recorded!\n\nThank you for participating in the election.\n\n- DigiVote Team";

    $mail->send();
    $mailSent = true;
} catch (Exception $e) {
    $mailSent = false;
}

/* ------------------- Redirect ------------------- */
if ($mailSent) {
    echo "<script>alert('Vote recorded and a confirmation email has been sent.'); window.location='dashboard.php';</script>";
} else {
    echo "<script>alert('Vote recorded, but email failed to send.'); window.location='dashboard.php';</script>";
}
