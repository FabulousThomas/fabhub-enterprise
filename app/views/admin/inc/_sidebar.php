<div class="sidebar pe-4 pb-3">
   <nav class="navbar bg-light navbar-light">
      <a href="<?= URLROOT ?>/admin" class="navbar-brand mx-4 mb-3">
         <h3 class="text-primary"><?= SITELOGO ?></h3>
      </a>
      <div class="d-flex align-items-center ms-4 mb-4">
         <div class="position-relative">
            <img class="rounded-circle" src="<?= URLROOT ?>/admin.lib/img/user.jpg" alt=""
               style="width: 40px; height: 40px;">
            <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1">
            </div>
         </div>
         <div class="ms-3" style="min-width:0">
            <h6 class="mb-0 text-truncate"><?= htmlspecialchars($_SESSION['email'] ?? 'Admin') ?></h6>
            <span>Admin</span>
         </div>
      </div>
      <div class="navbar-nav w-100">
         <a href="<?= URLROOT ?>/admin" class="nav-item nav-link">
            <i class="fa fa-tachometer-alt me-2"></i>
            Dashboard
         </a>

         <a href="<?= URLROOT ?>/admin/settings" class="nav-item nav-link">
            <i class="fa fa-keyboard me-2"></i>Settings</a>
         <a href="<?= URLROOT ?>" class="nav-item nav-link" target="_blank" rel="noopener">
            <i class="fa fa-external-link-alt me-2"></i>View site</a>
         <form action="<?= URLROOT ?>/users/logout" method="POST" class="m-0">
            <?php csrf_input(); ?>
            <button type="submit" class="nav-item nav-link border-0 bg-transparent w-100 text-start">
               <i class="fa fa-sign-out-alt me-2"></i>Log out</button>
         </form>
      </div>
   </nav>
</div>