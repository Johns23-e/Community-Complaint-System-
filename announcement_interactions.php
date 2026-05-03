<?php
header('Content-Type: application/json');
include 'includes/db_connect.php';
include 'includes/functions.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_comments':
            $announcement_id = (int)($_POST['announcement_id'] ?? 0);
            if (!$announcement_id) {
                throw new Exception('Invalid announcement ID');
            }

            $stmt = $pdo->prepare("
                SELECT id, commenter_name, comment_text, is_anonymous, created_at
                FROM announcement_comments
                WHERE announcement_id = ?
                ORDER BY created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$announcement_id]);
            $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Format comments
            foreach ($comments as &$comment) {
                $comment['display_name'] = $comment['is_anonymous'] ? 'Anonymous' : htmlspecialchars($comment['commenter_name']);
                $comment['formatted_time'] = formatDate($comment['created_at'], 'M j, Y g:i A');
                $comment['comment_text'] = nl2br(htmlspecialchars($comment['comment_text']));
            }

            echo json_encode(['success' => true, 'comments' => $comments]);
            break;

        case 'add_comment':
            $announcement_id = (int)($_POST['announcement_id'] ?? 0);
            $comment_text = trim($_POST['comment_text'] ?? '');
            $commenter_name = trim($_POST['commenter_name'] ?? '');
            $commenter_email = trim($_POST['commenter_email'] ?? '');
            $is_anonymous = !empty($_POST['is_anonymous']);

            if (!$announcement_id || empty($comment_text)) {
                throw new Exception('Missing required fields');
            }

            if (!$is_anonymous && empty($commenter_name)) {
                throw new Exception('Name is required for non-anonymous comments');
            }

            $stmt = $pdo->prepare("
                INSERT INTO announcement_comments (announcement_id, commenter_name, commenter_email, comment_text, is_anonymous)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$announcement_id, $commenter_name, $commenter_email, $comment_text, $is_anonymous]);

            echo json_encode(['success' => true, 'message' => 'Comment added successfully']);
            break;

        case 'get_reactions':
            $announcement_id = (int)($_POST['announcement_id'] ?? 0);
            if (!$announcement_id) {
                throw new Exception('Invalid announcement ID');
            }

            $stmt = $pdo->prepare("
                SELECT reaction_type, COUNT(*) as count
                FROM announcement_reactions
                WHERE announcement_id = ?
                GROUP BY reaction_type
            ");
            $stmt->execute([$announcement_id]);
            $reactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $reaction_counts = ['like' => 0, 'heart' => 0, 'wow' => 0];
            foreach ($reactions as $reaction) {
                $reaction_counts[$reaction['reaction_type']] = (int)$reaction['count'];
            }

            // Check user's reactions
            $user_ip = $_SERVER['REMOTE_ADDR'];
            $stmt = $pdo->prepare("
                SELECT reaction_type
                FROM announcement_reactions
                WHERE announcement_id = ? AND user_ip = ?
            ");
            $stmt->execute([$announcement_id, $user_ip]);
            $user_reactions = $stmt->fetchAll(PDO::FETCH_COLUMN);

            echo json_encode([
                'success' => true,
                'reactions' => $reaction_counts,
                'user_reactions' => $user_reactions
            ]);
            break;

        case 'toggle_reaction':
            $announcement_id = (int)($_POST['announcement_id'] ?? 0);
            $reaction_type = $_POST['reaction_type'] ?? '';
            $user_ip = $_SERVER['REMOTE_ADDR'];

            if (!$announcement_id || !in_array($reaction_type, ['like', 'heart', 'wow'])) {
                throw new Exception('Invalid parameters');
            }

            // Check if reaction already exists
            $stmt = $pdo->prepare("
                SELECT id FROM announcement_reactions
                WHERE announcement_id = ? AND reaction_type = ? AND user_ip = ?
            ");
            $stmt->execute([$announcement_id, $reaction_type, $user_ip]);
            $existing = $stmt->fetch();

            if ($existing) {
                // Remove reaction
                $stmt = $pdo->prepare("
                    DELETE FROM announcement_reactions
                    WHERE announcement_id = ? AND reaction_type = ? AND user_ip = ?
                ");
                $stmt->execute([$announcement_id, $reaction_type, $user_ip]);
                $action_taken = 'removed';
            } else {
                // Add reaction
                $stmt = $pdo->prepare("
                    INSERT INTO announcement_reactions (announcement_id, reaction_type, user_ip)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$announcement_id, $reaction_type, $user_ip]);
                $action_taken = 'added';
            }

            echo json_encode(['success' => true, 'action' => $action_taken]);
            break;

        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
