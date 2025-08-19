<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
require_once('conf.php');
require __DIR__ . '/../vendor/autoload.php';

class MongoDBConnection
{
    private $mongoClient;
    private $db;
    private $secret_key;

    // Constructor fetches values from conf.php
    public function __construct()
    {
        global $dbHost, $dbPort, $dbName, $dbUsername, $dbPassword, $authSource, $secret_key;

        if (!empty($dbUsername) && !empty($dbPassword)) {
            $mongoURI = "mongodb://$dbUsername:$dbPassword@$dbHost:$dbPort/$dbName?authSource=$authSource";
        } else {
            $mongoURI = "mongodb://$dbHost:$dbPort/$dbName";
        }
        $this->mongoClient = new MongoDB\Client($mongoURI);
        $this->db = $this->mongoClient->$dbName;
        $this->secret_key = $secret_key;
    }

    
    // Destructor
    public function __destruct()
    {
        if ($this->mongoClient) {
            $this->mongoClient = null;
        }
    }

    public function getAdminDataFromToken($token)
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret_key, 'HS256'));
            return $decoded;
        } catch (Exception $e) {
            return null;
        }
    }

    public function selectCollection($collectionName)
    {
        return $this->db->$collectionName;
    }
}