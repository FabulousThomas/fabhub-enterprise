<section id="contact" class="fh-section">
    <div class="container">
        <div class="row gy-5">

            <div class="col-lg-5" data-fh-reveal>
                <div class="fh-eyebrow">Contact</div>
                <h2 class="fh-heading">Let's talk about your project</h2>
                <p class="fh-lead mb-4">Send us a message and the right person on our team will get back to you.</p>

                <ul class="fh-contact">
                    <li>
                        <i class="bi bi-envelope"></i>
                        <div>
                            <strong>Email</strong>
                            <a href="mailto:info@fabhub.com">info@fabhub.com</a>
                            <a href="mailto:contact@fabhub.com">contact@fabhub.com</a>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-telephone"></i>
                        <div>
                            <strong>Phone</strong>
                            <a href="tel:+2348125116911">+234 812 511 6911</a>
                            <a href="tel:+2349043006201">+234 904 300 6201</a>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-geo-alt"></i>
                        <div>
                            <strong>Office</strong>
                            <span>Jakande Estate, Oshodi-Isolo, Lagos 100102</span>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-clock"></i>
                        <div>
                            <strong>Hours</strong>
                            <span>Monday &ndash; Friday, 9:00 AM &ndash; 5:00 PM</span>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="col-lg-7" data-fh-reveal style="--fh-delay:.1s">
                <form method="POST" action="<?= URLROOT ?>/#contact" class="fh-form">
                    <?php csrf_input(); ?>
                    <?php spam_fields(); ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="contactName">Name</label>
                            <input type="text" id="contactName" name="name" class="form-control" placeholder="Your name" autocomplete="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="contactEmail">Email</label>
                            <input type="email" id="contactEmail" name="email" class="form-control" placeholder="you@company.com" autocomplete="email" required>
                        </div>
                        <div class="col-12">
                            <label for="contactSubject">Subject</label>
                            <input type="text" id="contactSubject" name="subject" class="form-control" placeholder="What's it about?" required>
                        </div>
                        <div class="col-12">
                            <label for="contactMessage">Message</label>
                            <textarea id="contactMessage" name="message" rows="6" class="form-control" placeholder="Tell us a little about your project or question" required></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="sendMessage" class="fh-btn fh-btn--primary border-0">
                                Send message <i class="bi bi-send"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>
</section>
