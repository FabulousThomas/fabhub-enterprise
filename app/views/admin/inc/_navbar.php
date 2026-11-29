<header class="fh-top">
   <button type="button" class="fh-top__menu d-lg-none" data-fh-side-open aria-label="Open menu" aria-controls="fhSide" aria-expanded="false">
      <i class="bi bi-list"></i>
   </button>
   <div class="fh-top__title"><?= e($data['title'] ?? 'Admin') ?></div>
   <div class="fh-top__actions">
      <a href="<?= URLROOT ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark d-none d-sm-inline-flex align-items-center gap-1">
         <i class="bi bi-box-arrow-up-right"></i> View site
      </a>
      <div class="dropdown">
         <button class="fh-top__user" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
            <i class="bi bi-person-circle"></i>
         </button>
         <ul class="dropdown-menu dropdown-menu-end shadow border-0">
            <li><span class="dropdown-item-text small text-muted"><?= e($_SESSION['email'] ?? '') ?></span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= URLROOT ?>/admin/account"><i class="bi bi-person-lock me-2"></i>My account</a></li>
            <li><a class="dropdown-item d-sm-none" href="<?= URLROOT ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-2"></i>View site</a></li>
            <li>
               <form action="<?= URLROOT ?>/users/logout" method="POST" class="m-0">
                  <?php csrf_input(); ?>
                  <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
               </form>
            </li>
         </ul>
      </div>
   </div>
</header>
<main id="fh-main" tabindex="-1">
