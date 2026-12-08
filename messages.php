<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$u = user();

$me = (int)$u['id'];
$notice = '';
$error = '';
$with = max(0, (int)($_GET['with'] ?? 0));
$term = trim((string)($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipient = max(0, (int)($_POST['recipient_id'] ?? 0));
    $body = trim((string)($_POST['body'] ?? ''));
    if ($recipient === 0 || $recipient === $me) {
        $error = 'Choose a valid person to message.';
    } elseif ($body === '' || mb_strlen($body) > 2000) {
        $error = 'Your message must be between 1 and 2,000 characters.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE id = ?');
        $check->execute([$recipient]);
        if (!$check->fetchColumn()) {
            $error = 'That user could not be found.';
        } else {
            $send = $pdo->prepare('INSERT INTO messages (sender_id, recipient_id, body) VALUES (?, ?, ?)');
            $send->execute([$me, $recipient, $body]);
            header('Location: messages.php?with=' . $recipient);
            exit;
        }
    }
    $with = $recipient;
}

$conversation = null;
$thread = [];
if ($with > 0 && $with !== $me) {
    $person = $pdo->prepare('SELECT id,name,email FROM users WHERE id = ?');
    $person->execute([$with]);
    $conversation = $person->fetch();
    if ($conversation) {
        $mark = $pdo->prepare('UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND recipient_id = ? AND read_at IS NULL');
        $mark->execute([$with, $me]);
        $get = $pdo->prepare('SELECT id,sender_id,recipient_id,body,created_at FROM messages
            WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
            ORDER BY id DESC LIMIT 100');
        $get->execute([$me, $with, $with, $me]);
        $thread = array_reverse($get->fetchAll());
    }
}

$list = $pdo->prepare("SELECT u.id,u.name,u.email,
    (SELECT m2.body FROM messages m2
      WHERE (m2.sender_id = ? AND m2.recipient_id = u.id)
         OR (m2.sender_id = u.id AND m2.recipient_id = ?)
      ORDER BY m2.id DESC LIMIT 1) AS last_body,
    (SELECT m3.created_at FROM messages m3
      WHERE (m3.sender_id = ? AND m3.recipient_id = u.id)
         OR (m3.sender_id = u.id AND m3.recipient_id = ?)
      ORDER BY m3.id DESC LIMIT 1) AS last_at,
    (SELECT COUNT(*) FROM messages m4
      WHERE m4.sender_id = u.id AND m4.recipient_id = ? AND m4.read_at IS NULL) AS unread
    FROM users u
    WHERE u.id <> ?
      AND EXISTS (SELECT 1 FROM messages m
        WHERE (m.sender_id = ? AND m.recipient_id = u.id)
           OR (m.sender_id = u.id AND m.recipient_id = ?))
    ORDER BY last_at DESC");
$list->execute([$me,$me,$me,$me,$me,$me,$me,$me]);
$conversations = $list->fetchAll();

$people = [];
if ($term !== '') {
    $find = $pdo->prepare('SELECT id,name,email FROM users WHERE id <> ? AND (name LIKE ? OR email LIKE ?) ORDER BY name LIMIT 20');
    $find->execute([$me, '%' . $term . '%', '%' . $term . '%']);
    $people = $find->fetchAll();
}

$active = 'messages';
$title = 'Messages';
require 'includes/header.php';
?>
<div class="messages-page">
  <div class="messages-heading"><div><h1>Messages</h1><p>Private conversations with the TraPic community.</p></div></div>
  <?php if ($error !== ''): ?><div class="err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <div class="messages-layout">
    <section class="card messages-sidebar">
      <h3>Find people</h3>
      <form method="get" action="messages.php" class="message-search">
        <input type="search" name="q" value="<?= e($term) ?>" placeholder="Search name or email">
        <button class="btn sm" type="submit">Search</button>
      </form>
      <?php if ($term !== ''): ?>
        <h4>Search results</h4>
        <?php foreach ($people as $person): ?>
          <a class="conversation-link" href="messages.php?with=<?= (int)$person['id'] ?>">
            <?= avatar($person['name']) ?><span><b><?= e($person['name']) ?></b><small><?= e($person['email']) ?></small></span>
          </a>
        <?php endforeach; ?>
        <?php if (!$people): ?><p class="muted">No matching users found.</p><?php endif; ?>
      <?php endif; ?>
      <h3>Recent conversations</h3>
      <?php foreach ($conversations as $item): ?>
        <a class="conversation-link <?= $with === (int)$item['id'] ? 'selected' : '' ?>" href="messages.php?with=<?= (int)$item['id'] ?>">
          <?= avatar($item['name']) ?><span><b><?= e($item['name']) ?></b><small><?= e($item['last_body'] ?? '') ?></small></span>
          <?php if ((int)$item['unread'] > 0): ?><i class="unread-count"><?= (int)$item['unread'] ?></i><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <?php if (!$conversations): ?><p class="muted">No conversations yet. Search for a user above to start one.</p><?php endif; ?>
    </section>
    <section class="card message-thread">
      <?php if ($conversation): ?>
        <div class="thread-title"><?= avatar($conversation['name']) ?><div><b><?= e($conversation['name']) ?></b><small><?= e($conversation['email']) ?></small></div></div>
        <div class="thread-messages">
          <?php foreach ($thread as $message): ?>
            <div class="message-bubble <?= (int)$message['sender_id'] === $me ? 'mine' : 'theirs' ?>">
              <p><?= nl2br(e($message['body'])) ?></p><small><?= date('M j, g:i A', strtotime($message['created_at'])) ?></small>
            </div>
          <?php endforeach; ?>
          <?php if (!$thread): ?><p class="muted thread-empty">Say hello and start the conversation.</p><?php endif; ?>
        </div>
        <form method="post" class="message-compose">
          <input type="hidden" name="recipient_id" value="<?= (int)$conversation['id'] ?>">
          <textarea name="body" rows="2" maxlength="2000" placeholder="Write a message..." required></textarea>
          <button class="btn" type="submit" name="send_message" value="1">Send</button>
        </form>
      <?php else: ?>
        <div class="thread-empty"><div style="font-size:42px">💬</div><h2>Your messages</h2><p class="muted">Choose a conversation or search for someone to start chatting.</p></div>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
