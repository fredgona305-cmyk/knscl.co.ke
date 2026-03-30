<?php
include_once 'config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action == 'get') {
    // Calculate standings from matches
    $query = "SELECT t.id, t.name, t.logo,
              COUNT(CASE WHEN m.home_team_id = t.id THEN 1 END) + 
              COUNT(CASE WHEN m.away_team_id = t.id THEN 1 END) as played,
              COUNT(CASE WHEN (m.home_team_id = t.id AND m.home_score > m.away_score) OR 
                           (m.away_team_id = t.id AND m.away_score > m.home_score) THEN 1 END) as won,
              COUNT(CASE WHEN m.home_score = m.away_score THEN 1 END) as drawn,
              COUNT(CASE WHEN (m.home_team_id = t.id AND m.home_score < m.away_score) OR 
                           (m.away_team_id = t.id AND m.away_score < m.home_score) THEN 1 END) as lost,
              COALESCE(SUM(CASE WHEN m.home_team_id = t.id THEN m.home_score ELSE 0 END), 0) + 
              COALESCE(SUM(CASE WHEN m.away_team_id = t.id THEN m.away_score ELSE 0 END), 0) as goals_for,
              COALESCE(SUM(CASE WHEN m.home_team_id = t.id THEN m.away_score ELSE 0 END), 0) + 
              COALESCE(SUM(CASE WHEN m.away_team_id = t.id THEN m.home_score ELSE 0 END), 0) as goals_against
              FROM teams t
              LEFT JOIN matches m ON (m.home_team_id = t.id OR m.away_team_id = t.id) AND m.is_completed = 1
              GROUP BY t.id
              ORDER BY won DESC, drawn DESC, (goals_for - goals_against) DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $standings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate points and goal difference
    foreach($standings as &$team) {
        $team['points'] = ($team['won'] * 3) + $team['drawn'];
        $team['goal_difference'] = $team['goals_for'] - $team['goals_against'];
    }
    
    echo json_encode(["success" => true, "standings" => $standings]);
}

if($action == 'top_scorers') {
    $query = "SELECT p.*, t.name as team_name 
              FROM players p 
              LEFT JOIN teams t ON p.team_id = t.id 
              WHERE p.goals > 0 
              ORDER BY p.goals DESC, p.games_played ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $scorers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "scorers" => $scorers]);
}
?>