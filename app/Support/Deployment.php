<?php
declare(strict_types=1);

namespace App\Support;

/** Version applicative et jeton de déploiement pour invalider les caches clients. */
final class Deployment
{
    public static function version(): string
    {
        $version = trim((string) @file_get_contents(BASE_PATH . '/version.txt'));
        return $version !== '' ? $version : 'inconnue';
    }

    public static function token(): string
    {
        $file = STORAGE_PATH . '/deployment-version.txt';
        $token = is_file($file) ? trim((string) @file_get_contents($file)) : '';
        return $token !== '' ? $token : 'initial';
    }

    public static function bump(): string
    {
        $token = date('YmdHis') . '-' . bin2hex(random_bytes(3));
        $directory = dirname(STORAGE_PATH . '/deployment-version.txt');
        if (!is_dir($directory) && !@mkdir($directory, 0775, true)) {
            throw new \RuntimeException('Impossible de créer le dossier de déploiement.');
        }
        if (@file_put_contents($directory . '/deployment-version.txt', $token, LOCK_EX) === false) {
            throw new \RuntimeException('Impossible d’enregistrer la version de déploiement.');
        }
        return $token;
    }

    /** @return array{success:bool, output:string, exit_code:int} */
    public static function pull(): array
    {
        $git = is_executable('/usr/bin/git') ? '/usr/bin/git' : 'git';
        if (!function_exists('proc_open')) {
            return ['success' => false, 'output' => 'L’exécution de commandes est désactivée sur cet hébergement.', 'exit_code' => 1];
        }
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $environment = [
            'GIT_TERMINAL_PROMPT' => '0',
            'LC_ALL' => 'C',
            'PATH' => (string) (getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin'),
        ];
        foreach (['HOME', 'SSH_AUTH_SOCK'] as $key) {
            $value = getenv($key);
            if ($value !== false) {
                $environment[$key] = $value;
            }
        }
        try {
            $process = proc_open(
                [$git, '-C', BASE_PATH, 'pull', '--ff-only', 'origin', 'main'],
                $descriptors,
                $pipes,
                BASE_PATH,
                $environment
            );
        } catch (\Throwable $exception) {
            return [
                'success' => false,
                'output' => 'Impossible de lancer Git : ' . $exception->getMessage(),
                'exit_code' => 1,
            ];
        }
        if (!is_resource($process)) {
            return ['success' => false, 'output' => 'Impossible de lancer Git.', 'exit_code' => 1];
        }
        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        $output = trim($stdout . ($stdout !== '' && $stderr !== '' ? "\n" : '') . $stderr);

        $logFile = BASE_PATH . '/kanban-deploy.log';
        $line = '[' . date('Y-m-d H:i:s') . "] Git pull depuis l'administration (code $exitCode)\n";
        @file_put_contents(
            $logFile,
            $line . ($output !== '' ? $output : 'Aucune sortie de Git.') . "\n\n",
            FILE_APPEND | LOCK_EX
        );

        return [
            'success' => $exitCode === 0,
            'output' => $output !== '' ? $output : 'Aucune sortie de Git.',
            'exit_code' => $exitCode,
        ];
    }
}
