<?php
/**
 * Messaging System (messages.php)
 */
require_once 'db.php';
requireAlumniLogin();

$conn   = getConnection();
$myId   = (int)$_SESSION['alumni_id'];
$unread = getUnreadCount($myId);

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to  = (int)($_POST['to'] ?? 0);
    $msg = trim($_POST['message'] ?? '');
    if ($to && $msg) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id,receiver_id,message) VALUES (?,?,?)");
        $stmt->bind_param("iis", $myId, $to, $msg);
        $stmt->execute();
        header("Location: messages.php?to=$to"); exit();
    }
}

$toId = (int)($_GET['to'] ?? 0);

// Conversation list (unique partners)
$conversations = $conn->query("
    SELECT DISTINCT
        CASE WHEN m.sender_id=$myId THEN m.receiver_id ELSE m.sender_id END AS partner_id,
        a.name AS partner_name, a.department, a.job_title,
        (SELECT COUNT(*) FROM messages s WHERE s.receiver_id=$myId AND s.sender_id=a.id AND s.is_read=0) AS unread_from
    FROM messages m
    JOIN alumni a ON a.id = CASE WHEN m.sender_id=$myId THEN m.receiver_id ELSE m.sender_id END
    WHERE m.sender_id=$myId OR m.receiver_id=$myId
    ORDER BY a.name ASC
");

// Recipient info (new conversation or existing)
$toAlumni = null;
if ($toId && $toId !== $myId) {
    $r = $conn->query("SELECT id,name,department,job_title FROM alumni WHERE id=$toId AND status='approved'");
    $toAlumni = $r ? $r->fetch_assoc() : null;
}

// Chat thread
$thread = [];
if ($toId) {
    $conn->query("UPDATE messages SET is_read=1 WHERE sender_id=$toId AND receiver_id=$myId");
    $stmt = $conn->prepare("SELECT m.*,a.name AS sender_name FROM messages m JOIN alumni a ON m.sender_id=a.id WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?) ORDER BY m.created_at ASC");
    $stmt->bind_param("iiii", $myId, $toId, $toId, $myId);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $thread[] = $row;
}

// All alumni for new conversation
$allAlumni = $conn->query("SELECT id,name FROM alumni WHERE status='approved' AND id!=$myId ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Messages – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
  <style>
    .messages-layout{display:grid;grid-template-columns:260px 1fr;gap:1.5rem;min-height:500px;}
    .conv-list{background:#fff;border-radius:var(--radius-lg);border:1px solid var(--gray-200);overflow:hidden;}
    .conv-item{padding:.8rem 1rem;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;gap:.75rem;transition:background .15s;}
    .conv-item:hover,.conv-item.active{background:rgba(200,151,58,.08);}
    .conv-item.active{border-left:3px solid var(--gold);}
    .chat-area{background:#fff;border-radius:var(--radius-lg);border:1px solid var(--gray-200);display:flex;flex-direction:column;}
    .chat-header{padding:1rem 1.5rem;border-bottom:1px solid var(--gray-200);display:flex;align-items:center;gap:.75rem;background:var(--gray-100);border-radius:var(--radius-lg) var(--radius-lg) 0 0;}
    .chat-msgs{flex:1;padding:1.5rem;overflow-y:auto;max-height:400px;display:flex;flex-direction:column;gap:.5rem;}
    .chat-input{padding:1rem 1.5rem;border-top:1px solid var(--gray-200);display:flex;gap:.75rem;}
    .chat-input input{flex:1;}
    .msg-meta{font-size:.72rem;color:var(--gray-400);margin-top:2px;}
    @media(max-width:700px){.messages-layout{grid-template-columns:1fr;}}
  </style>
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="navbar-brand">🎓 Alumni<span>Portal</span></a>
  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="profile.php">Profile</a></li>
    <li><a href="directory.php">Directory</a></li>
    <li><a href="events.php">Events</a></li>
    <li><a href="jobs.php">Jobs</a></li>
    <li><a href="messages.php" class="active">Messages <?php if($unread>0):?><span class="nav-badge"><?=$unread?></span><?php endif;?></a></li>
    <li><a href="logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <div class="page-header" style="flex-wrap:wrap;gap:1rem;">
    <h1 class="page-title">Messages</h1>
    <select class="form-control" style="width:230px;" onchange="if(this.value)window.location='messages.php?to='+this.value">
      <option value="">+ Start New Conversation</option>
      <?php while($a=$allAlumni->fetch_assoc()): ?><option value="<?=$a['id']?>"><?= htmlspecialchars($a['name']) ?></option><?php endwhile; ?>
    </select>
  </div>

  <div class="messages-layout">
    <!-- Conversation list -->
    <div class="conv-list">
      <div style="padding:.75rem 1rem;background:var(--navy);color:rgba(255,255,255,.7);font-size:.78rem;text-transform:uppercase;letter-spacing:.05em;">Conversations</div>
      <?php
      $hasConvs = false;
      if ($conversations) { $conversations->data_seek(0);
        while ($c = $conversations->fetch_assoc()):
          $hasConvs = true; $isActive = $toId == $c['partner_id'];
      ?>
        <a href="messages.php?to=<?=$c['partner_id']?>" style="text-decoration:none;color:inherit;">
          <div class="conv-item <?=$isActive?'active':''?>">
            <div class="profile-avatar profile-avatar-sm" style="flex-shrink:0;"><?= getInitials($c['partner_name']) ?></div>
            <div style="flex:1;min-width:0;">
              <p style="font-weight:600;font-size:.875rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($c['partner_name']) ?></p>
              <p class="small text-muted"><?= htmlspecialchars($c['department']??'') ?></p>
            </div>
            <?php if ($c['unread_from']>0): ?><span class="nav-badge"><?=$c['unread_from']?></span><?php endif; ?>
          </div>
        </a>
      <?php endwhile; } ?>
      <?php if (!$hasConvs): ?><p class="small text-muted" style="padding:1.5rem;text-align:center;">No conversations yet.</p><?php endif; ?>
    </div>

    <!-- Chat area -->
    <div class="chat-area">
      <?php if ($toId && $toAlumni !== null): ?>
        <div class="chat-header">
          <div class="profile-avatar profile-avatar-sm"><?= getInitials($toAlumni['name']) ?></div>
          <div><strong><?= htmlspecialchars($toAlumni['name']) ?></strong><?php if($toAlumni['job_title']):?><p class="small text-muted"><?= htmlspecialchars($toAlumni['job_title']) ?></p><?php endif;?></div>
        </div>
        <div class="chat-msgs" id="chatMsgs">
          <?php if (empty($thread)): ?>
            <p class="text-center text-muted small" style="margin-top:2rem;">No messages yet. Say hello! 👋</p>
          <?php else: foreach($thread as $msg): $mine = $msg['sender_id']==$myId; ?>
            <div style="display:flex;flex-direction:column;align-items:<?=$mine?'flex-end':'flex-start'?>;">
              <div class="message-bubble <?=$mine?'sent':'received'?>"><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
              <span class="msg-meta"><?= date('M d, g:i A', strtotime($msg['created_at'])) ?></span>
            </div>
          <?php endforeach; endif; ?>
        </div>
        <form method="POST" class="chat-input">
          <input type="hidden" name="to" value="<?=$toId?>">
          <input type="text" name="message" class="form-control" placeholder="Type a message…" required autocomplete="off">
          <button type="submit" class="btn btn-primary">Send</button>
        </form>
      <?php else: ?>
        <div style="flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;padding:3rem;text-align:center;">
          <div style="font-size:3rem;margin-bottom:1rem;">💬</div>
          <h3 style="color:var(--gray-400);font-size:1rem;">Select a conversation or start a new one</h3>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span>. All rights reserved.</p></footer>
<script>const c=document.getElementById('chatMsgs');if(c)c.scrollTop=c.scrollHeight;</script>
</body>
</html>
<?php $conn->close(); ?>
