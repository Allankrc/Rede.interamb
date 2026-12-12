<?php
declare(strict_types=1);

class SupabaseClient {
    private static function request(string $method, string $endpoint, ?array $body = null, ?string $jwt = null, ?string $rawBinary = null, ?string $contentType = 'application/json'): array {
        $ch = curl_init(SUPABASE_URL . $endpoint);
        $headers = [
            'apikey: ' . SUPABASE_ANON_KEY,
            'Authorization: Bearer ' . ($jwt ?? SUPABASE_ANON_KEY),
        ];

        if ($contentType) {
            $headers[] = 'Content-Type: ' . $contentType;
        }
        if ($method === 'POST' && str_starts_with($endpoint, '/rest/v1/')) {
            $headers[] = 'Prefer: return=representation';
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
        ]);

        if ($rawBinary !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBinary);
        } elseif ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status' => $status,
            'data' => json_decode((string)$response, true) ?? []
        ];
    }

    public static function signUp(string $email, string $password, string $username): array {
        $auth = self::request('POST', '/auth/v1/signup', ['email' => $email, 'password' => $password]);
        if ($auth['status'] >= 200 && $auth['status'] < 300 && !empty($auth['data']['user']['id'])) {
            $token = $auth['data']['access_token'] ?? null;
            if ($token) {
                self::request('POST', '/rest/v1/profiles', [
                    'id' => $auth['data']['user']['id'],
                    'username' => $username
                ], $token);
            }
        }
        return $auth;
    }

    public static function signIn(string $email, string $password): array {
        return self::request('POST', '/auth/v1/token?grant_type=password', [
            'email' => $email,
            'password' => $password
        ]);
    }

    public static function getTrees(?string $city = null): array {
        $query = '/rest/v1/trees?select=*,profiles(username)&order=created_at.desc';
        if ($city && in_array($city, ALLOWED_CITIES, true)) {
            $query .= '&city=eq.' . rawurlencode($city);
        }
        $res = self::request('GET', $query);
        return is_array($res['data']) ? $res['data'] : [];
    }

    public static function uploadPhoto(string $jwt, string $userId, string $tmpFile, string $mimeType): ?string {
        $ext = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null
        };
        if (!$ext) return null;

        $path = $userId . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
        $binary = file_get_contents($tmpFile);
        $res = self::request('POST', '/storage/v1/object/tree-photos/' . $path, null, $jwt, $binary, $mimeType);

        if ($res['status'] >= 200 && $res['status'] < 300) {
            return SUPABASE_URL . '/storage/v1/object/public/tree-photos/' . $path;
        }
        return null;
    }

    public static function createTree(string $jwt, array $payload): array {
        return self::request('POST', '/rest/v1/trees', $payload, $jwt);
    }

    public static function updateTree(string $jwt, string $treeId, array $payload): array {
        return self::request('PATCH', '/rest/v1/trees?id=eq.' . rawurlencode($treeId), $payload, $jwt);
    }

    public static function deleteTree(string $jwt, string $treeId): array {
        return self::request('DELETE', '/rest/v1/trees?id=eq.' . rawurlencode($treeId), null, $jwt);
    }
}
