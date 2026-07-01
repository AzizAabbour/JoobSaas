<?php
// Decode profile JSON data
$skillsArray = json_decode($profile['skills'] ?? '[]', true);
$experienceArray = json_decode($profile['experience'] ?? '[]', true);
$educationArray = json_decode($profile['education'] ?? '[]', true);
?>

<div class="row">
    <div class="col-12 mb-4">
        <h1 class="text-white">My Professional Profile</h1>
        <p class="text-muted">Upload your CV to parse with AI or edit your details manually below.</p>
    </div>
</div>

<div class="row">
    <!-- Left Column: CV Upload & Status -->
    <div class="col-lg-4">
        <div class="glass-card">
            <h4 class="text-white mb-3"><i class="bi bi-file-earmark-pdf-fill text-gradient-primary me-2"></i>CV Upload</h4>
            
            <?php if (!empty($profile['cv_path'])): ?>
                <div class="alert alert-success d-flex align-items-center mb-3">
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <div>
                        <strong>CV Uploaded</strong><br>
                        <small class="text-white-50"><?= e($profile['cv_path']) ?></small>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning d-flex align-items-center mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div>
                        <strong>No CV Uploaded</strong><br>
                        <small class="text-white-50">Upload a PDF CV to enable AI generation.</small>
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?= url('profile/upload-cv') ?>" method="POST" enctype="multipart/form-data" class="mb-3">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="cv" class="form-label text-white-50">Select PDF File (Max 10MB)</label>
                    <input class="form-control glass-input" type="file" id="cv" name="cv" accept=".pdf" required>
                </div>
                <button type="submit" class="btn btn-gradient-primary w-100 rounded-pill">
                    <i class="bi bi-cloud-arrow-up me-1"></i> Upload CV
                </button>
            </form>

            <?php if (!empty($profile['cv_text'])): ?>
                <button id="btn-ai-parse" class="btn btn-gradient-secondary w-100 rounded-pill mt-2">
                    <i class="bi bi-cpu me-1"></i> Parse with AI
                </button>
                <div id="parse-spinner" class="text-center mt-3 d-none">
                    <div class="spinner-border text-light" role="status">
                        <span class="visually-hidden">Parsing...</span>
                    </div>
                    <p class="text-muted mt-2 mb-0">AI is analyzing and structuring your CV details...</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($profile['cv_text'])): ?>
            <div class="glass-card mt-3">
                <h5 class="text-white mb-2"><i class="bi bi-file-text me-2"></i>Extracted Text Preview</h5>
                <div class="bg-black bg-opacity-35 p-3 rounded text-white-50" style="max-height: 250px; overflow-y: auto; font-size: 0.85rem; font-family: monospace; white-space: pre-wrap;">
                    <?= e(substr($profile['cv_text'], 0, 1500)) ?>...
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Profile Editor Form -->
    <div class="col-lg-8">
        <div class="glass-card">
            <h4 class="text-white mb-4"><i class="bi bi-pencil-square text-gradient-secondary me-2"></i>Profile Details</h4>
            
            <form action="<?= url('profile') ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="full_name" class="form-label text-white-50">Full Name</label>
                        <input type="text" class="form-control glass-input" id="full_name" name="full_name" value="<?= e($profile['full_name'] ?? '') ?>" placeholder="e.g. John Doe">
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label text-white-50">Phone Number</label>
                        <input type="text" class="form-control glass-input" id="phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>" placeholder="e.g. +33 6 12 34 56 78">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="address" class="form-label text-white-50">Address / Location</label>
                    <input type="text" class="form-control glass-input" id="address" name="address" value="<?= e($profile['address'] ?? '') ?>" placeholder="e.g. Paris, France">
                </div>

                <!-- Skills Field -->
                <div class="mb-4">
                    <label for="skills_input" class="form-label text-white-50">Skills (Comma Separated)</label>
                    <input type="text" class="form-control glass-input" id="skills_input" name="skills" value="<?= e(implode(', ', $skillsArray)) ?>" placeholder="e.g. HTML5, CSS3, JavaScript, Project Management">
                </div>

                <!-- Hidden inputs to hold JSON lists -->
                <input type="hidden" name="experience" id="experience_json" value="<?= e(json_encode($experienceArray)) ?>">
                <input type="hidden" name="education" id="education_json" value="<?= e(json_encode($educationArray)) ?>">

                <!-- Experience Editor UI -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label text-white-50 mb-0">Professional Experience</label>
                        <button type="button" class="btn btn-outline-light btn-sm rounded-pill" onclick="addExperienceRow()">
                            <i class="bi bi-plus-circle me-1"></i> Add Position
                        </button>
                    </div>
                    
                    <div id="experience-container">
                        <?php if (empty($experienceArray)): ?>
                            <p class="text-muted text-center py-3 bg-black bg-opacity-15 rounded">No experience positions added yet.</p>
                        <?php else: ?>
                            <?php foreach ($experienceArray as $index => $exp): ?>
                                <div class="card bg-black bg-opacity-20 border-secondary-subtle p-3 mb-3 experience-item" id="exp-row-<?= $index ?>">
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control glass-input form-control-sm exp-title" placeholder="Job Title" value="<?= e($exp['job_title'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control glass-input form-control-sm exp-company" placeholder="Company Name" value="<?= e($exp['company'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control glass-input form-control-sm exp-dates" placeholder="e.g. 2022 - Present" value="<?= e($exp['date_range'] ?? '') ?>" required>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <textarea class="form-control glass-input form-control-sm exp-achievements" placeholder="Achievements (One per line)" rows="3"><?= e(implode("\n", $exp['achievements'] ?? [])) ?></textarea>
                                    </div>
                                    <div class="text-end">
                                        <button type="button" class="btn btn-danger btn-sm rounded-pill" onclick="removeRow('exp-row-<?= $index ?>')">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Education Editor UI -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label text-white-50 mb-0">Education</label>
                        <button type="button" class="btn btn-outline-light btn-sm rounded-pill" onclick="addEducationRow()">
                            <i class="bi bi-plus-circle me-1"></i> Add Degree
                        </button>
                    </div>

                    <div id="education-container">
                        <?php if (empty($educationArray)): ?>
                            <p class="text-muted text-center py-3 bg-black bg-opacity-15 rounded">No degrees added yet.</p>
                        <?php else: ?>
                            <?php foreach ($educationArray as $index => $edu): ?>
                                <div class="card bg-black bg-opacity-20 border-secondary-subtle p-3 mb-3 education-item" id="edu-row-<?= $index ?>">
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-5">
                                            <input type="text" class="form-control glass-input form-control-sm edu-degree" placeholder="Degree / Field of study" value="<?= e($edu['degree'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control glass-input form-control-sm edu-school" placeholder="School / University" value="<?= e($edu['institution'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-2">
                                            <input type="text" class="form-control glass-input form-control-sm edu-year" placeholder="Year" value="<?= e($edu['graduation_year'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-danger btn-sm rounded-pill" onclick="removeRow('edu-row-<?= $index ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-gradient-primary rounded-pill px-4" onclick="serializeProfileData()">
                        <i class="bi bi-save me-1"></i> Save Profile Details
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btnParse = document.getElementById('btn-ai-parse');
    if (btnParse) {
        btnParse.addEventListener('click', async () => {
            btnParse.classList.add('disabled');
            document.getElementById('parse-spinner').classList.remove('d-none');
            
            try {
                const response = await apiRequest('<?= url('profile/parse-cv') ?>', 'POST');
                if (response.success) {
                    // Force refresh page to display structured elements
                    window.location.reload();
                } else {
                    alert('CV parsing failed: ' + response.message);
                }
            } catch (err) {
                alert('CV parsing failed: ' + err.message);
            } finally {
                btnParse.classList.remove('disabled');
                document.getElementById('parse-spinner').classList.add('d-none');
            }
        });
    }
});

function addExperienceRow() {
    const container = document.getElementById('experience-container');
    const index = container.querySelectorAll('.experience-item').length + Math.floor(Math.random() * 1000);
    
    // Clear placeholder text if it's the first element
    if (container.querySelector('.bg-opacity-15')) {
        container.innerHTML = '';
    }

    const html = `
        <div class="card bg-black bg-opacity-20 border-secondary-subtle p-3 mb-3 experience-item" id="exp-row-${index}">
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <input type="text" class="form-control glass-input form-control-sm exp-title" placeholder="Job Title" required>
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control glass-input form-control-sm exp-company" placeholder="Company Name" required>
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control glass-input form-control-sm exp-dates" placeholder="e.g. 2022 - Present" required>
                </div>
            </div>
            <div class="mb-2">
                <textarea class="form-control glass-input form-control-sm exp-achievements" placeholder="Achievements (One per line)" rows="3"></textarea>
            </div>
            <div class="text-end">
                <button type="button" class="btn btn-danger btn-sm rounded-pill" onclick="removeRow('exp-row-${index}')">
                    <i class="bi bi-trash"></i> Delete
                </button>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}

function addEducationRow() {
    const container = document.getElementById('education-container');
    const index = container.querySelectorAll('.education-item').length + Math.floor(Math.random() * 1000);

    // Clear placeholder text if it's the first element
    if (container.querySelector('.bg-opacity-15')) {
        container.innerHTML = '';
    }

    const html = `
        <div class="card bg-black bg-opacity-20 border-secondary-subtle p-3 mb-3 education-item" id="edu-row-${index}">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" class="form-control glass-input form-control-sm edu-degree" placeholder="Degree / Field of study" required>
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control glass-input form-control-sm edu-school" placeholder="School / University" required>
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control glass-input form-control-sm edu-year" placeholder="Year" required>
                </div>
                <div class="col-md-1 text-end">
                    <button type="button" class="btn btn-danger btn-sm rounded-pill" onclick="removeRow('edu-row-${index}')">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}

function removeRow(id) {
    const row = document.getElementById(id);
    if (row) {
        row.remove();
    }
}

function serializeProfileData() {
    // Serialize Experience
    const expItems = [];
    document.querySelectorAll('.experience-item').forEach(item => {
        const title = item.querySelector('.exp-title').value;
        const company = item.querySelector('.exp-company').value;
        const dates = item.querySelector('.exp-dates').value;
        const achievementsStr = item.querySelector('.exp-achievements').value;
        
        const achievements = achievementsStr.split('\n')
                                            .map(line => line.trim())
                                            .filter(line => line.length > 0);
        
        if (title || company) {
            expItems.push({
                job_title: title,
                company: company,
                date_range: dates,
                achievements: achievements
            });
        }
    });
    document.getElementById('experience_json').value = JSON.stringify(expItems);

    // Serialize Education
    const eduItems = [];
    document.querySelectorAll('.education-item').forEach(item => {
        const degree = item.querySelector('.edu-degree').value;
        const school = item.querySelector('.edu-school').value;
        const year = item.querySelector('.edu-year').value;

        if (degree || school) {
            eduItems.push({
                degree: degree,
                institution: school,
                graduation_year: year
            });
        }
    });
    document.getElementById('education_json').value = JSON.stringify(eduItems);
}
</script>
