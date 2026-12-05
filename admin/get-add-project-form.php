<?php
// File ini hanya mengembalikan HTML form untuk modal Add Project
?>
<!-- =========================================
     FORM ADD PROJECT (Layout Asimetris 60/40)
========================================== -->
<form method="POST" action="save-project.php" id="addProjectForm">
    
    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px 30px;">
        
        <!-- KOLOM KIRI (Lebih Lebar) -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_project_name">Project Name *</label>
                <input type="text" name="project_name" id="add_project_name" placeholder="e.g. Villa Sebatu" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_location">Location *</label>
                <input type="text" name="location" id="add_location" placeholder="e.g. Sebatu, Gianyar" required>
            </div>
            
            <!-- Start Date & End Date Berdampingan -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="add_start_date">Start Date *</label>
                    <input type="date" name="start_date" id="add_start_date" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="add_end_date">End Date (Optional)</label>
                    <input type="date" name="end_date" id="add_end_date">
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (Lebih Sempit) -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_client_name">Client Name *</label>
                <input type="text" name="client_name" id="add_client_name" placeholder="e.g. Mr. Khan" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_project_value">Project Value (Rp) *</label>
                <input type="number" name="project_value" id="add_project_value" placeholder="e.g. 50000000" required min="0">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_status">Status *</label>
                <select name="status" id="add_status" required>
                    <option value="Ongoing" selected>Ongoing</option>
                    <option value="Completed">Completed</option>
                </select>
            </div>
        </div>

        <!-- Notes Full Width di Bawah (Span 2 Kolom) -->
        <div class="form-group" style="grid-column: 1 / -1; margin-bottom: 0;">
            <label for="add_notes">Notes (Optional)</label>
            <textarea name="notes" id="add_notes" rows="2" placeholder="Additional notes..."></textarea>
        </div>
    </div>

    <div class="form-actions" style="justify-content: flex-end; margin-top: 20px;">
        <button type="button" class="cancel-button" onclick="closeAddProjectModal()">Cancel</button>
        <button type="submit" class="save-button">Save Project</button>
    </div>
</form>