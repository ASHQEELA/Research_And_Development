<?php
return function ($pdo) {
    // Repair legacy role names from older RDI builds so Phase 2 permissions apply.
    $roleExists=$pdo->prepare("SELECT COUNT(*) FROM roles WHERE slug=?");
    $roleExists->execute(array('researcher'));
    if($roleExists->fetchColumn()){
        $pdo->prepare("UPDATE users SET role='researcher' WHERE role IN ('user','member')")->execute();
        $pdo->prepare("UPDATE member_invites SET initial_role='researcher' WHERE initial_role IN ('user','member')")->execute();
    }

    // Ensure the Phase 2 permission definitions exist even if the database was
    // upgraded from a build that did not seed them through install.php.
    $perm=$pdo->prepare("INSERT INTO permissions(permission_key,name,description) VALUES(?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description)");
    $rows=array(
        array('view_projects','View projects','View projects the user is permitted to access.'),
        array('manage_projects','Manage projects','Create and manage project details, resources, papers and members.'),
        array('comment_projects','Comment on projects','Participate in project discussion threads.'),
        array('assign_projects','Assign projects','Assign RDI members to projects.')
    );
    foreach($rows as $row)$perm->execute($row);

    // Restore the intended Phase 2 defaults. INSERT IGNORE preserves explicit
    // user-level overrides while repairing missing role mappings.
    $map=$pdo->prepare("INSERT IGNORE INTO role_permissions(role_slug,permission_key) VALUES(?,?)");
    foreach(array('view_projects','manage_projects','comment_projects','assign_projects') as $p){
        $map->execute(array('super_admin',$p));
        $map->execute(array('admin',$p));
    }
    foreach(array('view_projects','comment_projects') as $p)$map->execute(array('researcher',$p));

    // A project leader must be able to see their own project through the same
    // membership-scoped queries used for researchers.
    $pdo->prepare("INSERT IGNORE INTO project_memberships(project_id,user_id,membership_role)
                   SELECT id,leader_user_id,'Project Lead' FROM projects
                   WHERE leader_user_id IS NOT NULL AND leader_user_id<>''")->execute();
};
