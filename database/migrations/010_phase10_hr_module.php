<?php
return function($pdo){
    $hasColumn=function($table,$column) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute(array($table,$column));return (bool)$st->fetchColumn();};
    $hasIndex=function($table,$index) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");$st->execute(array($table,$index));return (bool)$st->fetchColumn();};

    if(!$hasColumn('hr_requests','pay_period'))$pdo->prepare("ALTER TABLE hr_requests ADD COLUMN pay_period CHAR(7) NULL AFTER request_note")->execute();
    if(!$hasColumn('hr_documents','source_snapshot'))$pdo->prepare("ALTER TABLE hr_documents ADD COLUMN source_snapshot LONGTEXT NULL AFTER content")->execute();
    if(!$hasColumn('hr_documents','updated_at'))$pdo->prepare("ALTER TABLE hr_documents ADD COLUMN updated_at DATETIME NULL DEFAULT NULL AFTER created_at")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS hr_employees (
      user_id VARCHAR(64) PRIMARY KEY,
      position_title VARCHAR(160) NULL,
      employment_type ENUM('Full-time','Part-time','Contract','Intern','Volunteer') NOT NULL DEFAULT 'Full-time',
      employment_status ENUM('Active','Probation','On Leave','Suspended','Resigned','Terminated','Inactive') NOT NULL DEFAULT 'Active',
      joining_date DATE NULL,
      reporting_manager_user_id VARCHAR(64) NULL,
      work_location VARCHAR(160) NULL,
      emergency_contact_name VARCHAR(160) NULL,
      emergency_contact_phone VARCHAR(80) NULL,
      notes TEXT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_hr_employee_status(employment_status),
      INDEX idx_hr_employee_manager(reporting_manager_user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS hr_salary_records (
      id VARCHAR(64) PRIMARY KEY,
      user_id VARCHAR(64) NOT NULL,
      basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
      allowances DECIMAL(12,2) NOT NULL DEFAULT 0,
      deductions DECIMAL(12,2) NOT NULL DEFAULT 0,
      currency CHAR(3) NOT NULL DEFAULT 'BDT',
      effective_from DATE NOT NULL,
      effective_to DATE NULL,
      note VARCHAR(500) NULL,
      created_by VARCHAR(64) NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_hr_salary_user_from(user_id,effective_from),
      INDEX idx_hr_salary_effective(user_id,effective_from,effective_to)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS hr_attendance (
      id VARCHAR(64) PRIMARY KEY,
      user_id VARCHAR(64) NOT NULL,
      attendance_date DATE NOT NULL,
      status ENUM('Present','Absent','Leave','Remote','Holiday') NOT NULL DEFAULT 'Present',
      check_in TIME NULL,
      check_out TIME NULL,
      note VARCHAR(500) NULL,
      recorded_by VARCHAR(64) NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_hr_attendance_user_date(user_id,attendance_date),
      INDEX idx_hr_attendance_date(attendance_date,status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS hr_leave_requests (
      id VARCHAR(64) PRIMARY KEY,
      user_id VARCHAR(64) NOT NULL,
      leave_type VARCHAR(80) NOT NULL,
      start_date DATE NOT NULL,
      end_date DATE NOT NULL,
      reason TEXT NULL,
      status ENUM('Requested','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Requested',
      admin_note TEXT NULL,
      reviewed_by VARCHAR(64) NULL,
      requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      reviewed_at DATETIME NULL,
      INDEX idx_hr_leave_user(user_id,requested_at),
      INDEX idx_hr_leave_status(status,start_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS hr_certificate_history (
      id VARCHAR(64) PRIMARY KEY,
      user_id VARCHAR(64) NOT NULL,
      request_id VARCHAR(64) NOT NULL,
      document_id VARCHAR(64) NOT NULL,
      document_type VARCHAR(80) NOT NULL,
      document_number VARCHAR(100) NOT NULL,
      uploaded_file_id VARCHAR(64) NULL,
      issued_by VARCHAR(64) NULL,
      issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_hr_certificate_request(request_id),
      INDEX idx_hr_certificate_user(user_id,issued_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS hr_nda_records (
      id VARCHAR(64) PRIMARY KEY,
      user_id VARCHAR(64) NOT NULL,
      request_id VARCHAR(64) NOT NULL,
      document_id VARCHAR(64) NOT NULL,
      status ENUM('Issued','Signed','Void') NOT NULL DEFAULT 'Issued',
      uploaded_file_id VARCHAR(64) NULL,
      signed_by_name VARCHAR(160) NULL,
      signed_at DATETIME NULL,
      issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_hr_nda_request(request_id),
      INDEX idx_hr_nda_user(user_id,issued_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("INSERT INTO hr_employees(user_id,joining_date,employment_status)
      SELECT u.id,u.join_date,CASE WHEN u.status='Active' THEN 'Active' WHEN u.status='Deactivated' THEN 'Inactive' ELSE 'Probation' END
      FROM users u LEFT JOIN hr_employees e ON e.user_id=u.id WHERE e.user_id IS NULL AND u.deleted_at IS NULL")->execute();

    $permissions=array(
      'view_hr_records'=>'View HR employee records',
      'manage_hr_records'=>'Manage HR employee records',
      'manage_attendance'=>'Manage attendance records',
      'request_leave'=>'Request personal leave',
      'manage_leave_requests'=>'Approve or reject leave requests',
      'view_salary_data'=>'View confidential salary records',
      'manage_salary_data'=>'Manage confidential salary records'
    );
    $ins=$pdo->prepare("INSERT INTO permissions(permission_key,name,description) VALUES(?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description)");
    foreach($permissions as $key=>$name)$ins->execute(array($key,$name,$name));
    $grant=$pdo->prepare("INSERT IGNORE INTO role_permissions(role_slug,permission_key) VALUES(?,?)");
    foreach(array('view_hr_records','manage_hr_records','manage_attendance','request_leave','manage_leave_requests') as $p)$grant->execute(array('admin',$p));
    foreach(array('request_leave') as $p){$grant->execute(array('researcher',$p));$grant->execute(array('intern',$p));}

    if(!$hasIndex('hr_requests','idx_hr_requests_pay_period'))$pdo->prepare("ALTER TABLE hr_requests ADD INDEX idx_hr_requests_pay_period(user_id,pay_period,status)")->execute();
};
