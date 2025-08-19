<?php
class PermissionMiddleware {
    private static $instance = null;
    
    private function __construct() {}
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function checkPermission($moduleLink, $action) {
        global $section;
        
        $modules = is_array($section) ? $section['modules'] : $section->modules;
        
        foreach ($modules as $module) {
            $moduleData = is_array($module) ? $module : (array)$module;
            
            if ($moduleData['links'] == $moduleLink) {
                return isset($moduleData[$action]) && $moduleData[$action] == 1;
            }
            
            if (isset($moduleData['sub_module'])) {
                $subModules = is_array($moduleData['sub_module']) ? 
                             $moduleData['sub_module'] : 
                             (array)$moduleData['sub_module'];
                             
                foreach ($subModules as $subModule) {
                    $subModuleData = is_array($subModule) ? $subModule : (array)$subModule;
                    
                    if ($subModuleData['links'] == $moduleLink) {
                        return isset($subModuleData[$action]) && 
                               $subModuleData[$action] == 1;
                    }
                }
            }
        }
        return false;
    }

    public function handleRequest($moduleLink) {
        if (isset($_POST['update']) && !$this->checkPermission($moduleLink, 'update')) {
            $this->sendUnauthorizedResponse();
            return false;
        }
        return true;
    }

    private function sendUnauthorizedResponse() {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'غير مصرح بهذا الإجراء']);
        exit;
    }
} 