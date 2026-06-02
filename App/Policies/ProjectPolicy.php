<?php
namespace App\Policies;

class ProjectPolicy {
    public static function canView($user, $project) {
        if ($user['role'] === 'admin') return true;
        if ($user['role'] === 'professor') {
            return $project['advisorId'] == $user['id'] || (isset($project['coordinatorId']) && $project['coordinatorId'] == $user['id']);
        }
        $isOwner = $project['studentId'] == $user['id'];
        $isMember = false;
        if (isset($project['memberIds']) && $project['memberIds']) {
            $members = explode(',', $project['memberIds']);
            $isMember = in_array($user['id'], $members);
        }
        return $isOwner || $isMember;
    }

    public static function canEdit($user, $project) {
        if ($user['role'] === 'admin') return true;
        
        // Bloquear edição de projetos arquivados para não-admin
        if (!empty($project['archived'])) return false;
        
        if ($user['role'] === 'professor') {
            return $project['advisorId'] == $user['id'] || (isset($project['coordinatorId']) && $project['coordinatorId'] == $user['id']);
        }
        $isOwner = $project['studentId'] == $user['id'];
        $isMember = false;
        if (isset($project['memberIds']) && $project['memberIds']) {
            $members = explode(',', $project['memberIds']);
            $isMember = in_array($user['id'], $members);
        }
        return $isOwner || $isMember;
    }

    public static function canDelete($user, $project) {
        return $user['role'] === 'admin';
    }
}
