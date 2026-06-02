<?php
namespace App\Policies;

use App\Models\Project;

class TaskPolicy {
    public static function canManage($user, $projectId) {
        if ($user['role'] === 'admin') return true;
        
        $projectModel = new Project();
        $project = $projectModel->getById($projectId);
        
        if (!$project) return false;

        if ($user['role'] === 'professor') {
            return $project['advisorId'] == $user['id'];
        }
        
        $isOwner = $project['studentId'] == $user['id'];
        $isMember = false;
        if (isset($project['memberIds']) && $project['memberIds']) {
            $members = explode(',', $project['memberIds']);
            $isMember = in_array($user['id'], $members);
        }
        return $isOwner || $isMember;
    }
}
