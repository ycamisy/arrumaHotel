<?php
// ==================== api.php ====================
// API REST para Sistema Skymilles
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Lidar com requisições OPTIONS (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'Skymilles');
define('DB_USER', 'root');
define('DB_PASS', '');

// Classe de conexão com banco de dados
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'message' => 'Erro de conexão: ' . $e->getMessage(),
                'error' => true
            ], JSON_UNESCAPED_UNICODE));
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
}

// Classe base para respostas
class Response {
    public static function send($success, $message, $data = null, $code = 200) {
        http_response_code($code);
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ==================== GERENCIADOR DE VOOS ====================
class VooManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function cadastrar($data) {
        try {
            // Validar campos obrigatórios
            $campos = ['origem', 'destino', 'codigo', 'saida', 'chegada', 'frequencia', 'companhia', 'assentos', 'status', 'modelo', 'valor'];
            foreach ($campos as $campo) {
                if (empty($data[$campo])) {
                    Response::send(false, "Campo obrigatório faltando: $campo", null, 400);
                }
            }
            
            $sql = "INSERT INTO voos (origem, destino, codigo, saida, chegada, frequencia, 
                    companhia, assentos, status, modelo, valor) 
                    VALUES (:origem, :destino, :codigo, :saida, :chegada, :frequencia, 
                    :companhia, :assentos, :status, :modelo, :valor)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':origem' => $data['origem'],
                ':destino' => $data['destino'],
                ':codigo' => strtoupper($data['codigo']),
                ':saida' => $data['saida'],
                ':chegada' => $data['chegada'],
                ':frequencia' => $data['frequencia'],
                ':companhia' => $data['companhia'],
                ':assentos' => (int)$data['assentos'],
                ':status' => $data['status'],
                ':modelo' => $data['modelo'],
                ':valor' => $data['valor']
            );
            
            $data['id'] = $this->db->lastInsertId();
            Response::send(true, "Voo cadastrado com sucesso!", $data, 201);
        } catch(PDOException $e) {
            Response::send(false, "Erro ao cadastrar: " . $e->getMessage(), null, 400);
        }
    }
    
    public function listar() {
        try {
            $sql = "SELECT * FROM voos ORDER BY saida DESC";
            $stmt = $this->db->query($sql);
            $voos = $stmt->fetchAll();
            
            Response::send(true, "Voos listados com sucesso", $voos);
        } catch(PDOException $e) {
            Response::send(false, "Erro ao listar: " . $e->getMessage(), null, 500);
        }
    }
    
    public function buscar($id) {
        try {
            $sql = "SELECT * FROM voos WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => (int)$id]);
            $voo = $stmt->fetch();
            
            if ($voo) {
                Response::send(true, "Voo encontrado", $voo);
            } else {
                Response::send(false, "Voo não encontrado", null, 404);
            }
        } catch(PDOException $e) {
            Response::send(false, "Erro: " . $e->getMessage(), null, 500);
        }
    }
    
    public function atualizar($data) {
        try {
            if (empty($data['id'])) {
                Response::send(false, "ID do voo não fornecido", null, 400);
            }
            
            $sql = "UPDATE voos SET 
                    origem = :origem, destino = :destino, codigo = :codigo,
                    saida = :saida, chegada = :chegada, frequencia = :frequencia,
                    companhia = :companhia, assentos = :assentos, status = :status,
                    modelo = :modelo, valor = :valor
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([
                ':id' => (int)$data['id'],
                ':origem' => $data['origem'],
                ':destino' => $data['destino'],
                ':codigo' => strtoupper($data['codigo']),
                ':saida' => $data['saida'],
                ':chegada' => $data['chegada'],
                ':frequencia' => $data['frequencia'],
                ':companhia' => $data['companhia'],
                ':assentos' => (int)$data['assentos'],
                ':status' => $data['status'],
                ':modelo' => $data['modelo'],
                ':valor' => $data['valor']
            ]);
            
            if ($stmt->rowCount() > 0) {
                Response::send(true, "Voo atualizado!", $data);
            } else {
                Response::send(false, "Nenhuma alteração realizada", null, 304);
            }
        } catch(PDOException $e) {
            Response::send(false, "Erro: " . $e->getMessage(), null, 400);
        }
    }
    
    public function deletar($id) {
        try {
            $sql = "DELETE FROM voos WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([':id' => (int)$id]);
            
            if ($stmt->rowCount() > 0) {
                Response::send(true, "Voo deletado com sucesso!");
            } else {
                Response::send(false, "Voo não encontrado", null, 404);
            }
        } catch(PDOException $e) {
            Response::send(false, "Erro: " . $e->getMessage(), null, 500);
        }
    }
}

// ==================== GERENCIADOR DE RESERVAS ====================
class ReservaManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function cadastrar($data) {
        try {
            // Gerar código único de reserva
            $codigoReserva = 'RES-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $sql = "INSERT INTO reservas (codigo_reserva, nome, email, telefone, cpf, 
                    data_partida, num_pessoas, observacoes, destino_id, destino_nome, 
                    preco_unitario, valor_total, status) 
                    VALUES (:codigo_reserva, :nome, :email, :telefone, :cpf, :data_partida, 
                    :num_pessoas, :observacoes, :destino_id, :destino_nome, :preco_unitario, 
                    :valor_total, :status)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':codigo_reserva' => $codigoReserva,
                ':nome' => $data['nome'],
                ':email' => $data['email'],
                ':telefone' => $data['telefone'],
                ':cpf' => preg_replace('/[^0-9]/', '', $data['cpf']),
                ':data_partida' => $data['data_partida'],
                ':num_pessoas' => $data['num_pessoas'],
                ':observacoes' => $data['observacoes'] ?? null,
                ':destino_id' => $data['destino_id'],
                ':destino_nome' => $data['destino_nome'],
                ':preco_unitario' => $data['preco_unitario'],
                ':valor_total' => $data['valor_total'],
                ':status' => $data['status'] ?? 'pendente'
            ]);
            
            $data['id'] = $this->db->lastInsertId();
            $data['codigo_reserva'] = $codigoReserva;
            
            Response::send(true, "Reserva criada com sucesso!", $data, 201);
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao criar reserva: " . $e->getMessage(), null, 400);
        }
    }
    
    public function listar() {
        try {
            $sql = "SELECT * FROM reservas ORDER BY data_criacao DESC";
            $stmt = $this->db->query($sql);
            $reservas = $stmt->fetchAll();
            
            Response::send(true, "Reservas listadas com sucesso", $reservas);
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao listar reservas: " . $e->getMessage(), null, 500);
        }
    }
    
    public function buscar($id) {
        try {
            $sql = "SELECT * FROM reservas WHERE id = :id OR codigo_reserva = :codigo";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id, ':codigo' => $id]);
            $reserva = $stmt->fetch();
            
            if ($reserva) {
                Response::send(true, "Reserva encontrada", $reserva);
            } else {
                Response::send(false, "Reserva não encontrada", null, 404);
            }
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao buscar reserva: " . $e->getMessage(), null, 500);
        }
    }
    
    public function atualizarStatus($id, $status) {
        try {
            $statusPermitidos = ['pendente', 'confirmada', 'cancelada'];
            if (!in_array($status, $statusPermitidos)) {
                Response::send(false, "Status inválido", null, 400);
            }
            
            $sql = "UPDATE reservas SET status = :status WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([':status' => $status, ':id' => $id]);
            
            if ($resultado && $stmt->rowCount() > 0) {
                Response::send(true, "Status atualizado com sucesso!");
            } else {
                Response::send(false, "Reserva não encontrada", null, 404);
            }
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao atualizar status: " . $e->getMessage(), null, 500);
        }
    }
}

// ==================== GERENCIADOR DE DESTINOS ====================
class DestinoManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function listar() {
        try {
            $sql = "SELECT * FROM destinos WHERE ativo = 1 ORDER BY nome";
            $stmt = $this->db->query($sql);
            $destinos = $stmt->fetchAll();
            
            Response::send(true, "Destinos listados com sucesso", $destinos);
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao listar destinos: " . $e->getMessage(), null, 500);
        }
    }
    
    public function buscar($id) {
        try {
            $sql = "SELECT * FROM destinos WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $destino = $stmt->fetch();
            
            if ($destino) {
                Response::send(true, "Destino encontrado", $destino);
            } else {
                Response::send(false, "Destino não encontrado", null, 404);
            }
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao buscar destino: " . $e->getMessage(), null, 500);
        }
    }
}

// ==================== GERENCIADOR DE USUÁRIOS ====================
class UsuarioManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function login($login, $senha) {
        try {
            $sql = "SELECT u.*, c.nome_cliente, c.CPF, c.telefone 
                    FROM Usuario u 
                    LEFT JOIN Cliente c ON u.cod_cliente = c.cod_cliente 
                    WHERE u.login = :login AND u.senha = :senha";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':login' => $login, ':senha' => $senha]);
            $usuario = $stmt->fetch();
            
            if ($usuario) {
                // Remover senha da resposta
                unset($usuario['senha']);
                Response::send(true, "Login realizado com sucesso!", $usuario);
            } else {
                Response::send(false, "Login ou senha incorretos", null, 401);
            }
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao realizar login: " . $e->getMessage(), null, 500);
        }
    }
    
    public function verificarAdmin($codUsuario) {
        try {
            $sql = "SELECT is_admin FROM Usuario WHERE cod_usuario = :cod";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':cod' => $codUsuario]);
            $result = $stmt->fetch();
            
            Response::send(true, "Verificação realizada", [
                'is_admin' => (bool)($result['is_admin'] ?? false)
            ]);
            
        } catch(PDOException $e) {
            Response::send(false, "Erro ao verificar permissões: " . $e->getMessage(), null, 500);
        }
    }
}

// ==================== ROTEAMENTO DA API ====================
try {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    $resource = $_GET['resource'] ?? '';
    
    // Log para debug
    error_log("Método: $method, Action: $action, Resource: $resource");
    
    // Se não especificar resource, assumir 'voos' por padrão
    if (empty($resource)) {
        $resource = 'voos';
    }
    
    $inputData = null;
    if (in_array($method, ['POST', 'PUT'])) {
        $inputData = json_decode(file_get_contents('php://input'), true);
        if ($inputData === null && $_SERVER['CONTENT_LENGTH'] > 0) {
            Response::send(false, "JSON inválido", null, 400);
        }
    }
    
    // ROTEAMENTO
    if ($resource === 'voos') {
        $manager = new VooManager();
        
        switch($action) {
            case 'listar':
                $manager->listar();
                break;
            case 'buscar':
                $id = $_GET['id'] ?? 0;
                $manager->buscar($id);
                break;
            case 'cadastrar':
                if ($method !== 'POST') {
                    Response::send(false, "Método não permitido. Use POST", null, 405);
                }
                if (!$inputData) {
                    Response::send(false, "Dados não fornecidos", null, 400);
                }
                $manager->cadastrar($inputData);
                break;
            case 'atualizar':
                if (!in_array($method, ['POST', 'PUT'])) {
                    Response::send(false, "Método não permitido. Use POST ou PUT", null, 405);
                }
                if (!$inputData) {
                    Response::send(false, "Dados não fornecidos", null, 400);
                }
                $manager->atualizar($inputData);
                break;
            case 'deletar':
                if ($method !== 'DELETE') {
                    Response::send(false, "Método não permitido. Use DELETE", null, 405);
                }
                $id = $_GET['id'] ?? 0;
                if (empty($id)) {
                    Response::send(false, "ID não fornecido", null, 400);
                }
                $manager->deletar($id);
                break;
            default:
                Response::send(false, "Ação inválida: $action. Use: listar, buscar, cadastrar, atualizar, deletar", null, 400);
        }
    } else if ($resource === 'reservas') {
        $manager = new ReservaManager();
        
        switch($action) {
            case 'cadastrar':
                if ($method !== 'POST') {
                    Response::send(false, "Método não permitido. Use POST", null, 405);
                }
                $manager->cadastrar($inputData);
                break;
            case 'listar':
                if ($method === 'GET') {
                    try {
                        $email = $_GET['email'] ?? null;
                        
                        if (!$email) {
                            throw new Exception('Email não fornecido');
                        }
                        
                        $sql = "SELECT 
                                    r.id,
                                    r.codigo_reserva,
                                    r.email,
                                    CASE 
                                        WHEN r.tipo = 'voo' THEN r.destino_nome
                                        WHEN r.tipo = 'pacote' THEN r.destino_nome
                                        ELSE r.destino_nome
                                    END as destino_nome,
                                    r.data_partida,
                                    r.num_pessoas,
                                    r.valor_total,
                                    r.observacoes,
                                    r.status,
                                    r.data_criacao,
                                    r.tipo
                                FROM reservas 
                                WHERE email = ? 
                                ORDER BY data_criacao DESC";
                        
                        $stmt = $this->db->prepare($sql);
                        $stmt->execute([$email]);
                        $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        Response::send(true, "Reservas listadas com sucesso", $reservas);
                    } catch (Exception $e) {
                        Response::send(false, $e->getMessage(), null, 400);
                    }
                } else {
                    Response::send(false, "Método não permitido. Use GET", null, 405);
                }
                break;
            case 'buscar':
                $id = $_GET['id'] ?? '';
                $manager->buscar($id);
                break;
            case 'atualizar_status':
                if ($method !== 'PUT') {
                    Response::send(false, "Método não permitido", null, 405);
                }
                $manager->atualizarStatus($inputData['id'], $inputData['status']);
                break;
            default:
                Response::send(false, "Ação não especificada para reservas", null, 400);
        }
    } else if ($resource === 'destinos') {
        $manager = new DestinoManager();
        
        switch($action) {
            case 'listar':
                $manager->listar();
                break;
            case 'buscar':
                $id = $_GET['id'] ?? 0;
                $manager->buscar($id);
                break;
            default:
                Response::send(false, "Ação não especificada para destinos", null, 400);
        }
    } else if ($resource === 'usuario') {
        $manager = new UsuarioManager();
        
        switch($action) {
            case 'login':
                if ($method !== 'POST') {
                    Response::send(false, "Método não permitido. Use POST", null, 405);
                }
                $manager->login($inputData['login'], $inputData['senha']);
                break;
            case 'verificar_admin':
                $cod = $_GET['cod_usuario'] ?? 0;
                $manager->verificarAdmin($cod);
                break;
            default:
                Response::send(false, "Ação não especificada para usuário", null, 400);
        }
    } else {
        Response::send(false, "Recurso não encontrado: $resource", [
            'recursos_disponiveis' => ['voos', 'reservas', 'destinos', 'usuario']
        ], 404);
    }
    
} catch(Exception $e) {
    error_log("Erro: " . $e->getMessage());
    Response::send(false, "Erro interno: " . $e->getMessage(), null, 500);
}
?>