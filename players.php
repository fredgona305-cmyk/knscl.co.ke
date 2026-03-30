<?php
include_once 'config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action == 'get') {
    $team_id = isset($_GET['team_id']) ? $_GET['team_id'] : '';
    
    if($team_id) {
        $query = "SELECT * FROM players WHERE team_id = :team_id ORDER BY name ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':team_id', $team_id);
    } else {
        $query = "SELECT p.*, t.name as team_name FROM players p 
                  LEFT JOIN teams t ON p.team_id = t.id 
                  ORDER BY p.name ASC";
        $stmt = $conn->prepare($query);
    }
    
    $stmt->execute();
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "players" => $players]);
}

if($action == 'create') {
    $data = json_decode(file_get_contents("php://input"));
    
    $photo_path = '';
    if(isset($data->photo) && !empty($data->photo)) {
        $photo_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $data->photo));
        $photo_name = 'player_' . time() . '.png';
        file_put_contents('../uploads/' . $photo_name, $photo_data);
        $photo_path = 'uploads/' . $photo_name;
    }
    
    $query = "INSERT INTO players (player_id, team_id, name, position, number, date_of_birth, card_number, photo, is_verified) 
              VALUES (:player_id, :team_id, :name, :position, :number, :dob, :card_number, :photo, :is_verified)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':player_id', $data->player_id);
    $stmt->bindParam(':team_id', $data->team_id);
    $stmt->bindParam(':name', $data->name);
    $stmt->bindParam(':position', $data->position);
    $stmt->bindParam(':number', $data->number);
    $stmt->bindParam(':dob', $data->date_of_birth);
    $stmt->bindParam(':card_number', $data->card_number);
    $stmt->bindParam(':photo', $photo_path);
    $stmt->bindParam(':is_verified', $data->is_verified);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Player created successfully", "id" => $conn->lastInsertId()]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to create player"]);
    }
}

if($action == 'update') {
    $data = json_decode(file_get_contents("php://input"));
    
    $query = "UPDATE players SET name=:name, position=:position, number=:number, date_of_birth=:dob, 
              card_number=:card_number, is_verified=:is_verified WHERE id=:id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    $stmt->bindParam(':name', $data->name);
    $stmt->bindParam(':position', $data->position);
    $stmt->bindParam(':number', $data->number);
    $stmt->bindParam(':dob', $data->date_of_birth);
    $stmt->bindParam(':card_number', $data->card_number);
    $stmt->bindParam(':is_verified', $data->is_verified);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Player updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update player"]);
    }
}

if($action == 'delete') {
    $data = json_decode(file_get_contents("php://input"));
    $query = "DELETE FROM players WHERE id=:id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Player deleted successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete player"]);
    }
}

if($action == 'pending') {
    $query = "SELECT * FROM pending_players ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "players" => $players]);
}

if($action == 'submit_pending') {
    $data = json_decode(file_get_contents("php://input"));
    
    $photo_path = '';
    if(isset($data->photo) && !empty($data->photo)) {
        $photo_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $data->photo));
        $photo_name = 'pending_' . time() . '.png';
        file_put_contents('../uploads/' . $photo_name, $photo_data);
        $photo_path = 'uploads/' . $photo_name;
    }
    
    $query = "INSERT INTO pending_players (team_id, team_name, name, position, number, date_of_birth, card_number, photo, submitted_by, submitted_date) 
              VALUES (:team_id, :team_name, :name, :position, :number, :dob, :card_number, :photo, :submitted_by, :submitted_date)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':team_id', $data->team_id);
    $stmt->bindParam(':team_name', $data->team_name);
    $stmt->bindParam(':name', $data->name);
    $stmt->bindParam(':position', $data->position);
    $stmt->bindParam(':number', $data->number);
    $stmt->bindParam(':dob', $data->date_of_birth);
    $stmt->bindParam(':card_number', $data->card_number);
    $stmt->bindParam(':photo', $photo_path);
    $stmt->bindParam(':submitted_by', $data->submitted_by);
    $stmt->bindParam(':submitted_date', date('Y-m-d'));
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Player submitted for verification", "id" => $conn->lastInsertId()]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to submit player"]);
    }
}

if($action == 'approve_pending') {
    $data = json_decode(file_get_contents("php://input"));
    
    // Get pending player data
    $query = "SELECT * FROM pending_players WHERE id=:id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    $stmt->execute();
    $pending = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($pending) {
        // Generate player ID
        $player_id = 'KLFSC' . str_pad($data->player_number, 4, '0', STR_PAD_LEFT);
        
        // Insert into players table
        $query = "INSERT INTO players (player_id, team_id, name, position, number, date_of_birth, card_number, photo, is_verified) 
                  VALUES (:player_id, :team_id, :name, :position, :number, :dob, :card_number, :photo, :is_verified)";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':player_id', $player_id);
        $stmt->bindParam(':team_id', $pending['team_id']);
        $stmt->bindParam(':name', $pending['name']);
        $stmt->bindParam(':position', $pending['position']);
        $stmt->bindParam(':number', $pending['number']);
        $stmt->bindParam(':dob', $pending['date_of_birth']);
        $stmt->bindParam(':card_number', $pending['card_number']);
        $stmt->bindParam(':photo', $pending['photo']);
        $is_verified = 1;
        $stmt->bindParam(':is_verified', $is_verified);
        
        if($stmt->execute()) {
            // Update pending status
            $query = "UPDATE pending_players SET status='approved' WHERE id=:id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $data->id);
            $stmt->execute();
            
            echo json_encode(["success" => true, "message" => "Player approved successfully", "player_id" => $player_id]);
        } else {
            echo json_encode(["success" => false, "message" => "Failed to approve player"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Pending player not found"]);
    }
}

if($action == 'reject_pending') {
    $data = json_decode(file_get_contents("php://input"));
    
    $query = "UPDATE pending_players SET status='rejected', rejection_reason=:reason WHERE id=:id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    $stmt->bindParam(':reason', $data->reason);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Player rejected"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to reject player"]);
    }
}
?>