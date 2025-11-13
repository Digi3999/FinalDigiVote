<?php
include('dbcon.php');
use Twilio\Rest\Client;
require_once __DIR__ . '/vendor/autoload.php';

// --- Folder paths ---
$applicants_folder = 'uploads/applicants/';
$candidates_folder = 'uploads/candidates/';

// --- Twilio SMS Function ---
function send_sms($to, $message) {
    // Load Twilio credentials from environment variables
    $sid    = getenv('TWILIO_ACCOUNT_SID') ?: getenv('TWILIO_SID');
    $token  = getenv('TWILIO_AUTH_TOKEN') ?: getenv('TWILIO_TOKEN');
    $from   = getenv('TWILIO_PHONE_NUMBER') ?: getenv('TWILIO_FROM');

    if (empty($sid) || empty($token) || empty($from)) {
        error_log("Twilio credentials not set; skipping SMS to {$to}");
        return;
    }

    $client = new Client($sid, $token);
    try {
        $client->messages->create(
            $to,
            [
                'from' => $from,
                'body' => $message
            ]
        );
    } catch (Exception $e) {
        // Do not stop the script if SMS fails
        error_log("SMS Error: " . $e->getMessage());
    }
}

// --- APPROVE or DENY LOGIC ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];

    try {
        // Get applicant data
        $stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ?");
        $stmt->execute([$id]);
        $applicant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$applicant) {
            echo "<script>alert('Applicant not found.'); window.location='applicants.php';</script>";
            exit;
        }

        $phone = $applicant['phone'] ?? null;
        $firstname = htmlspecialchars($applicant['firstname']);
        $img_filename = $applicant['img'] ?? null;

        // --- APPROVE ---
        if ($action === 'approve') {
            $update = $pdo->prepare("UPDATE applicants SET status = 'approved' WHERE id = ?");
            $update->execute([$id]);

            if ($update->rowCount() > 0) {
                // Copy image to candidates folder
                if ($img_filename && file_exists($applicants_folder . $img_filename)) {
                    copy($applicants_folder . $img_filename, $candidates_folder . $img_filename);
                }

                // Insert into candidates if not existing
                $check = $pdo->prepare("SELECT * FROM candidates WHERE firstname = ? AND lastname = ? AND position = ?");
                $check->execute([$applicant['firstname'], $applicant['lastname'], $applicant['position']]);
                if ($check->rowCount() === 0) {
                    $insert = $pdo->prepare("
                        INSERT INTO candidates (position, firstname, lastname, year_level, gender, img)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $insert->execute([
                        $applicant['position'],
                        $applicant['firstname'],
                        $applicant['lastname'],
                        $applicant['year_level'],
                        $applicant['gender'],
                        $img_filename
                    ]);
                }

                // Send SMS (optional)
                if ($phone) {
                    $message = "Hi $firstname, your application has been APPROVED!";
                    send_sms($phone, $message);
                }

                echo "<script>alert('Applicant approved successfully!'); window.location='applicants.php';</script>";
            } else {
                echo "<script>alert('No rows updated. Check if already approved or ID mismatch.'); window.location='applicants.php';</script>";
            }

        // --- DENY ---
        } elseif ($action === 'deny') {
            $update = $pdo->prepare("UPDATE applicants SET status = 'denied' WHERE id = ?");
            $update->execute([$id]);

            if ($phone) {
                $message = "Hi $firstname, your application has been DENIED.";
                send_sms($phone, $message);
            }

            echo "<script>alert('Applicant denied successfully!'); window.location='applicants.php';</script>";
        }

    } catch (PDOException $e) {
        echo "<script>alert('Database error: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DigiVote - Applicants</title>
<style>
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:#f8f9fa; }
.topbar { width:100%; background:#003366; color:white; display:flex; justify-content:space-between; align-items:center; padding:12px 20px; position:fixed; top:0; left:0; z-index:100; box-shadow:0 2px 4px rgba(0,0,0,0.2); }
.topbar img { width:40px; margin-right:10px; }
.sidebar { position:fixed; top:60px; left:0; width:220px; height:calc(100vh - 60px); background:white; border-right:1px solid #ddd; padding-top:20px; }
.sidebar a { display:flex; align-items:center; gap:10px; padding:12px 20px; color:#333; text-decoration:none; font-size:15px; }
.sidebar a:hover { background:#003366; color:white; }
.content { margin-left:240px; margin-top:80px; padding:20px 40px; }
.title-bar { background:#003366; color:white; padding:12px; text-align:center; border-radius:8px; font-weight:600; letter-spacing:1px; margin-bottom:20px; }
table { width:100%; border-collapse:collapse; background:white; box-shadow:0 2px 6px rgba(0,0,0,0.1); border-radius:6px; overflow:hidden; }
th, td { padding:12px 15px; text-align:left; }
th { background:#0f437d; color:white; text-transform:uppercase; font-size:13px; }
tr:nth-child(even) { background:#f9f9f9; }
tr:hover { background:#e8f0ff; }
.btn { padding:6px 12px; border-radius:4px; text-decoration:none; color:white; font-size:13px; }
.btn-approve { background:#28a745; }
.btn-deny { background:#dc3545; }
</style>
</head>
<body>

<div class="topbar">
    <div class="left">
        <img src="../images/dowload.png" alt="Logo">
        <span>DigiVote</span>
    </div>
    <div class="right">
        <a href="profile.php" class="profile-icon">👤</a>
    </div>
</div>

<div class="sidebar">
    <img src="../images/dowload.png" alt="STI Logo">
    <a href="dashboard.php">🏠 Home</a>
    <a href="applicants.php">👤 Applicants</a>
    <a href="voting.php">🗳 Voting</a>
    <a href="results.php">📊 Results</a>
    <a href="set_date.php">🗓 Set Time & Date</a>
    <a href="admin_statistics.php">📈 Statistics</a>
    <a href="admin_helpdesk.php">❓ Helpdesk</a>
    <a href="about.php">ℹ️ About</a>
    <a href="add_user.php">➕ Add User</a>
</div>

<div class="content">
<div class="title-bar">APPLICANTS</div>
<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Strand/Course</th>
            <th>Year Level</th>
            <th>Section</th>
            <th>Gender</th>
            <th>Position</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php
        try {
            $stmt = $pdo->query("SELECT * FROM applicants ORDER BY id DESC");
            if ($stmt->rowCount() > 0) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $status = htmlspecialchars($row['status']);
                    $disableApprove = $status === 'approved' ? 'style="pointer-events:none;opacity:0.5;"' : '';
                    $disableDeny = $status === 'denied' ? 'style="pointer-events:none;opacity:0.5;"' : '';

                    echo "<tr>
                        <td>{$row['firstname']} {$row['lastname']}</td>
                        <td>{$row['strand_course']}</td>
                        <td>{$row['year_level']}</td>
                        <td>{$row['section']}</td>
                        <td>{$row['gender']}</td>
                        <td>{$row['position']}</td>
                        <td>{$row['status']}</td>
                        <td>
                            <a href='applicants_list.php?action=approve&id={$row['id']}' class='btn btn-approve' $disableApprove>Approve</a>
                            <a href='applicants.php?action=deny&id={$row['id']}' class='btn btn-deny' $disableDeny>Deny</a>
                        </td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='8' style='text-align:center;'>No applicants found</td></tr>";
            }
        } catch (PDOException $e) {
            echo "<tr><td colspan='8' style='color:red; text-align:center;'>Error: " . $e->getMessage() . "</td></tr>";
        }
        ?>
    </tbody>
</table>
</div>
</body>
</html>
