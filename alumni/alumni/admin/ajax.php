<?php
// Enable full error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
ob_start();

// Set JSON response type
header('Content-Type: application/json');

// Include required files
try {
    include 'db_connect.php';
    include 'admin_class.php';
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to include required files: ' . $e->getMessage()
    ]);
    exit;
}

// Determine action
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    $crud = new Action();
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to create Action instance: ' . $e->getMessage()
    ]);
    exit;
}

// Initialize response
$response = null;

switch ($action) {

    /* ------------------------------
       EVENT MANAGEMENT
    ------------------------------- */
    case 'save_event':
        if (!isset($_SESSION['login_id'])) {
            $response = ['status'=>'error', 'message'=>'Please login first.'];
            break;
        }
        try {
            // The save_event method now returns a JSON string, so we just pass it through
            $response = $crud->save_event();
        } catch (Exception $e) {
            $response = ['status'=>'error', 'message'=>'Error saving event: '.$e->getMessage()];
        }
        break;

    case 'delete_event':
        if (!isset($_SESSION['login_id'])) {
            $response = ['status'=>'error', 'message'=>'Please login first.'];
            break;
        }
        try {
            $id = intval($_POST['id'] ?? 0);
            if($id <= 0) {
                $response = ['status'=>'error', 'message'=>'Invalid Event ID.'];
                break;
            }
            // The delete_event method now returns a JSON string, so we just pass it through
            $response = $crud->delete_event($id);
        } catch (Exception $e) {
            $response = ['status'=>'error', 'message'=>'Error deleting event: '.$e->getMessage()];
        }
        break;

    case 'toggle_attendance':
        $response = isset($_SESSION['login_id']) 
                    ? $crud->toggle_attendance() 
                    : json_encode(['status'=>'error','message'=>'Please login first.']);
        break;

    /* ------------------------------
       COMMENT SYSTEM
    ------------------------------- */
    case 'save_comment':
        $response = $crud->save_comment();
        break;

    case 'get_comments':
        $event_id = $_GET['event_id'] ?? 0;
        $response = $crud->get_comments($event_id);
        break;

    case 'delete_comment':
        $response = $crud->delete_comment();
        break;

    /* ------------------------------
       JOB MANAGEMENT
    ------------------------------- */
    case 'save_job':
        // Debug: Log the received POST data
        error_log('Received job data: ' . print_r($_POST, true));
        
        // Check if required fields are present
        $required = ['company', 'job_title', 'job_type', 'location', 'description'];
        $missing = [];
        
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            $response = [
                'status' => 'error',
                'message' => 'Missing required fields: ' . implode(', ', $missing)
            ];
        } else {
            try {
                $response = $crud->save_job();
                error_log('Job saved successfully: ' . print_r($response, true));
            } catch (Exception $e) {
                $errorMsg = 'Error saving job: ' . $e->getMessage();
                error_log($errorMsg);
                $response = ['status' => 'error', 'message' => $errorMsg];
            }
        }
        break;

    /* ------------------------------
       ALUMNI REGISTRATION & LOGIN
    ------------------------------- */
    case 'register_alumni':
        try {
            $result = $crud->signup_user();
            $response = ($result === 'success') 
                        ? json_encode(['status'=>'success','message'=>'Registration completed successfully.'])
                        : json_encode(['status'=>'error','message'=>$result ?: 'Registration failed.']);
        } catch (Exception $e) {
            $response = json_encode(['status'=>'error','message'=>'Registration error: '.$e->getMessage()]);
        }
        break;

    case 'login':
        $response = $crud->login('Admin'); // Admin login
        break;

    case 'login2':
        $response = $crud->login('Alumni'); // Alumni login
        break;

    case 'logout':
    case 'logout2':
        $response = $crud->logout();
        break;

    case 'verify_alumni':
        try {
            $response = $crud->verify_alumni();
        } catch (Exception $e) {
            $response = json_encode(['status'=>'error','message'=>'Verification error: '.$e->getMessage()]);
        }
        break;

    /* ------------------------------
       ALUMNI FILTER
    ------------------------------- */
    case 'filter_alumni':
        try {
            $response = $crud->filter_alumni($_GET ?? $_POST);
        } catch (Exception $e) {
            $response = json_encode([
                'status'=>'error',
                'message'=>'Filtering error: '.$e->getMessage()
            ]);
        }
        break;

    default:
        $response = json_encode([
            'status'=>'error',
            'message'=>'Invalid or missing action: '.htmlspecialchars($action)
        ]);
        break;
}

// Ensure the response is a string (JSON encoded)
if (is_array($response) || is_object($response)) {
    $response = json_encode($response);
}

// Clean any output buffers and send the response
while (ob_get_level()) {
    ob_end_clean();
}

// Set the content type header
header('Content-Type: application/json');

// Send the response
echo $response;
exit;
