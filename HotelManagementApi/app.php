<?php
// Connect to SQLite database
$db = new SQLite3('Gym_api.db');

//Create tables for users and products if they dont exist
$db->exec("CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE,
    password TEXT,
    gender TEXT,
    
    is_admin INTEGER DEFAULT 0
)");
$db->exec("CREATE TABLE IF NOT EXISTS  (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    description TEXT,
    price REAL
)");

//Helper function to return JSON responses
function respond($status, $message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data]);
    exit;
}

//Register or login user
function authenticate($db, $username, $password) {
    $stmt = $db->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->bindValue(':username', $username);
    $result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if ($result) {
        // Login - verify password
        if (password_verify($password, $result['password'])) {
            return $result['is_admin'] ? "admin" : "user";
        } else {
            respond("error", "Invalid credentials");
        }
    } else {
        // Register - store hashed password
        $stmt = $db->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
        $stmt->bindValue(':username', $username);
        $stmt->bindValue(':password', password_hash($password, PASSWORD_BCRYPT));
        $stmt->execute();
        return "user";
    }
}

// Get authorization
if (!empty($_SERVER['PHP_AUTH_USER']) && !empty($_SERVER['PHP_AUTH_PW'])) {
    $role = authenticate($db, $_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']);
} else {
    respond("error", "Authorization required");
}

// Handle API requests
$method = $_SERVER['REQUEST_METHOD'];
$path = explode('/', trim($_SERVER['PATH_INFO'], '/'));

if ($role == "admin") {
    // Admin - CRUD operations on products
    if ($path[0] == "products") {
        if ($method == "GET") {
            $stmt = $db->query("SELECT * FROM products");
            $products = [];
            while ($row = $stmt->fetchArray(SQLITE3_ASSOC)) {
                $products[] = $row;
            }
            respond("success", "Products retrieved", $products);

        } elseif ($method == "POST") {
            $input = json_decode(file_get_contents('php://input'), true);
            $stmt = $db->prepare("INSERT INTO products (name, description, price) VALUES (:name, :description, :price)");
            $stmt->bindValue(':name', $input['name']);
            $stmt->bindValue(':description', $input['description']);
            $stmt->bindValue(':price', $input['price']);
            $stmt->execute();
            respond("success", "Product created");

        } elseif ($method == "PUT" && isset($path[1])) {
            $input = json_decode(file_get_contents('php://input'), true);
            $stmt = $db->prepare("UPDATE products SET name = :name, description = :description, price = :price WHERE id = :id");
            $stmt->bindValue(':name', $input['name']);
            $stmt->bindValue(':description', $input['description']);
            $stmt->bindValue(':price', $input['price']);
            $stmt->bindValue(':id', $path[1], SQLITE3_INTEGER);
            $stmt->execute();
            respond("success", "Product updated");

        } elseif ($method == "DELETE" && isset($path[1])) {
            $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
            $stmt->bindValue(':id', $path[1], SQLITE3_INTEGER);
            $stmt->execute();
            respond("success", "Product deleted");

        } else {
            respond("error", "Invalid request");
        }
    } else {
        respond("error", "Endpoint not found");
    }

} else {
    // User - can only view products
    if ($method == "GET" && $path[0] == "products") {
        $stmt = $db->query("SELECT * FROM products");
        $products = [];
        while ($row = $stmt->fetchArray(SQLITE3_ASSOC)) {
            $products[] = $row;
        }
        respond("success", "Products retrieved", $products);
    } else {
        respond("error", "Only viewing allowed for regular users");
    }
}
?>
