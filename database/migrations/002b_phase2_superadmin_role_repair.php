<?php
return function ($pdo) {
    // Normalize legacy Super Admin role spellings from older RDI builds.
    // The canonical role slug everywhere in Phase 2 is `super_admin`.
    $pdo->prepare("UPDATE users SET role='super_admin' WHERE LOWER(REPLACE(REPLACE(TRIM(role),'-','_'),' ','_')) IN ('superadmin','super_admin','super_administrator','superadministrator')")->execute();
    $pdo->prepare("UPDATE member_invites SET initial_role='super_admin' WHERE LOWER(REPLACE(REPLACE(TRIM(initial_role),'-','_'),' ','_')) IN ('superadmin','super_admin','super_administrator','superadministrator')")->execute();

    // Ensure the canonical role row exists.
    $role=$pdo->prepare("INSERT INTO roles(slug,name,description,is_system) VALUES(?,?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),is_system=1");
    $role->execute(array('super_admin','Super Admin','Full platform administration and RBAC control.'));

    // Ensure all project permissions exist and are mapped to Super Admin.
    $perm=$pdo->prepare("INSERT INTO permissions(permission_key,name,description) VALUES(?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description)");
    $rows=array(
        array('view_projects','View projects','View projects the user is permitted to access.'),
        array('manage_projects','Manage projects','Create and manage project details, resources, papers and members.'),
        array('comment_projects','Comment on projects','Participate in project discussion threads.'),
        array('assign_projects','Assign projects','Assign RDI members to projects.')
    );
    foreach($rows as $row)$perm->execute($row);
    $map=$pdo->prepare("INSERT IGNORE INTO role_permissions(role_slug,permission_key) VALUES('super_admin',?)");
    foreach(array('view_projects','manage_projects','comment_projects','assign_projects') as $p)$map->execute(array($p));

    // Super Admin access should never depend on stale explicit project revocations.
    // Delete only project-specific overrides for canonical Super Admin accounts.
    $pdo->prepare("DELETE up FROM user_permissions up JOIN users u ON u.id=up.user_id WHERE u.role='super_admin' AND up.permission_key IN ('view_projects','manage_projects','comment_projects','assign_projects')")->execute();
};
