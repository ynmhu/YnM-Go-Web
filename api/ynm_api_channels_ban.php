<?php
// api/ynm_api_channels_ban.php - Channel Bans API kezelés (Go backend adapter)

$currentUser = $_SESSION['username'] ?? 'unknown';
$currentRole = $_SESSION['role'] ?? 'user';

function canModifyChannelBan($currentRole) {
    $roleHierarchy = ['owner' => 5, 'admin' => 4, 'mod' => 3, 'vip' => 2, 'user' => 1];
    $currentLevel = $roleHierarchy[strtolower($currentRole)] ?? 0;

    // MOD+ vehet le bant
    return $currentLevel >= 3;
}

try {
    switch ($action) {

        // ✅ Aktív banok listázása (összes csatorna)
        case 'channels_bans':
            $headers = [
                'X-Username: ' . $currentUser,
                'X-Role: ' . $currentRole
            ];

            $response = callBotAPI('GET', '/channels/bans', null, $headers);

            if ($response === null) {
                throw new Exception('Bot API is not responding');
            }

            if (!($response['success'] ?? false)) {
                throw new Exception($response['error'] ?? 'Failed to fetch channel bans');
            }

            jsonResponse([
                'success' => true,
                'bans' => $response['bans'] ?? [],
                'can_edit' => canModifyChannelBan($currentRole),
                'total' => $response['total'] ?? count($response['bans'] ?? []),
                'user_role' => $currentRole
            ]);
            break;

        // ✅ Ban levétele (unban)
        case 'channels_ban_remove':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }

            $channel = trim($input['channel'] ?? $_POST['channel'] ?? '');
            $mask = trim($input['mask'] ?? $_POST['mask'] ?? '');

            if (empty($channel) || empty($mask)) {
                jsonResponse(['success' => false, 'error' => 'Channel and mask are required'], 400);
            }

            // 1. Jogosultság ellenőrzése
            if (!canModifyChannelBan($currentRole)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'Only Mod/Admin/Owner can remove channel bans'
                ], 403);
            }

            // 2. Go backend API hívása
            $headers = [
                'X-Username: ' . $currentUser,
                'X-Role: ' . $currentRole,
                'Content-Type: application/json'
            ];

            $response = callBotAPI('POST', '/channels/ban-remove', [
                'channel' => $channel,
                'mask' => $mask
            ], $headers);

            if ($response === null) {
                throw new Exception('Bot API is not responding');
            }

            if (!($response['success'] ?? false)) {
                throw new Exception($response['error'] ?? $response['message'] ?? 'Failed to remove ban');
            }

            // 3. Audit log
            logActivity('🚫', "Ban removed: $mask from $channel by $currentUser");

            jsonResponse([
                'success' => true,
                'message' => $response['message'] ?? 'Ban removed successfully',
                'channel' => $response['channel'] ?? $channel,
                'mask' => $response['mask'] ?? $mask,
                'bot_action' => $response['bot_action'] ?? null
            ]);
            break;

        default:
            jsonResponse(['success' => false, 'error' => 'Unknown channels_ban action'], 400);
    }

} catch (Exception $e) {
    error_log("Channel Bans API error: " . $e->getMessage());
    jsonResponse(['success' => false, 'error' => 'API error: ' . $e->getMessage()], 500);
}
?>
