<?php

namespace App\Core;

class RateLimiter {
    private static function getKey(string $action, string $identifier): string {
        return "rl_{$action}_" . md5($identifier);
    }
    
    public static function check(string $action, string $identifier, int $maxAttempts, int $decaySeconds): bool {
        $key = self::getKey($action, $identifier);
        
        $cacheDir = dirname(__DIR__, 2) . '/storage/cache/';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $cacheFile = $cacheDir . $key . '.json';
        
        $fp = fopen($cacheFile, 'c+');
        if (!$fp) {
            return true; // Fail open se não puder abrir
        }
        
        // Lock exclusivo de arquivo para atomicidade
        flock($fp, LOCK_EX);
        
        // Limpar o cache de estado para obter o tamanho real do arquivo
        clearstatcache(true, $cacheFile);
        $size = filesize($cacheFile);
        $content = $size > 0 ? fread($fp, $size) : '';
        $data = json_decode($content, true);
        
        $allowed = true;
        if ($data && $data['expires'] > time()) {
            if ($data['attempts'] >= $maxAttempts) {
                $allowed = false; // Rate limited
            } else {
                $data['attempts']++;
            }
        } else {
            $data = ['attempts' => 1, 'expires' => time() + $decaySeconds];
        }
        
        if ($allowed) {
            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, json_encode($data));
            fflush($fp); // Forçar gravação em disco antes do unlock
        }
        
        flock($fp, LOCK_UN);
        fclose($fp);
        
        return $allowed;
    }
}
