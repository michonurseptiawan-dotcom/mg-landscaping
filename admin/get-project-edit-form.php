<?php
/* ==================================================
DATABASE CONNECTION & SESSION
================================================== */
require_once "../config/database.php";
session_start();
if (!isset($_SESSION["admin_username"])) {
    header("Location: login.php");
    exit;
}

/* ==================================================
GET PROJECT ID & FETCH DATA
================================================== */
$project_id = isset($_GET["project_id"]) ? (int) $_GET["project_id"] : 0;

if ($project_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM tb_projects WHERE id = ?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();
}

if (!$project) {
    echo "<p style='color: red; text-align: center;'>Project not found.</p>";
    exit;
}
?>

<!-- =========================================
     FORM EDIT PROJECT (Layout Asimetris 1.5fr:1fr)
========================================== -->
<form method="POST" action="update-project.php" id="editProjectForm">
    <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
    
    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px 30px;">
        
        <!-- KOLOM KIRI (Lebih Lebar) -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_project_name">Project Name *</label>
                <input type="text" name="project_name" id="edit_project_name" value="<?php echo htmlspecialchars($project['project_name']); ?>" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_location">Location *</label>
                <input type="text" name="location" id="edit_location" value="<?php echo htmlspecialchars($project['location']); ?>" required>
            </div>
            
            <!-- Start Date & End Date Berdampingan -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_start_date">Start Date *</label>
                    <input type="date" name="start_date" id="edit_start_date" value="<?php echo htmlspecialchars($project['start_date']); ?>" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_end_date">End Date (Optional)</label>
                    <input type="date" name="end_date" id="edit_end_date" value="<?php echo htmlspecialchars($project['end_date'] ?? ''); ?>">
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (Lebih Sempit) -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_client_name">Client Name *</label>
                <input type="text" name="client_name" id="edit_client_name" value="<?php echo htmlspecialchars($project['client_name']); ?>" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_project_value">Project Value (Rp) *</label>
                <input type="number" name="project_value" id="edit_project_value" value="<?php echo htmlspecialchars($project['project_value']); ?>" required min="0">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_status">Status *</label>
                <select name="status" id="edit_status" required>
                    <option value="Ongoing" <?php echo $project['status'] == 'Ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                    <option value="Completed" <?php echo $project['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                </select>
            </div>
        </div>

        <!-- Notes Full Width di Bawah (Span 2 Kolom) -->
        <div class="form-group" style="grid-column: 1 / -1; margin-bottom: 0;">
            <label for="edit_notes">Notes (Optional)</label>
            <textarea name="notes" id="edit_notes" rows="2" placeholder="Additional notes..."><?php echo htmlspecialchars($project['notes'] ?? ''); ?></textarea>
        </div>
    </div>

    <div class="form-actions" style="justify-content: flex-end; margin-top: 20px;">
        <button type="button" class="cancel-button" onclick="closeEditProjectModal()">Cancel</button>
        <button type="submit" class="save-button">Save Changes</button>
    </div>
</form>