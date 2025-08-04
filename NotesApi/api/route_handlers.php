<?php
function handle_notes($method) {
    global $db;
    header('Content-Type: application/json');
    
    switch ($method) {
        case 'GET':
            $result = $db->query("SELECT * FROM notes");
            echo json_encode($result->fetchAll(PDO::FETCH_ASSOC));
            break;
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $db->prepare("INSERT INTO notes (name) VALUES (:name)");
            $stmt->execute([':name' => $data['name']]);
            echo json_encode(["success" => true]);
            break;
        case 'PUT':
            parse_str(file_get_contents("php://input"), $data);
            $stmt = $db->prepare("UPDATE notes SET name = :name WHERE id = :id");
            $stmt->execute([':name' => $data['name'], ':id' => $data['id']]);
            echo json_encode(["success" => true]);
            break;
        case 'DELETE':
            parse_str(file_get_contents("php://input"), $data);
            $stmt = $db->prepare("DELETE FROM notes WHERE id = :id");
            $stmt->execute([':id' => $data['id']]);
            echo json_encode(["success" => true]);
            break;
        default:
            http_response_code(405);
            echo json_encode(["error" => "Method Not Allowed"]);
    }
}
?>
