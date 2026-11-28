<!-- HEAD -->
<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<!-- Spinner Start -->
<?php require_once APPROOT . '/views/admin/inc/_spinner.php' ?>
<!-- Spinner End -->
<!-- Sidebar Start -->
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>
<!-- Sidebar End -->
<!-- Content Start -->
<div class="content">
    <!-- Navbar Start -->
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>
    <!-- Navbar End -->
    <div class="container-fluid position-relative bg-white d-flex p-0">

        <!-- Form Start -->
        <div class="container-fluid pt-4 px-4">
            <div class="row g-4">


                <form method="POST">
                    <?php csrf_input() ?>
                    <div class="col-12">
                        <div class="bg-light rounded h-100 p-4">
                            <h6 class="mb-4">Hero Section</h6>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control shadow-none" name="heroTitle" id="heroTitle"
                                    value="<?= htmlspecialchars($data['getTitle'], ENT_QUOTES, 'UTF-8', false) ?>" placeholder="Hero Title" required>
                                <label for="heroTitle">Hero Title</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control shadow-none" name="heroSubtitle"
                                    id="heroSubtitle" value="<?= htmlspecialchars($data['getSubTitle'], ENT_QUOTES, 'UTF-8', false) ?>" placeholder="Hero Subtitle"
                                    required>
                                <label for="heroSubtitle">Hero Subtitle</label>
                            </div>

                            <div class="mt-4">
                                <button type="submit" name="btn-update-hero" class="btn btn-fabhub">Update</button>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
        </div>
        <!-- Form End -->

    </div>
    <!-- FOOTER -->
    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
</div>