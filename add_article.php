<?php
// Use require_once to prevent "Cannot redeclare" errors
require_once 'includes/db_connect.php'; 

// Use the check_access function built into db_connect.php
check_access(['Admin', 'Editor', 'Journalist']);

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0 rounded-4 p-4">
            <h4 class="fw-bold mb-4">Post New Article</h4>
            
            <form action="<?= url('process_article.php') ?>" method="POST" enctype="multipart/form-data">
                
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="mb-3">
                    <label class="small fw-bold">TITLE</label>
                    <input type="text" name="title" class="form-control bg-light border-0 p-3" placeholder="Headline" required>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="small fw-bold">CATEGORY</label>
                        <select name="category" class="form-select bg-light border-0 p-3">
                            <option value="Sport">Sport</option>
                            <option value="Politic">Politic</option>
                            <option value="Innovation">Innovation</option>
                            <option value="Travel">Travel</option>
                            <option value="Fashion">Fashion</option>
                            </select>
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-bold">COVER IMAGE</label>
                        <input type="file" name="news_img" class="form-control bg-light border-0 p-2">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="small fw-bold">CONTENT</label>
                    <textarea name="content" rows="10" class="form-control bg-light border-0" placeholder="Story starts here..." required></textarea>
                </div>

                <button type="submit" class="btn btn-danger w-100 fw-bold py-3 shadow-sm">PUBLISH NEWS</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>