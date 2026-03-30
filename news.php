<?php
include_once 'config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action == 'get') {
    $query = "SELECT * FROM news ORDER BY date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "news" => $news]);
}

if($action == 'create') {
    $data = json_decode(file_get_contents("php://input"));
    
    $image_path = '';
    if(isset($data->image) && !empty($data->image)) {
        $image_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $data->image));
        $image_name = 'news_' . time() . '.png';
        file_put_contents('../uploads/' . $image_name, $image_data);
        $image_path = 'uploads/' . $image_name;
    }
    
    $query = "INSERT INTO news (title, content, image, date, created_by) 
              VALUES (:title, :content, :image, :date, :created_by)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':title', $data->title);
    $stmt->bindParam(':content', $data->content);
    $stmt->bindParam(':image', $image_path);
    $stmt->bindParam(':date', $data->date);
    $created_by = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $stmt->bindParam(':created_by', $created_by);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "News created successfully", "id" => $conn->lastInsertId()]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to create news"]);
    }
}

if($action == 'update') {
    $data = json_decode(file_get_contents("php://input"));
    
    $query = "UPDATE news SET title=:title, content=:content, date=:date WHERE id=:id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    $stmt->bindParam(':title', $data->title);
    $stmt->bindParam(':content', $data->content);
    $stmt->bindParam(':date', $data->date);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "News updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update news"]);
    }
}

if($action == 'delete') {
    $data = json_decode(file_get_contents("php://input"));
    $query = "DELETE FROM news WHERE id=:id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $data->id);
    
    if($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "News deleted successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete news"]);
    }
}
?>