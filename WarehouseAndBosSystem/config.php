<?php
// BRANCH SYSTEM CONFIGURATION (PART 2)
// Separate from Warehouse System (Part 1)

// Database Configuration - BRANCH ONLY
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'branch_system');  // Changed to branch_system

// Application Configuration
define('SITE_URL', 'http://localhost/warehouse+bos%20system/');
define('SITE_NAME', 'Branch System');

// Warehouse API Configuration (for communication with Part 1)
define('WAREHOUSE_API_URL', 'http://localhost/warehouse_system/api/');
define('WAREHOUSE_API_KEY', 'your-api-key-here'); // Get this from warehouse admin

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour

// Create database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die('Connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

// Timezone
date_default_timezone_set('UTC');

// Custom session handler for multi-user support
class DatabaseSessionHandler implements SessionHandlerInterface {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    public function open($save_path, $session_name) {
        // Create sessions table if it doesn't exist (with branch_id for better tracking)
        $sql = "CREATE TABLE IF NOT EXISTS user_sessions (
            session_id VARCHAR(128) PRIMARY KEY,
            user_id INT NOT NULL DEFAULT 0,
            branch_id INT NOT NULL DEFAULT 0,
            session_data TEXT,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_branch_id (branch_id),
            INDEX idx_user_branch (user_id, branch_id),
            INDEX idx_last_activity (last_activity)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        @mysqli_query($this->conn, $sql);
        
        // Add branch_id column if table exists but column doesn't
        $check_column = @mysqli_query($this->conn, "SHOW COLUMNS FROM user_sessions LIKE 'branch_id'");
        if (!$check_column || mysqli_num_rows($check_column) == 0) {
            @mysqli_query($this->conn, "ALTER TABLE user_sessions ADD COLUMN branch_id INT NOT NULL DEFAULT 0 AFTER user_id");
            @mysqli_query($this->conn, "ALTER TABLE user_sessions ADD INDEX idx_branch_id (branch_id)");
            @mysqli_query($this->conn, "ALTER TABLE user_sessions ADD INDEX idx_user_branch (user_id, branch_id)");
        }
        
        return true;
    }
    
    public function close() {
        return true;
    }
    
    public function read($session_id) {
        $session_id = mysqli_real_escape_string($this->conn, $session_id);
        $result = mysqli_query($this->conn, "SELECT session_data FROM user_sessions WHERE session_id = '$session_id'");
        if ($result && $row = mysqli_fetch_assoc($result)) {
            return $row['session_data'];
        }
        return '';
    }
    
    public function write($session_id, $session_data) {
        $session_id = mysqli_real_escape_string($this->conn, $session_id);
        $session_data = mysqli_real_escape_string($this->conn, $session_data);
        
        // Get user_id and branch_id from session data - try multiple methods
        $user_id = 0;
        $branch_id = 0;
        
        // Method 1: From $_SESSION if available (most reliable)
        if (isset($_SESSION['user_id'])) {
            $user_id = intval($_SESSION['user_id']);
        }
        if (isset($_SESSION['branch_id'])) {
            $branch_id = intval($_SESSION['branch_id']);
        }
        
        // Method 2: Extract from serialized session data (PHP serialize format)
        if ($user_id == 0 && preg_match('/user_id\|i:(\d+)/', $session_data, $matches)) {
            $user_id = intval($matches[1]);
        }
        if ($branch_id == 0 && preg_match('/branch_id\|i:(\d+)/', $session_data, $matches)) {
            $branch_id = intval($matches[1]);
        }
        
        // Method 3: Check existing session in database
        if ($user_id == 0 || $branch_id == 0) {
            $check = mysqli_query($this->conn, "SELECT user_id, branch_id FROM user_sessions WHERE session_id = '$session_id'");
            if ($check && $row = mysqli_fetch_assoc($check)) {
                if ($user_id == 0) $user_id = intval($row['user_id']);
                if ($branch_id == 0) $branch_id = intval($row['branch_id']);
            }
        }
        
        $sql = "INSERT INTO user_sessions (session_id, user_id, branch_id, session_data, last_activity) 
                VALUES ('$session_id', $user_id, $branch_id, '$session_data', NOW())
                ON DUPLICATE KEY UPDATE 
                session_data = '$session_data', 
                user_id = $user_id,
                branch_id = $branch_id,
                last_activity = NOW()";
        return mysqli_query($this->conn, $sql);
    }
    
    public function destroy($session_id) {
        $session_id = mysqli_real_escape_string($this->conn, $session_id);
        return mysqli_query($this->conn, "DELETE FROM user_sessions WHERE session_id = '$session_id'");
    }
    
    public function gc($maxlifetime) {
        $sql = "DELETE FROM user_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL $maxlifetime SECOND)";
        return mysqli_query($this->conn, $sql);
    }
}

// Set custom session handler BEFORE session_start()
if (session_status() == PHP_SESSION_NONE) {
    // Use custom session handler for multi-user support
    $handler = new DatabaseSessionHandler($conn);
    session_set_save_handler($handler, true);
    
    // Configure session
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    
    // Multi-user session support: Each user gets their own session cookie
    // Format: PHPSESSID_{user_id} - allows multiple users in same browser
    $session_name = 'PHPSESSID'; // Default for non-logged-in users
    
    if (isset($_COOKIE) && is_array($_COOKIE)) {
        // Find all user-specific session cookies (PHPSESSID_1, PHPSESSID_2, etc.)
        $user_sessions = [];
        foreach ($_COOKIE as $name => $value) {
            if (preg_match('/^PHPSESSID_(\d+)$/', $name, $matches) && !empty($value)) {
                $user_sessions[] = $name;
            }
        }
        
        // If we have user-specific session cookies, use the first one
        // Note: Each browser tab maintains its own session cookie
        // When multiple users are logged in, each tab will have its own cookie
        // The browser sends the appropriate cookie for each request
        if (!empty($user_sessions)) {
            $session_name = $user_sessions[0];
        }
    }
    
    // Set session name before starting (critical for multi-user support)
    session_name($session_name);
    
    session_start();
    
    // Validate session ownership - ensure session belongs to logged-in user
    if (isset($_SESSION['user_id'])) {
        $current_session_id = session_id();
        $current_session_name = session_name();
        $session_user_id = intval($_SESSION['user_id']);
        $session_branch_id = isset($_SESSION['branch_id']) ? intval($_SESSION['branch_id']) : 0;
        
        // Validate that session name matches user_id (for user-specific sessions)
        if (preg_match('/^PHPSESSID_(\d+)$/', $current_session_name, $matches)) {
            $session_name_user_id = intval($matches[1]);
            if ($session_name_user_id !== $session_user_id) {
                // Session name doesn't match user_id - clear session
                $_SESSION = [];
                session_destroy();
                // Session cleared - page will redirect to login if authentication is required
            }
        }
        
        // Check if session in database belongs to this user
        $check = mysqli_query($conn, "SELECT user_id, branch_id FROM user_sessions WHERE session_id = '" . mysqli_real_escape_string($conn, $current_session_id) . "'");
        if ($check && $row = mysqli_fetch_assoc($check)) {
            $db_user_id = intval($row['user_id']);
            $db_branch_id = intval($row['branch_id']);
            
            // If session doesn't belong to current user, clear it
            if ($db_user_id > 0 && ($db_user_id !== $session_user_id || $db_branch_id !== $session_branch_id)) {
                // Session mismatch - clear it
                $_SESSION = [];
                session_destroy();
                // Session cleared - page will redirect to login if authentication is required
            }
        }
    }
    
    // Regenerate session ID periodically for security
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) {
        // Regenerate session ID every 30 minutes
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}
?>
