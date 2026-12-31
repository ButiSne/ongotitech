<?php
/**
 * Ongoti Tech Self-Service Portal
 * Input Validation & Sanitization
 */

class Validator {
    private $errors = [];

    /**
     * Validate email address
     */
    public function validateEmail($email) {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addError('email', 'Invalid email address');
            return false;
        }
        return $email;
    }

    /**
     * Validate password strength
     */
    public function validatePassword($password) {
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            $this->addError('password', 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters');
            return false;
        }

        // Check for complexity
        if (!preg_match('/[A-Z]/', $password)) {
            $this->addError('password', 'Password must contain at least one uppercase letter');
            return false;
        }

        if (!preg_match('/[a-z]/', $password)) {
            $this->addError('password', 'Password must contain at least one lowercase letter');
            return false;
        }

        if (!preg_match('/[0-9]/', $password)) {
            $this->addError('password', 'Password must contain at least one number');
            return false;
        }

        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $this->addError('password', 'Password must contain at least one special character');
            return false;
        }

        return true;
    }

    /**
     * Validate username
     */
    public function validateUsername($username) {
        $username = trim($username);
        if (strlen($username) < 3 || strlen($username) > 50) {
            $this->addError('username', 'Username must be between 3 and 50 characters');
            return false;
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            $this->addError('username', 'Username can only contain letters, numbers, underscores, and hyphens');
            return false;
        }

        return $username;
    }

    /**
     * Validate required field
     */
    public function validateRequired($value, $field_name) {
        $value = trim($value);
        if (empty($value)) {
            $this->addError($field_name, ucfirst($field_name) . ' is required');
            return false;
        }
        return $value;
    }

    /**
     * Validate min length
     */
    public function validateMinLength($value, $min, $field_name) {
        if (strlen($value) < $min) {
            $this->addError($field_name, ucfirst($field_name) . ' must be at least ' . $min . ' characters');
            return false;
        }
        return true;
    }

    /**
     * Validate max length
     */
    public function validateMaxLength($value, $max, $field_name) {
        if (strlen($value) > $max) {
            $this->addError($field_name, ucfirst($field_name) . ' must not exceed ' . $max . ' characters');
            return false;
        }
        return true;
    }

    /**
     * Validate phone number
     */
    public function validatePhone($phone) {
        $phone = preg_replace('/[^0-9+\-\s()]/', '', $phone);
        if (strlen($phone) < 7 || strlen($phone) > 20) {
            $this->addError('phone', 'Invalid phone number');
            return false;
        }
        return $phone;
    }

    /**
     * Validate URL
     */
    public function validateURL($url) {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $this->addError('url', 'Invalid URL');
            return false;
        }
        return $url;
    }

    /**
     * Validate file upload
     */
    public function validateFile($file, $field_name = 'file') {
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            $this->addError($field_name, 'No file uploaded');
            return false;
        }

        // Check file size
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            $this->addError($field_name, 'File size exceeds ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . 'MB limit');
            return false;
        }

        // Check file extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS)) {
            $this->addError($field_name, 'File type not allowed. Allowed types: ' . implode(', ', ALLOWED_EXTENSIONS));
            return false;
        }

        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed_mimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/jpeg',
            'image/png',
            'image/gif',
            'text/plain',
            'application/zip',
        ];

        if (!in_array($mime, $allowed_mimes)) {
            $this->addError($field_name, 'Invalid file type');
            return false;
        }

        return true;
    }

    /**
     * Sanitize string input
     */
    public function sanitizeString($value) {
        return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize HTML input (preserves basic formatting)
     */
    public function sanitizeHTML($value) {
        $allowed_tags = '<p><br><strong><em><u><a><ul><ol><li><blockquote>';
        return htmlspecialchars(strip_tags(trim($value), $allowed_tags), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize email
     */
    public function sanitizeEmail($email) {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }

    /**
     * Validate SQL date
     */
    public function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }

    /**
     * Add error message
     */
    private function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    /**
     * Get all errors
     */
    public function getErrors() {
        return $this->errors;
    }

    /**
     * Get specific field error
     */
    public function getError($field) {
        return $this->errors[$field] ?? null;
    }

    /**
     * Check if has errors
     */
    public function hasErrors() {
        return !empty($this->errors);
    }

    /**
     * Check if field has error
     */
    public function hasError($field) {
        return isset($this->errors[$field]) && !empty($this->errors[$field]);
    }
}

// Global validation instance
$validator = new Validator();
