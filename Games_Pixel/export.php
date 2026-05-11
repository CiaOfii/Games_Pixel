<?php
require_once 'config.php';

$db = getDB();

$format = $_GET['format'] ?? 'csv';
$filter_level = isset($_GET['level']) ? intval($_GET['level']) : 0;
$filter_period = $_GET['period'] ?? 'all';

$where = [];
if ($filter_level > 0) $where[] = "level_reached = $filter_level";
if ($filter_period === 'week') $where[] = "played_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
if ($filter_period === 'month') $where[] = "played_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$result = $db->query("SELECT * FROM scores $where_sql ORDER BY score DESC");

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=arcade_quiz_scores_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Rank', 'Player', 'Score', 'Accuracy', 'Grade', 'Level', 'Time', 'Date']);
    
    $rank = 1;
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $rank++,
            $row['player_name'],
            $row['score'],
            $row['accuracy'] . '%',
            $row['rank_grade'],
            $row['level_reached'],
            $row['time_taken'],
            $row['played_at']
        ]);
    }
    fclose($output);
}

$db->close();
exit;
?>