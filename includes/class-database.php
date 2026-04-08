<?php
/**
 * Database Wrapper Class
 * Provides clean interface for database operations with prepared statements
 */

class Database {
    private $conn;
    private $stmt;
    private $error;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * Prepare statement
     * @param string $query
     * @return $this
     */
    public function prepare($query) {
        $this->stmt = $this->conn->prepare($query);
        
        if (!$this->stmt) {
            $this->error = 'Prepare failed: ' . $this->conn->error;
            logMessage($this->error, 'ERROR');
        }
        
        return $this;
    }
    
    /**
     * Bind parameters
     * @param string $types
     * @param mixed ...$params
     * @return $this
     */
    public function bind($types, ...$params) {
        if (!$this->stmt) {
            return $this;
        }
        
        $this->stmt->bind_param($types, ...$params);
        return $this;
    }
    
    /**
     * Execute query
     * @return bool
     */
    public function execute() {
        if (!$this->stmt) {
            return false;
        }
        
        if (!$this->stmt->execute()) {
            $this->error = 'Execute failed: ' . $this->stmt->error;
            logMessage($this->error, 'ERROR');
            return false;
        }
        
        return true;
    }
    
    /**
     * Get all results
     * @return array
     */
    public function results() {
        if (!$this->stmt) {
            return [];
        }
        
        $result = $this->stmt->get_result();
        $records = [];
        
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        
        return $records;
    }
    
    /**
     * Get single result
     * @return array|null
     */
    public function single() {
        if (!$this->stmt) {
            return null;
        }
        
        $result = $this->stmt->get_result();
        return $result->fetch_assoc();
    }
    
    /**
     * Get row count
     * @return int
     */
    public function rowCount() {
        return $this->stmt ? $this->stmt->num_rows : 0;
    }
    
    /**
     * Get affected rows
     * @return int
     */
    public function affectedRows() {
        return $this->conn->affected_rows;
    }
    
    /**
     * Get last insert ID
     * @return int
     */
    public function lastId() {
        return $this->conn->insert_id;
    }
    
    /**
     * Get error message
     * @return string
     */
    public function getError() {
        return $this->error;
    }
    
    /**
     * Check if error exists
     * @return bool
     */
    public function hasError() {
        return !empty($this->error);
    }
    
    /**
     * Clear error
     */
    public function clearError() {
        $this->error = '';
    }
    
    /**
     * Get connection
     * @return mysqli
     */
    public function getConnection() {
        return $this->conn;
    }
}

?>
