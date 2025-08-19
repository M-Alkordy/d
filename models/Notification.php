<?php
require __DIR__ . '/../vendor/autoload.php';
class Notification
{
    private static $table_name = 'notifications';
    private static $credentialsPath = __DIR__ . '/../admin/firebase_service_account.json';
    private static $projectId = 'tikmool-c8ae4';

    public static function insertNotification($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
        if ($data['to'] == 'users') {
            $usersCollection = $connection->selectCollection('users');

            $users = $usersCollection->find();

            foreach ($users as $user) {
                if (isset($user['firebaseToken']) && isset($user['language'])) {
                    $to = $user['firebaseToken'];

                    $title = ($user['language'] == 'AR') ? $data['title']['AR'] : $data['title']['EN'];
                    $body = ($user['language'] == 'AR') ? $data['message']['AR'] : $data['message']['EN'];

                    Notification::sendNotification($to, $data['title']['AR'], $data['message']['AR'], $data['title']['EN'], $data['message']['EN'], $user['language']);
                }
            }
        }

    }


    public static function getNotificationByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $options = [];
        if ($start !== null && $length !== null) {
            $options['skip'] = (int) $start;
            $options['limit'] = (int) $length;
        }
        if ($columnName !== null && $columnSortOrder !== null) {
            $sortOrder = ($columnSortOrder === 'desc') ? -1 : 1;
            $options['sort'] = [$columnName => $sortOrder];
        }
        $cursor = $collection->find($condition, $options);
        return $cursor->toArray();
    }

    // delete brand
    public static function deleteNotification($connection, $condition, $BrandId)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);
            $collection->deleteOne($condition);
        } catch (Exception $e) {
            error_log('Error deleting brand: ' . $e->getMessage());
            throw $e;
        }
    }

    public static function markAllAsRead($connection, $userId)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);

            $updateResult = $collection->updateMany(
                ['read_by' => ['$ne' => $userId]],
                ['$addToSet' => ['read_by' => $userId]]
            );

            return $updateResult->getModifiedCount() > 0;
        } catch (Exception $e) {
            error_log("Error marking notifications as read: " . $e->getMessage());
            return false;
        }
    }


    private static function base64UrlEncode($data)
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    private static function getAuthToken()
    {
        $credentials = json_decode(file_get_contents(self::$credentialsPath), true);

        $jwtHeader = self::base64UrlEncode(json_encode(["alg" => "RS256", "typ" => "JWT"]));
        $now = time();
        $jwtClaimSet = self::base64UrlEncode(json_encode([
            "iss" => $credentials['client_email'],
            "scope" => "https://www.googleapis.com/auth/firebase.messaging",
            "aud" => "https://oauth2.googleapis.com/token",
            "exp" => $now + 3600,
            "iat" => $now
        ]));

        $signatureInput = $jwtHeader . "." . $jwtClaimSet;
        openssl_sign($signatureInput, $signature, $credentials['private_key'], "sha256WithRSAEncryption");
        $jwtSignature = self::base64UrlEncode($signature);

        $jwt = $jwtHeader . "." . $jwtClaimSet . "." . $jwtSignature;

        $response = file_get_contents("https://oauth2.googleapis.com/token", false, stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => 'Content-type: application/x-www-form-urlencoded',
                'content' => http_build_query([
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt
                ])
            ]
        ]));

        $responseData = json_decode($response, true);
        return $responseData['access_token'] ?? null;
    }

    public static function sendNotification($to, $title_ar, $body_ar, $title_en, $body_en, $language = 'en')
    {
        $authToken = self::getAuthToken();
        if (!$authToken) {
            return "Failed to obtain auth token";
        }

        $url = "https://fcm.googleapis.com/v1/projects/" . self::$projectId . "/messages:send";

        // Set title and body based on the selected language
        $title = ($language == 'AR') ? $title_ar : $title_en;
        $body = ($language == 'AR') ? $body_ar : $body_en;

        $data = [
            'message' => [
                'token' => $to,
                'data' => [
                    'click_action' => "FLUTTER_NOTIFICATION_CLICK",
                ],
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'android' => [
                    'priority' => "high",
                ],
                'apns' => [
                    'headers' => [
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'content-available' => 1,
                            'badge' => 5,
                            'priority' => "high",
                        ]
                    ]
                ]
            ]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $authToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $result = curl_exec($ch);
        if ($result === FALSE) {
            return 'Error: ' . curl_error($ch);
        }

        curl_close($ch);
        return $result;
    }


}
