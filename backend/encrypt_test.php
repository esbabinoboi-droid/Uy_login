<?php

require_once __DIR__ . '/db.php';

header('Content-Type: text/html; charset=utf-8');

$testPasswords = ['myrealpassword', 'esrah123456789', 'Hello@2024', 'test1234'];
?><!DOCTYPE html>
<html>

<head>
  <meta charset="UTF-8">
  <title>Encryption Test</title>
  <style>
    body {
      font-family: monospace;
      padding: 30px;
      background: #0f172a;
      color: #e2e8f0;
    }

    h1 {
      color: #7c3aed;
      margin-bottom: 24px;
    }

    .card {
      background: #1e293b;
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 16px;
      border-left: 4px solid #7c3aed;
    }

    .label {
      color: #94a3b8;
      font-size: .8rem;
      text-transform: uppercase;
      letter-spacing: .05em;
      margin-bottom: 4px;
    }

    .value {
      font-size: .95rem;
      word-break: break-all;
    }

    .plain {
      color: #10b981;
    }

    .enc {
      color: #f59e0b;
    }

    .decrypt {
      color: #38bdf8;
    }

    .match {
      color: #10b981;
      font-weight: bold;
    }

    .fail {
      color: #ef4444;
      font-weight: bold;
    }

    .divider {
      border: none;
      border-top: 1px solid #334155;
      margin: 20px 0;
    }

    .db-section {
      background: #1e293b;
      border-radius: 10px;
      padding: 20px;
      margin-top: 24px;
      border-left: 4px solid #1a56db;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
    }

    th {
      background: #334155;
      padding: 10px 14px;
      text-align: left;
      font-size: .78rem;
      color: #94a3b8;
      text-transform: uppercase;
    }

    td {
      padding: 10px 14px;
      border-bottom: 1px solid #334155;
      font-size: .85rem;
      word-break: break-all;
    }

    tr:last-child td {
      border-bottom: none;
    }

    .warn {
      background: #7c2d12;
      color: #fed7aa;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: .85rem;
    }
  </style>
</head>

<body>
  <h1>🔐 Encryption Test Page</h1>
  <div class="warn">⚠️ <strong>DELETE this file before going live!</strong> It is for development/testing only.</div>

  <h2 style="color:#94a3b8;font-size:1rem;margin-bottom:16px;">Encrypt → Store → Decrypt Round-trip</h2>

  <?php foreach ($testPasswords as $pw):
    $encrypted = encryptData($pw);
    $decrypted = decryptData($encrypted);
    $ok = ($decrypted === $pw);
    ?>
    <div class="card">
      <div class="label">Original password</div>
      <div class="value plain"><?= htmlspecialchars($pw) ?></div>
      <hr class="divider">
      <div class="label">What gets stored in database (password_plain column)</div>
      <div class="value enc"><?= htmlspecialchars($encrypted) ?></div>
      <hr class="divider">
      <div class="label">Decrypted back (what admin sees on Reveal)</div>
      <div class="value decrypt"><?= htmlspecialchars($decrypted) ?></div>
      <hr class="divider">
      <div class="label">Result</div>
      <div class="value <?= $ok ? 'match' : 'fail' ?>">
        <?= $ok ? '✅ MATCH — encryption working correctly' : '❌ MISMATCH — check ENCRYPT_KEY' ?></div>
    </div>
  <?php endforeach; ?>

  <?php
  // Show actual users from DB
  try {
    $db = getDB();
    $rows = $db->query('SELECT id, username, email, password, password_plain, full_name FROM users ORDER BY id DESC LIMIT 10')->fetchAll();
    ?>
    <div class="db-section">
      <div style="color:#38bdf8;font-size:1rem;font-weight:700;margin-bottom:4px;">📋 Current Users in Database</div>
      <div style="color:#94a3b8;font-size:.8rem;margin-bottom:12px;">password_plain column shows what's actually stored —
        it should look like random characters</div>
      <?php if (empty($rows)): ?>
        <p style="color:#64748b;">No users yet. Register one first.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Username</th>
              <th>Email</th>
              <th>password (bcrypt)</th>
              <th>password_plain (AES in DB)</th>
              <th>Decrypted password</th>
              <th>full_name (AES in DB)</th>
              <th>Decrypted name</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= $r['id'] ?></td>
                <td style="color:#e2e8f0;"><?= htmlspecialchars($r['username']) ?></td>
                <td style="color:#e2e8f0;"><?= htmlspecialchars($r['email']) ?></td>
                <td style="color:#f59e0b;font-size:.75rem;"><?= htmlspecialchars(substr($r['password'], 0, 30)) ?>...</td>
                <td style="color:#f59e0b;font-size:.75rem;"><?= htmlspecialchars($r['password_plain'] ?? '—') ?></td>
                <td style="color:#10b981;font-weight:700;">
                  <?= htmlspecialchars(decryptData($r['password_plain'] ?? '')) ?: '<span style="color:#ef4444;">Could not decrypt</span>' ?>
                </td>
                <td style="color:#f59e0b;font-size:.75rem;"><?= htmlspecialchars($r['full_name'] ?? '—') ?></td>
                <td style="color:#10b981;"><?= htmlspecialchars(decryptData($r['full_name'] ?? '')) ?: '—' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <?php
  } catch (Exception $e) {
    echo '<div style="color:#ef4444;margin-top:20px;">DB Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
  }
  ?>

</body>

</html>