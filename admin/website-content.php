<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Kelola Konten Website';
$contentFile = __DIR__ . '/../data/site-content.json';
$message = '';

function loadContentFile($path) {
    if (!is_file($path)) {
        return [];
    }

    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function saveContentFile($path, $data) {
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

$data = loadContentFile($contentFile);
$agendaItems = is_array($data['agenda'] ?? null) ? $data['agenda'] : [];
$faqItems = is_array($data['faqs'] ?? null) ? $data['faqs'] : [];

$section = isset($_GET['section']) ? $_GET['section'] : '';
$index = isset($_GET['index']) ? (int)$_GET['index'] : -1;
$editing = false;
$editingSection = '';
$editingItem = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['section']) && isset($_POST['index'])) {
        $deleteSection = $_POST['section'];
        $deleteIndex = (int)$_POST['index'];
        if ($deleteSection === 'agenda' && isset($agendaItems[$deleteIndex])) {
            unset($agendaItems[$deleteIndex]);
            $data['agenda'] = array_values($agendaItems);
        } elseif ($deleteSection === 'faqs' && isset($faqItems[$deleteIndex])) {
            unset($faqItems[$deleteIndex]);
            $data['faqs'] = array_values($faqItems);
        }
        saveContentFile($contentFile, $data);
        $message = 'Item berhasil dihapus.';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'save' && isset($_POST['section'])) {
        $saveSection = $_POST['section'];
        $saveIndex = isset($_POST['index']) ? (int)$_POST['index'] : -1;

        if ($saveSection === 'agenda') {
            $item = [
                'date' => trim((string)($_POST['date'] ?? '')),
                'day' => trim((string)($_POST['day'] ?? '')),
                'time' => trim((string)($_POST['time'] ?? '')),
                'title' => trim((string)($_POST['title'] ?? '')),
                'category' => trim((string)($_POST['category'] ?? '')),
                'location' => trim((string)($_POST['location'] ?? '')),
                'summary' => trim((string)($_POST['summary'] ?? '')),
            ];
            if ($item['title'] !== '') {
                if ($saveIndex >= 0 && isset($agendaItems[$saveIndex])) {
                    $agendaItems[$saveIndex] = $item;
                } else {
                    $agendaItems[] = $item;
                }
                $data['agenda'] = array_values($agendaItems);
            }
        } elseif ($saveSection === 'faqs') {
            $item = [
                'question' => trim((string)($_POST['question'] ?? '')),
                'answer' => trim((string)($_POST['answer'] ?? '')),
            ];
            if ($item['question'] !== '') {
                if ($saveIndex >= 0 && isset($faqItems[$saveIndex])) {
                    $faqItems[$saveIndex] = $item;
                } else {
                    $faqItems[] = $item;
                }
                $data['faqs'] = array_values($faqItems);
            }
        }

        saveContentFile($contentFile, $data);
        $message = 'Data berhasil disimpan.';
    }
}

if (in_array($section, ['agenda', 'faqs'], true) && $index >= 0) {
    $editing = true;
    $editingSection = $section;
    switch ($section) {
        case 'agenda':
            $editingItem = $agendaItems[$index] ?? [];
            break;
        case 'faqs':
            $editingItem = $faqItems[$index] ?? [];
            break;
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../style.css" />
    <style>
      .admin-layout {
        display: grid;
        grid-template-columns: 240px 1fr;
        min-height: 100vh;
      }
      .admin-sidebar {
        background: #16311d;
        color: #e7f2e6;
        padding: 20px;
        position: sticky;
        top: 0;
        max-height: 100vh;
        overflow-y: auto;
      }
      .admin-sidebar h2 {
        font-size: 1.2rem;
        margin-bottom: 16px;
        border-bottom: 1px solid rgba(231, 242, 230, 0.2);
        padding-bottom: 12px;
      }
      .admin-sidebar nav a {
        display: block;
        padding: 10px 12px;
        border-radius: 10px;
        color: #cce0ce;
        margin-bottom: 6px;
        transition: background 0.2s ease;
      }
      .admin-sidebar nav a:hover,
      .admin-sidebar nav a.active {
        background: rgba(47, 143, 70, 0.3);
        color: #fff;
      }
      .admin-main {
        background:
          radial-gradient(circle at top, rgba(79, 195, 98, 0.08), transparent 18%),
          linear-gradient(135deg, #f5fbf5 0%, #eef7ee 100%);
        padding: 24px;
      }
      .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        padding: 18px 22px;
        background: linear-gradient(90deg, #16311d, #1f5f2f);
        color: #fff;
        border-radius: 18px;
        box-shadow: 0 14px 32px rgba(22, 49, 29, 0.18);
      }
      .admin-header h1 {
        font-size: 2rem;
        color: #fff;
      }
      .btn-logout {
        background: linear-gradient(135deg, #ef5350, #c62828);
        color: #fff;
        padding: 10px 18px;
        border-radius: 999px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        box-shadow: 0 8px 18px rgba(198, 40, 40, 0.24);
      }
      .btn-logout:hover {
        background: linear-gradient(135deg, #c62828, #b71c1c);
        transform: translateY(-1px);
      }
      .admin-card {
        background: #fff;
        border: 1px solid #e3eddc;
        border-radius: 18px;
        padding: 22px;
        margin-bottom: 20px;
        box-shadow: 0 12px 32px rgba(20, 32, 19, 0.06);
      }
      .admin-card h2 {
        font-size: 1.4rem;
        margin-bottom: 12px;
      }
      .btn-add,
      .btn-edit,
      .btn-delete,
      .btn-save,
      .btn-cancel {
        padding: 9px 12px;
        border-radius: 999px;
        border: none;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
      }
      .btn-add,
      .btn-save {
        background: linear-gradient(135deg, #2f8f46, #1f5f2f);
        color: #fff;
        box-shadow: 0 10px 18px rgba(47, 143, 70, 0.24);
      }
      .btn-edit {
        background: linear-gradient(135deg, #2f8f46, #1f5f2f);
        color: #fff;
      }
      .btn-delete {
        background: linear-gradient(135deg, #ef5350, #c62828);
        color: #fff;
      }
      .btn-cancel {
        background: #eef6ee;
        color: #1f5f2f;
      }
      .data-table {
        width: 100%;
        border-collapse: collapse;
      }
      .data-table th,
      .data-table td {
        padding: 10px;
        border-bottom: 1px solid #dce9d7;
        text-align: left;
      }
      .data-table th {
        background: #f5fbf4;
        font-size: 0.9rem;
      }
      .table-actions {
        display: flex;
        gap: 6px;
      }
      .message {
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-weight: 600;
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }
      .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
      }
      .form-grid .full {
        grid-column: 1 / -1;
      }
      .field input,
      .field textarea,
      .field select {
        width: 100%;
        padding: 10px;
        border-radius: 8px;
        border: 1px solid #dce9d7;
        font: inherit;
      }
      .field label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
      }
      @media (max-width: 768px) {
        .admin-layout {
          grid-template-columns: 1fr;
        }
        .admin-sidebar {
          position: relative;
          max-height: none;
        }
        .admin-header {
          flex-direction: column;
          gap: 12px;
        }
        .form-grid {
          grid-template-columns: 1fr;
        }
      }
    </style>
  </head>
  <body>
    <div class="admin-layout">
      <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
      <main class="admin-main">
        <div class="admin-header">
          <div>
            <h1>Kelola Konten Website</h1>
          </div>
          <div class="admin-header-actions">
            <a href="kelola.php" class="back-btn">← Kembali</a>
            <form method="post" action="logout.php" style="margin: 0;">
              <button type="submit" class="btn-logout">Logout</button>
            </form>
          </div>
        </div>

        <?php if ($message !== ''): ?>
          <div class="message">✓ <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($editing): ?>
          <div class="admin-card">
            <h2><?php echo $editingSection === 'agenda' ? 'Edit Agenda' : 'Edit FAQ'; ?></h2>
            <form method="post">
              <input type="hidden" name="action" value="save" />
              <input type="hidden" name="section" value="<?php echo htmlspecialchars($editingSection, ENT_QUOTES, 'UTF-8'); ?>" />
              <input type="hidden" name="index" value="<?php echo htmlspecialchars((string)$index, ENT_QUOTES, 'UTF-8'); ?>" />
              <?php if ($editingSection === 'agenda'): ?>
                <div class="form-grid">
                  <div class="field"><label>Tanggal</label><input type="text" name="date" value="<?php echo htmlspecialchars($editingItem['date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" /></div>
                  <div class="field"><label>Hari</label><input type="text" name="day" value="<?php echo htmlspecialchars($editingItem['day'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" /></div>
                  <div class="field"><label>Jam</label><input type="text" name="time" value="<?php echo htmlspecialchars($editingItem['time'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" /></div>
                  <div class="field"><label>Kategori</label><input type="text" name="category" value="<?php echo htmlspecialchars($editingItem['category'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" /></div>
                  <div class="field full"><label>Judul</label><input type="text" name="title" value="<?php echo htmlspecialchars($editingItem['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" /></div>
                  <div class="field full"><label>Lokasi</label><input type="text" name="location" value="<?php echo htmlspecialchars($editingItem['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" /></div>
                  <div class="field full"><label>Ringkasan</label><textarea name="summary" rows="4"><?php echo htmlspecialchars($editingItem['summary'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
                </div>
              <?php else: ?>
                <div class="form-grid">
                  <div class="field full"><label>Pertanyaan</label><input type="text" name="question" value="<?php echo htmlspecialchars($editingItem['question'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" /></div>
                  <div class="field full"><label>Jawaban</label><textarea name="answer" rows="4"><?php echo htmlspecialchars($editingItem['answer'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
                </div>
              <?php endif; ?>
              <div style="margin-top: 16px; display: flex; gap: 8px;">
                <button type="submit" class="btn-save">Simpan</button>
                <a href="website-content.php" class="btn-cancel">Batal</a>
              </div>
            </form>
          </div>
        <?php else: ?>
          <div class="admin-card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:12px;">
              <h2 style="margin:0;">Agenda Kegiatan</h2>
              <a href="website-content.php?section=agenda&index=0" class="btn-add">+ Tambah Agenda</a>
            </div>
            <table class="data-table">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Hari</th>
                  <th>Judul</th>
                  <th>Kategori</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($agendaItems)): ?>
                  <?php foreach ($agendaItems as $i => $item): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($item['date'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars($item['day'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars($item['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars($item['category'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td>
                        <div class="table-actions">
                          <a href="website-content.php?section=agenda&index=<?php echo $i; ?>" class="btn-edit">Edit</a>
                          <form method="post" style="margin:0;">
                            <input type="hidden" name="action" value="delete" />
                            <input type="hidden" name="section" value="agenda" />
                            <input type="hidden" name="index" value="<?php echo $i; ?>" />
                            <button type="submit" class="btn-delete" onclick="return confirm('Hapus agenda ini?');">Hapus</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="5" style="text-align:center; padding:18px; color:#666;">Belum ada agenda</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="admin-card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:12px;">
              <h2 style="margin:0;">FAQ</h2>
              <a href="website-content.php?section=faqs&index=0" class="btn-add">+ Tambah FAQ</a>
            </div>
            <table class="data-table">
              <thead>
                <tr>
                  <th>Pertanyaan</th>
                  <th>Jawaban</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($faqItems)): ?>
                  <?php foreach ($faqItems as $i => $item): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($item['question'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars($item['answer'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td>
                        <div class="table-actions">
                          <a href="website-content.php?section=faqs&index=<?php echo $i; ?>" class="btn-edit">Edit</a>
                          <form method="post" style="margin:0;">
                            <input type="hidden" name="action" value="delete" />
                            <input type="hidden" name="section" value="faqs" />
                            <input type="hidden" name="index" value="<?php echo $i; ?>" />
                            <button type="submit" class="btn-delete" onclick="return confirm('Hapus FAQ ini?');">Hapus</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="3" style="text-align:center; padding:18px; color:#666;">Belum ada FAQ</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </main>
    </div>
  </body>
</html>
