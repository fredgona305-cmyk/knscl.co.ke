<?php
include_once 'config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action == 'login') {
    $data = json_decode(file_get_contents("php://input"));
    $username = $data->username;
    $password = $data->password;
    
    $query = "SELECT * FROM users WHERE username = :username LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if(password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['team_id'] = $row['team_id'];
            
            echo json_encode([
                "success" => true,
                "user" => [
                    "id" => $row['id'],
                    "username" => $row['username'],
                    "role" => $row['role'],
                    "team_id" => $row['team_id']
                ]
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Invalid password"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "User not found"]);
    }
}

if($action == 'logout') {
    session_destroy();
    echo json_encode(["success" => true, "message" => "Logged out successfully"]);
}

if($action == 'check') {
    if(isset($_SESSION['user_id'])) {
        echo json_encode([
            "success" => true,
            "user" => [
                "id" => $_SESSION['user_id'],
                "username" => $_SESSION['username'],
                "role" => $_SESSION['role'],
                "team_id" => $_SESSION['team_id']
            ]
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Not logged in"]);
    }
}
?>