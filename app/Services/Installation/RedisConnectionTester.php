<?php

namespace App\Services\Installation;

use Throwable;

class RedisConnectionTester
{
    /**
     * @param  array{host: string, port: int|string, password: ?string, database: int|string}  $config
     * @return array{success: bool, message: string}
     */
    public function test(array $config): array
    {
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (int) ($config['port'] ?? 6379);
        $password = $config['password'] ?? null;
        $database = (int) ($config['database'] ?? 0);

        if (! extension_loaded('redis')) {
            return [
                'success' => false,
                'message' => 'PHP Redis extension (phpredis) is not installed on this server. Keep Redis disabled to use the database driver.',
            ];
        }

        if (extension_loaded('redis')) {
            try {
                $redis = new \Redis();
                if (! @$redis->connect($host, $port, 3.0)) {
                    return ['success' => false, 'message' => "Could not connect to Redis at {$host}:{$port}."];
                }
                if ($password !== null && $password !== '') {
                    if (! @$redis->auth($password)) {
                        return ['success' => false, 'message' => 'Redis authentication failed.'];
                    }
                }
                if ($database > 0 && ! @$redis->select($database)) {
                    return ['success' => false, 'message' => "Could not select Redis database {$database}."];
                }
                $pong = $redis->ping();
                $redis->close();

                return [
                    'success' => $pong === true || strtoupper((string) $pong) === 'PONG' || str_contains((string) $pong, 'PONG'),
                    'message' => "Connected to Redis at {$host}:{$port} (DB {$database}).",
                ];
            } catch (Throwable $e) {
                return ['success' => false, 'message' => 'Redis connection failed: ' . $e->getMessage()];
            }
        }

        // Fallback TCP socket probe + PING when phpredis extension is not installed
        try {
            $errno = 0;
            $errstr = '';
            $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 3);
            if (! $socket) {
                return ['success' => false, 'message' => "Could not reach Redis at {$host}:{$port} ({$errstr})."];
            }

            if ($password !== null && $password !== '') {
                fwrite($socket, "AUTH {$password}\r\n");
                $authResponse = (string) fgets($socket);
                if (! str_starts_with($authResponse, '+OK')) {
                    fclose($socket);
                    return ['success' => false, 'message' => 'Redis authentication failed.'];
                }
            }

            fwrite($socket, "PING\r\n");
            $response = (string) fgets($socket);
            fclose($socket);

            if (str_starts_with($response, '+PONG')) {
                return ['success' => true, 'message' => "Connected to Redis at {$host}:{$port}."];
            }

            return ['success' => false, 'message' => 'Unexpected Redis response: ' . trim($response)];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Redis connection failed: ' . $e->getMessage()];
        }
    }
}
