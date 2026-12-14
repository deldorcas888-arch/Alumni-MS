<?php
session_start();

class Action {
    private $conn;

    public function __construct() {
        include 'db_connect.php';
        $this->conn = $conn;
    }

    /* =====================================
       GENERIC LOGIN & LOGOUT METHODS
    ====================================== */
    public function login($role) {
        extract($_POST);
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE username = ? AND role = ?");
        $stmt->bind_param("ss", $username, $role);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['login_id'] = $user['id'];
                $_SESSION['login_name'] = $user['name'];
                $_SESSION['login_username'] = $user['username'];
                $_SESSION['login_role'] = $user['role'];
                return json_encode(['status' => 'success']);
            } else {
                return json_encode(['status' => 'error', 'message' => 'Incorrect password.']);
            }
        }
        return json_encode(['status' => 'error', 'message' => ucfirst($role) . ' account not found.']);
    }

    public function logout() {
        session_destroy();
        return json_encode(['status' => 'success']);
    }

    /* =====================================
       EVENT MANAGEMENT METHODS
    ====================================== */
    public function save_event() {
        try {
            $response = ['status' => 'error', 'message' => ''];
            $required = ['title', 'content', 'schedule'];
            $missing = [];
            
            // Check for required fields
            foreach ($required as $field) {
                if (empty(trim($_POST[$field] ?? ''))) {
                    $missing[] = ucfirst(str_replace('_',' ',$field));
                }
            }
            
            if ($missing) {
                return json_encode([
                    'status' => 'error',
                    'message' => 'Please fill in: '.implode(', ', $missing).'.'
                ]);
            }

            // Handle banner upload if this is a new event or banner is being updated
            $banner = '';
            if (isset($_FILES['banner']) && $_FILES['banner']['error'] == 0) {
                $upload_dir = 'assets/uploads/events/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = mime_content_type($_FILES['banner']['tmp_name']);
                
                if (!in_array($file_type, $allowed_types)) {
                    return json_encode([
                        'status' => 'error',
                        'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.'
                    ]);
                }
                
                $file_ext = pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION);
                $file_name = uniqid('event_') . '.' . $file_ext;
                $target_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['banner']['tmp_name'], $target_path)) {
                    $banner = 'events/' . $file_name;
                } else {
                    return json_encode([
                        'status' => 'error',
                        'message' => 'Failed to upload banner image.'
                    ]);
                }
            } elseif (empty($_POST['id']) && empty($_POST['old_banner'])) {
                return json_encode([
                    'status' => 'error',
                    'message' => 'Banner image is required.'
                ]);
            } else {
                // Keep existing banner if not updating
                $banner = $_POST['old_banner'] ?? '';
            }

            // Prepare data
            $data = [
                'title' => trim($_POST['title']),
                'content' => trim($_POST['content']),
                'schedule' => date('Y-m-d H:i:s', strtotime($_POST['schedule'])),
                'banner' => $banner
            ];
            
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                $data['id'] = intval($_POST['id']);
            }

            if (isset($data['id'])) {
                // Update existing event
                $sql = "UPDATE events SET title=?, content=?, schedule=?";
                $params = [$data['title'], $data['content'], $data['schedule']];
                $types = "sss";
                
                // Only update banner if a new one was uploaded
                if(!empty($data['banner'])) {
                    $sql .= ", banner=?";
                    $params[] = $data['banner'];
                    $types .= "s";
                }
                
                $sql .= " WHERE events_id=?";
                $params[] = $data['id'];
                $types .= "i";
                
                $stmt = $this->conn->prepare($sql);
                if($stmt === false) {
                    throw new Exception('Prepare failed: ' . $this->conn->error);
                }
                
                $bind_result = $stmt->bind_param($types, ...$params);
                if($bind_result === false) {
                    throw new Exception('Bind param failed: ' . $stmt->error);
                }
                
                $execute_result = $stmt->execute();
                if($execute_result === false) {
                    throw new Exception('Execute failed: ' . $stmt->error);
                }
                
                return json_encode([
                    'status' => 'success',
                    'message' => 'Event updated successfully.'
                ]);
            } else {
                // Insert new event
                if (empty($data['banner'])) {
                    return json_encode([
                        'status' => 'error',
                        'message' => 'Banner image is required.'
                    ]);
                }
                
                $sql = "INSERT INTO events (title, content, schedule, banner, date_created) VALUES (?, ?, ?, ?, NOW())";
                $stmt = $this->conn->prepare($sql);
                if($stmt === false) {
                    throw new Exception('Prepare failed: ' . $this->conn->error);
                }
                
                $bind_result = $stmt->bind_param(
                    "ssss",
                    $data['title'],
                    $data['content'],
                    $data['schedule'],
                    $data['banner']
                );
                
                if($bind_result === false) {
                    throw new Exception('Bind param failed: ' . $stmt->error);
                }
                
                $execute_result = $stmt->execute();
                if($execute_result === false) {
                    throw new Exception('Execute failed: ' . $stmt->error);
                }
                
                return json_encode([
                    'status' => 'success',
                    'message' => 'Event created successfully.',
                    'id' => $this->conn->insert_id
                ]);
            }
        } catch (Exception $e) {
            error_log($e->getMessage());
            return json_encode(['status'=>'error','message'=>'Failed to save event.']);
        }
    }

    public function delete_event($id = null) {
        try {
            // If no ID is provided, try to get it from POST
            if ($id === null) {
                $id = intval($_POST['id'] ?? 0);
            }
            
            if (!$id) {
                return json_encode([
                    'status' => 'error',
                    'message' => 'Invalid Event ID'
                ]);
            }

            // Check if event exists
            $check = $this->conn->prepare("SELECT banner FROM events WHERE events_id = ?");
            $check->bind_param("i", $id);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows === 0) {
                return json_encode([
                    'status' => 'error',
                    'message' => 'Event not found.'
                ]);
            }
            
            $event = $result->fetch_assoc();
            
            // Delete banner file if it exists
            if (!empty($event['banner']) && file_exists('assets/uploads/'.$event['banner'])) {
                @unlink('assets/uploads/'.$event['banner']);
            }

            // Delete related commits first (due to foreign key constraint)
            $delete_commits = $this->conn->prepare("DELETE FROM event_commits WHERE events_id = ?");
            $delete_commits->bind_param("i", $id);
            $delete_commits->execute();

            // Delete the event
            $stmt = $this->conn->prepare("DELETE FROM events WHERE events_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            return json_encode([
                'status' => 'success',
                'message' => 'Event deleted successfully.'
            ]);
            
        } catch (Exception $e) {
            error_log('Delete event error: ' . $e->getMessage());
            return json_encode([
                'status' => 'error',
                'message' => 'Failed to delete event: ' . $e->getMessage()
            ]);
        }
    }

    public function toggle_attendance() {
        if (!isset($_SESSION['login_id'])) return json_encode(['status'=>'error','message'=>'Login required.']);
        $event_id = $_POST['event_id'] ?? 0; $user_id = $_SESSION['login_id'];

        try {
            $check = $this->conn->prepare("SELECT * FROM event_commits WHERE events_id = ? AND user_id = ?");
            $check->bind_param("ii", $event_id, $user_id);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;

            if ($exists) {
                $stmt = $this->conn->prepare("DELETE FROM event_commits WHERE events_id = ? AND user_id = ?");
                $action = 'removed';
            } else {
                $stmt = $this->conn->prepare("INSERT INTO event_commits (events_id, user_id) VALUES (?, ?)");
                $action = 'added';
            }
            $stmt->bind_param("ii", $event_id, $user_id);
            $stmt->execute();

            $count = $this->conn->query("SELECT COUNT(*) as count FROM event_commits WHERE events_id=$event_id")->fetch_assoc()['count'];
            return json_encode(['status'=>'success','action'=>$action,'count'=>$count]);
        } catch(Exception $e){
            return json_encode(['status'=>'error','message'=>'Database error.']);
        }
    }

    /* =====================================
       COMMENTS METHODS
    ====================================== */
    public function save_comment() {
        if (!isset($_SESSION['login_id'])) return json_encode(['status'=>'error','message'=>'Login required.']);
        $event_id = $_POST['event_id'] ?? 0; $comment = trim($_POST['comment'] ?? '');
        $parent_id = $_POST['parent_id'] ?? 0; $user_id = $_SESSION['login_id'];
        if (!$comment) return json_encode(['status'=>'error','message'=>'Comment empty.']);

        $stmt = $this->conn->prepare("INSERT INTO event_comments (event_id,user_id,comment,parent_id) VALUES (?,?,?,?)");
        $stmt->bind_param("iisi",$event_id,$user_id,$comment,$parent_id);
        $stmt->execute();
        return json_encode([
            'status'=>'success',
            'comment_id'=>$stmt->insert_id,
            'comment'=>nl2br(htmlspecialchars($comment)),
            'user_name'=>$_SESSION['login_name'],
            'created_at'=>date('M j, Y g:i A')
        ]);
    }

    public function get_comments($event_id, $parent_id=0){
        $stmt = $this->conn->prepare("SELECT c.*, u.name as user_name, u.avatar FROM event_comments c JOIN users u ON c.user_id=u.id WHERE c.event_id=? AND c.parent_id=? ORDER BY c.created_at ASC");
        $stmt->bind_param("ii",$event_id,$parent_id);
        $stmt->execute(); $res=$stmt->get_result();
        $comments=[];
        while($row=$res->fetch_assoc()){
            $row['comment']=nl2br(htmlspecialchars($row['comment']));
            $row['created_at']=date('M j, Y g:i A', strtotime($row['created_at']));
            $row['is_author']=(isset($_SESSION['login_id']) && $row['user_id']==$_SESSION['login_id']);
            $row['replies']=$this->get_comment_replies($row['id']);
            $comments[]=$row;
        }
        return json_encode(['status'=>'success','comments'=>$comments]);
    }

    private function get_comment_replies($comment_id){
        $stmt=$this->conn->prepare("SELECT c.*, u.name as user_name, u.avatar FROM event_comments c JOIN users u ON c.user_id=u.id WHERE c.parent_id=? ORDER BY c.created_at ASC");
        $stmt->bind_param("i",$comment_id); $stmt->execute(); $res=$stmt->get_result();
        $replies=[];
        while($row=$res->fetch_assoc()){
            $row['comment']=nl2br(htmlspecialchars($row['comment']));
            $row['created_at']=date('M j, Y g:i A', strtotime($row['created_at']));
            $row['is_author']=(isset($_SESSION['login_id']) && $row['user_id']==$_SESSION['login_id']);
            $replies[]=$row;
        }
        return $replies;
    }

    public function delete_comment() {
        if (!isset($_SESSION['login_id'])) return json_encode(['status'=>'error','message'=>'Login required.']);
        $comment_id=$_POST['comment_id'] ?? 0; $user_id=$_SESSION['login_id'];
        $check=$this->conn->prepare("SELECT id FROM event_comments WHERE id=? AND user_id=?");
        $check->bind_param("ii",$comment_id,$user_id); $check->execute();
        if($check->get_result()->num_rows===0) return json_encode(['status'=>'error','message'=>'Only own comments can be deleted.']);
        $stmt=$this->conn->prepare("DELETE FROM event_comments WHERE id=? OR parent_id=?");
        $stmt->bind_param("ii",$comment_id,$comment_id); $stmt->execute();
        return json_encode(['status'=>'success']);
    }

    /* =====================================
       JOB MANAGEMENT METHODS
    ====================================== */
    public function save_job() {
        // Log the start of the save_job method
        error_log('Starting save_job method. Session data: ' . print_r($_SESSION, true));
        error_log('POST data: ' . print_r($_POST, true));
        
        try {
            // Check if user is logged in and is admin
            if (!isset($_SESSION['login_id'])) {
                error_log('User not logged in. Session data: ' . print_r($_SESSION, true));
                throw new Exception('You must be logged in to perform this action.');
            }
            
            if ($_SESSION['login_role'] !== 'Admin') {
                error_log('User does not have admin role. User role: ' . ($_SESSION['login_role'] ?? 'not set'));
                throw new Exception('You do not have permission to perform this action.');
            }

            // Required fields
            $required = ['company', 'job_title', 'location', 'description'];
            $missing = [];
            
            // Check for required fields
            foreach ($required as $field) {
                if (empty(trim($_POST[$field] ?? ''))) {
                    $missing[] = ucfirst(str_replace('_', ' ', $field));
                }
            }
            
            if (!empty($missing)) {
                throw new Exception('The following fields are required: ' . implode(', ', $missing));
            }
            
            // Prepare data for insertion - match database column names exactly
            $data = [
                'company' => trim($_POST['company']),
                'company_website' => trim($_POST['company_website'] ?? ''),
                'company_description' => trim($_POST['company_description'] ?? ''),
                'location' => trim($_POST['location']),
                'salary_range' => trim($_POST['salary_range'] ?? ''),
                'job_title' => trim($_POST['job_title']),
                'job_type' => trim($_POST['job_type'] ?? 'Full-time'),
                'description' => trim($_POST['description']),
                'requirements' => trim($_POST['requirements'] ?? ''),
                'benefits' => trim($_POST['benefits'] ?? ''),
                'application_instructions' => trim($_POST['application_instructions'] ?? ''),
                'contact_email' => trim($_POST['contact_email'] ?? ''),
                'status' => trim($_POST['status'] ?? 'Draft'),
                'users_id' => $_SESSION['login_id']
            ];
            
            // Handle application deadline
            if (!empty($_POST['application_deadline'])) {
                $data['application_deadline'] = date('Y-m-d', strtotime($_POST['application_deadline']));
            }
            
            // Prepare SQL query
            $fields = [];
            $placeholders = [];
            $types = '';
            $values = [];
            
            foreach ($data as $field => $value) {
                $fields[] = $field;
                $placeholders[] = '?';
                $types .= 's'; // All fields are treated as strings for simplicity
                $values[] = $value;
            }
            
            $fields[] = 'date_created';
            $placeholders[] = 'NOW()';
            
            $sql = "INSERT INTO job_listings (" . implode(', ', $fields) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            error_log('Executing SQL: ' . $sql);
            error_log('With values: ' . print_r($values, true));
            
            $stmt = $this->conn->prepare($sql);
            
            // Bind parameters if we have any
            if (!empty($values)) {
                $stmt->bind_param($types, ...$values);
            }
            
            // Execute the query
            if ($stmt->execute()) {
                $job_id = $this->conn->insert_id;
                error_log("Job saved successfully with ID: " . $job_id);
                return ['status' => 'success', 'message' => 'Job posted successfully!', 'id' => $job_id];
            } else {
                throw new Exception('Failed to save job: ' . $stmt->error);
            }
        } catch (Exception $e) {
            error_log('Error in save_job: ' . $e->getMessage());
            throw $e;
        }
    }

    /* =====================================
       HELPER METHODS
    ====================================== */
    private function handleFileUpload($input_name, $upload_dir, $old_file=''){
        if(!empty($_FILES[$input_name]['name'])){
            $file_name=time().'_'.basename($_FILES[$input_name]['name']);
            $tmp=$_FILES[$input_name]['tmp_name'];
            $ext=strtolower(pathinfo($file_name,PATHINFO_EXTENSION));
            $allowed=['jpeg','jpg','png','gif'];
            if(!in_array($ext,$allowed)) return false;
            if(!is_dir($upload_dir)) mkdir($upload_dir,0777,true);
            if(move_uploaded_file($tmp,$upload_dir.$file_name)){
                if($old_file && file_exists($upload_dir.$old_file)) @unlink($upload_dir.$old_file);
                return $file_name;
            } else return false;
        } elseif($old_file) return $old_file;
        else return false;
    }
}
?>
