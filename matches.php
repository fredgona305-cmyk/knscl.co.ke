<?php
include_once 'config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action == 'get') {
    $query = "SELECT m.*, ht.name as home_team_name, at.name as away_team_name 
              FROM matches m 
              LEFT JOIN teams ht ON m.home_team_id = ht.id 
              LEFT JOIN teams at ON m.away_team_id = at.id 
              ORDER BY m.date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "matches" => $matches]);
}

if($action == 'create') {
    $data = json_decode(file_get_contents("php://input"));
    
    $query = "INSERT INTO matches (date, home_team_id, away_team_id, venue, home_score, away_score, is_completed, referee_id, referee_name) 
              VALUES (:date, :home_team_id, :away_team_id, :venue, :home_score, :away_score, :is_completed, :referee_id, :referee_name)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':date', $data->date);
    $stmt->bindParam(':home_team_id', $data->home_team_id);
    $stmt->bindParam(':away_team_id', $data->away_team_id);
    $stmt->bindParam(':venue', $data->venue);
    $stmt->bindParam(':home_score', $data->home_score);
    $stmt->bindParam(':away_score', $data->away_score);
    $is_completed = isset($data->is_completed) ? $data->is_completed : 0;
    $stmt->bindParam(':is_completed', $is_completed);
    $stmt->bindParam(':referee_id', $data->referee_id);
    $stmt->bindParam(':referee_name', $data->referee_name);
    
    if($stmt->execute()) {
        $match_id = $conn->lastInsertId();
        
        // Insert goalscorers
        if(isset($data->goalscorers) && is_array($data->goalscorers)) {
            foreach($data->goalscorers as $scorer) {
                $query = "INSERT INTO match_goalscorers (match_id, player_id, player_name, team_name, team_side, goals) 
                          VALUES (:match_id, :player_id, :player_name, :team_name, :team_side, :goals)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':match_id', $match_id);
                $stmt->bindParam(':player_id', $scorer->player_id);
                $stmt->bindParam(':player_name', $scorer->player_name);
                $stmt->bindParam(':team_name', $scorer->team_name);
                $stmt->bindParam(':team_side', $scorer->team_side);
                $stmt->bindParam(':goals', $scorer->goals);
                $stmt->execute();
                
                // Update player goals
                $query = "UPDATE players SET goals = goals + :goals, games_played = games_played + 1 WHERE id=:player_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':goals', $scorer->goals);
                $stmt->bindParam(':player_id', $scorer->player_id);
                $stmt->execute();
            }
        }
        
        // Insert cards
        if(isset($data->cards) && is_array($data->cards)) {
            foreach($data->cards as $card) {
                $query = "INSERT INTO match_cards (match_id, player_id, player_name, team_name, card_type) 
                          VALUES (:match_id, :player_id, :player_name, :team_name, :card_type)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':match_id', $match_id);
                $stmt->bindParam(':player_id', $card->player_id);
                $stmt->bindParam(':player_name', $card->player_name);
                $stmt->bindParam(':team_name', $card->team_name);
                $stmt->bindParam(':card_type', $card->card_type);
                $stmt->execute();
                
                // Update player cards
                if($card->card_type == 'yellow') {
                    $query = "UPDATE players SET cards_yellow = cards_yellow + 1 WHERE id=:player_id";
                } elseif($card->card_type == 'red') {
                    $query = "UPDATE players SET cards_red = cards_red + 1, suspension_matches = suspension_matches + 3 WHERE id=:player_id";
                } elseif($card->card_type == '2yellows') {
                    $query = "UPDATE players SET cards_two_yellows = cards_two_yellows + 1, cards_yellow = cards_yellow + 2, suspension_matches = suspension_matches + 1 WHERE id=:player_id";
                }
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':player_id', $card->player_id);
                $stmt->execute();
            }
        }
        
        // Update team stats
        if($is_completed && $data->home_score !== null && $data->away_score !== null) {
            updateTeamStats($conn, $data->home_team_id, $data->away_team_id, $data->home_score, $data->away_score);
        }
        
        echo json_encode(["success" => true, "message" => "Match created successfully", "id" => $match_id]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to create match"]);
    }
}

if($action == 'update') {
    $data = json_decode(file_get_contents("php://input"));
    
    $query = "UPDATE matches SET date=:date, home_team_id=:home_team_id, away_team_id=:away_team_id, 
              venue=:venue, home_score=:home_score, away_score=:away_score, is_completed=:is_completed, 
              referee_id=:referee_id, referee_name=:referee_name WHERE id=:id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    $stmt->bindParam(':date', $data->date);
    $stmt->bindParam(':home_team_id', $data->home_team_id);
    $stmt->bindParam(':away_team_id', $data->away_team_id);
    $stmt->bindParam(':venue', $data->venue);
    $stmt->bindParam(':home_score', $data->home_score);
    $stmt->bindParam(':away_score', $data->away_score);
    $is_completed = isset($data->is_completed) ? $data->is_completed : 0;
    $stmt->bindParam(':is_completed', $is_completed);
    $stmt->bindParam(':referee_id', $data->referee_id);
    $stmt->bindParam(':referee_name', $data->referee_name);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Match updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update match"]);
    }
}

if($action == 'delete') {
    $data = json_decode(file_get_contents("php://input"));
    $query = "DELETE FROM matches WHERE id=:id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Match deleted successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete match"]);
    }
}

function updateTeamStats($conn, $home_id, $away_id, $home_score, $away_score) {
    // This would normally update a team_stats table
    // For now, we'll just return success
    return true;
}
?>