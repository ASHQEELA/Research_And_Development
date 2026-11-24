<?php
return function($pdo){
    $tableExists=function($table) use($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
        $st->execute(array($table));
        return (bool)$st->fetchColumn();
    };

    /*
     * Upgrade-path repair for installations created before the project-wide
     * utf8mb4_unicode_ci normalization. Phase 12 joins research_news.reviewed_by
     * to users.id; mixed utf8mb4_general_ci / utf8mb4_unicode_ci columns can
     * otherwise trigger MySQL error 1267 even when the review queue is empty.
     */
    if($tableExists('research_news')){
        $pdo->prepare("ALTER TABLE research_news CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")->execute();
    }
};
