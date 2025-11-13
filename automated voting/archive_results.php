<?php
include("admin/dbcon.php");
session_start();

/*** ✅ Fetch results (no date filter; always show) ***/
$query = "
    SELECT c.candidate_id, 
        CONCAT(c.firstname, ' ', c.lastname) AS name,
        c.position AS position,
        COUNT(v.vote_id) AS total_votes
    FROM candidates c
    LEFT JOIN votes v ON c.candidate_id = v.candidate_id
    GROUP BY c.candidate_id, c.firstname, c.lastname, c.position
    ORDER BY total_votes DESC;
";
$stmt = $pdo->query($query);
?>
<!DOCTYPE html>
<html>
<head>
<title>Archived Results</title>
<style>
.winner{ background:#ffeccc!important; font-weight:bold; }
</style>
</head>
<body>
<h1>📁 Archived Results</h1>

<?php 
$currentPosition = null;
$firstRow = true;

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

    if ($currentPosition !== $row['position']) {
        if ($currentPosition !== null) echo "</tbody></table>";

        $currentPosition = $row['position'];
        $firstRow = true;
        echo "<h2>".htmlspecialchars($currentPosition)."</h2>";
        echo "<table border=1 cellpadding=10><thead><tr>
                <th>Candidate</th>
                <th>Total Votes</th>
              </tr></thead><tbody>";
    }

    $rowClass = $firstRow ? "winner" : "";
?>
    <tr class="<?= $rowClass ?>">
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td><?= $row['total_votes'] ?></td>
    </tr>
<?php
    $firstRow = false;
}

if ($currentPosition !== null) {
    echo "</tbody></table>";
}
?>
</body>
</html>
