<?php

// front controller
require_once __DIR__ . '/../dao/ProductoDAO.php';

$pdo = new PDO('mysql:host=localhost;dbname=soap_demo;charset=utf8', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dao = new ProductoDAO($pdo);

//headers son opcionales
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Origin: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit; //CORS preflight request

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = trim($path, '/');
$partes = explode('/', $path);
$recurso = $partes[0] ?? '';
$id = isset($partes[1]) ? (int)$partes[1] : null;
$input = json_decode(file_get_contents('php://input'), true);
try {
    if ($recurso !== 'productos') {
        http_response_code(404);
        echo json_encode(['error' => 'Recurso no encontrado']);
        exit;
    }
    switch ($method) {
        case 'GET':
            if ($id) {
                $producto = $dao->porId($id);
                if ($producto) {
                    echo json_encode($producto);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'Producto no encontrado']);
                }
            } else {
                $productos = $dao->obtenerTodos();
                echo json_encode($productos);
            }
            break;
        case 'POST':
            $nuevoId = $dao->insertar($input);
            http_response_code(201);
            echo json_encode(['id' => $nuevoId]);
            break;
        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'ID es requerido para actualizar']);
                exit;
            }
            $actualizado = $dao->actualizar($id, $input['nombre'], $input['precio']);
            if ($actualizado) {
                echo json_encode(['mensaje' => 'Producto actualizado']);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Producto no encontrado']);
            }
            break;
        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'ID es requerido para eliminar']);
                exit;
            }
            $eliminado = $dao->eliminar($id);
            if ($eliminado) {
                echo json_encode(['mensaje' => 'Producto eliminado']);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Producto no encontrado']);
            }
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}


?>