<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$teacher_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$class_id = $_GET['id'] ?? 0;

// Get class details
$stmt = $pdo->prepare("SELECT * FROM teacher_classes WHERE id = ? AND teacher_id = ?");
$stmt->execute([$class_id, $teacher_id]);
$class = $stmt->fetch();

if (!$class) {
    header('Location: teacher_classes.php');
    exit();
}

// Get all notes for this class
$stmt = $pdo->prepare("
    SELECT * FROM class_notes 
    WHERE class_id = ? AND teacher_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$class_id, $teacher_id]);
$notes = $stmt->fetchAll();

include 'header.php';
?>

<!-- ========== MAIN CONTAINER ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-file-alt"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">Class Notes</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">
                    <?php echo $class['subject_name']; ?> - <?php echo $class['class_name']; ?> <?php echo $class['section'] ? '- ' . $class['section'] : ''; ?>
                </p>
            </div>
            <div style="display: flex; gap: 15px;">
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px);">
                    <i class="fas fa-shield-alt"></i> Teacher
                </span>
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px);">
                    <i class="fas fa-clock"></i> <?php echo date('d M Y'); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Back Button -->
    <a href="teacher_classes.php" style="display: inline-flex; align-items: center; gap: 8px; margin-bottom: 25px; color: #4b6cb7; text-decoration: none; font-weight: 500; padding: 10px 20px; background: #f8fafc; border-radius: 40px; transition: all 0.3s;">
        <i class="fas fa-arrow-left"></i> Back to My Classes
    </a>

    <!-- Header with Stats -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 20px;">
        <div>
            <h2 style="font-size: 1.8rem; color: var(--dark); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-file-alt" style="color: #4b6cb7;"></i> All Notes (<?php echo count($notes); ?>)
            </h2>
        </div>
        <button onclick="openAddNoteModal()" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 14px 28px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.3s;">
            <i class="fas fa-plus-circle"></i> Add New Note
        </button>
    </div>

    <?php if (empty($notes)): ?>
        <!-- Empty State -->
        <div style="text-align: center; padding: 80px; background: white; border-radius: 24px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-file-alt" style="font-size: 5rem; color: #cbd5e1; margin-bottom: 20px;"></i>
            <h3 style="font-size: 1.8rem; color: var(--dark); margin-bottom: 10px;">No Notes Found</h3>
            <p style="color: var(--gray); margin-bottom: 25px;">You haven't added any notes for this class yet.</p>
            <button onclick="openAddNoteModal()" style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 14px 30px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus-circle"></i> Add Your First Note
            </button>
        </div>
    <?php else: ?>
        <!-- Notes Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px;">
            <?php foreach ($notes as $note): ?>
                <div style="background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); border-left: 5px solid #4b6cb7; transition: all 0.3s;">
                    <!-- Note Header -->
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                        <div style="width: 50px; height: 50px; background: #dbeafe; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 1.3rem;">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div style="flex: 1;">
                            <h3 style="font-size: 1.2rem; margin-bottom: 5px;"><?php echo htmlspecialchars($note['title']); ?></h3>
                            <small style="color: var(--gray);">
                                <i class="fas fa-calendar"></i> <?php echo date('d M Y, h:i A', strtotime($note['created_at'])); ?>
                            </small>
                        </div>
                    </div>

                    <!-- Description -->
                    <?php if ($note['description']): ?>
                        <p style="color: var(--gray); margin-bottom: 20px; line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars(substr($note['description'], 0, 150))); ?>
                            <?php if (strlen($note['description']) > 150): ?>...<?php endif; ?>
                        </p>
                    <?php endif; ?>

                    <!-- File Attachment -->
                    <?php if ($note['file_path']): ?>
                        <div style="background: #f8fafc; border-radius: 12px; padding: 15px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-file-pdf" style="color: #ef4444; font-size: 1.5rem;"></i>
                            <div style="flex: 1;">
                                <div style="font-weight: 500;"><?php echo basename($note['file_path']); ?></div>
                                <small style="color: var(--gray);">Attachment</small>
                            </div>
                            <a href="<?php echo $note['file_path']; ?>" download style="background: #4b6cb7; color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; display: flex; align-items: center; gap: 5px;">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div style="display: flex; gap: 10px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #e2e8f0;">
                        <?php if ($note['file_path']): ?>
                            <a href="<?php echo $note['file_path']; ?>" target="_blank" style="flex: 1; background: #4b6cb7; color: white; padding: 10px; border-radius: 10px; text-decoration: none; text-align: center; display: flex; align-items: center; justify-content: center; gap: 5px;">
                                <i class="fas fa-eye"></i> View
                            </a>
                        <?php endif; ?>
                        <button onclick="deleteNote(<?php echo $note['id']; ?>)" style="flex: 1; background: #fee2e2; color: #991b1b; border: none; padding: 10px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px;">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Add Note Modal -->
    <div id="addNoteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 24px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto; padding: 35px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h3 style="font-size: 1.8rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-file-alt" style="color: #4b6cb7;"></i> Add New Note
                </h3>
                <button onclick="closeAddNoteModal()" style="background: none; border: none; font-size: 2rem; cursor: pointer; color: var(--gray);">&times;</button>
            </div>

            <form method="POST" action="teacher_classes.php" enctype="multipart/form-data">
                <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Note Title <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="note_title" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description</label>
                    <textarea name="note_description" rows="4" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;"></textarea>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Upload File</label>
                    <input type="file" name="note_file" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px; background: #f8fafc;">
                    <small style="color: var(--gray);">Allowed: PDF, DOC, DOCX, PPT, PPTX, TXT</small>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 25px;">
                    <button type="submit" name="add_note" style="flex: 2; padding: 16px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                        <i class="fas fa-save"></i> Save Note
                    </button>
                    <button type="button" onclick="closeAddNoteModal()" style="flex: 1; padding: 16px; background: #e2e8f0; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    function openAddNoteModal() {
        document.getElementById('addNoteModal').style.display = 'flex';
    }

    function closeAddNoteModal() {
        document.getElementById('addNoteModal').style.display = 'none';
    }

    function deleteNote(noteId) {
        if (confirm('Are you sure you want to delete this note?')) {
            // Create a form to delete the note
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'teacher_classes.php';

            const classInput = document.createElement('input');
            classInput.type = 'hidden';
            classInput.name = 'class_id';
            classInput.value = '<?php echo $class_id; ?>';

            const noteInput = document.createElement('input');
            noteInput.type = 'hidden';
            noteInput.name = 'delete_note_id';
            noteInput.value = noteId;

            form.appendChild(classInput);
            form.appendChild(noteInput);
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('addNoteModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
</script>

<?php include 'footer.php'; ?>