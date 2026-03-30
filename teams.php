<?php
include_once 'config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action == 'get') {
    $query = "SELECT * FROM teams ORDER BY name ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "teams" => $teams]);
}

if($action == 'create') {
    $data = json_decode(file_get_contents("php://input"));
    
    $logo_path = '';
    if(isset($data->logo) && !empty($data->logo)) {
        $logo_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $data->logo));
        $logo_name = 'team_' . time() . '.png';
        file_put_contents('../uploads/' . $logo_name, $logo_data);
        $logo_path = 'uploads/' . $logo_name;
    }
    
    $query = "INSERT INTO teams (name, logo, manager, coach, secretary, phone, email, address, password) 
              VALUES (:name, :logo, :manager, :coach, :secretary, :phone, :email, :address, :password)";
    
    $stmt = $conn->prepare($query);
    $hashed_password = password_hash($data->password, PASSWORD_DEFAULT);
    
    $stmt->bindParam(':name', $data->name);
    $stmt->bindParam(':logo', $logo_path);
    $stmt->bindParam(':manager', $data->manager);
    $stmt->bindParam(':coach', $data->coach);
    $stmt->bindParam(':secretary', $data->secretary);
    $stmt->bindParam(':phone', $data->phone);
    $stmt->bindParam(':email', $data->email);
    $stmt->bindParam(':address', $data->address);
    $stmt->bindParam(':password', $hashed_password);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Team created successfully", "id" => $conn->lastInsertId()]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to create team"]);
    }
}

if($action == 'update') {
    $data = json_decode(file_get_contents("php://input"));
    
    $query = "UPDATE teams SET name=:name, manager=:manager, coach=:coach, secretary=:secretary, 
              phone=:phone, email=:email, address=:address WHERE id=:id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    $stmt->bindParam(':name', $data->name);
    $stmt->bindParam(':manager', $data->manager);
    $stmt->bindParam(':coach', $data->coach);
    $stmt->bindParam(':secretary', $data->secretary);
    $stmt->bindParam(':phone', $data->phone);
    $stmt->bindParam(':email', $data->email);
    $stmt->bindParam(':address', $data->address);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Team updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update team"]);
    }
}

if($action == 'delete') {
    $data = json_decode(file_get_contents("php://input"));
    $query = "DELETE FROM teams WHERE id=:id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Team deleted successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete team"]);
    }
}
?>