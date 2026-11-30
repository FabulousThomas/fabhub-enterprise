<?php
// "Get a Quote" form in two steps: what you need, then how to reach you.
// Without JavaScript both steps simply show one after the other.
$services = array_column(content_items('service'), 'title');
$splitList = fn($s) => array_values(array_filter(array_map('trim', explode(',', $s)), 'strlen'));
$budgets = $splitList(setting('quote_budgets'));
$timelines = $splitList(setting('quote_timelines'));
?>
<div class="modal fade fh-quote" id="getQuote" tabindex="-1" aria-labelledby="getQuoteTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= URLROOT ?>/" class="fh-quote__form" data-quote-form novalidate>
                <?php csrf_input(); ?>
                <?php spam_fields(); ?>

                <div class="fh-quote__head">
                    <div>
                        <div class="fh-eyebrow mb-2">Get a quote</div>
                        <h2 id="getQuoteTitle">Tell us about your project</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <ol class="fh-quote__steps" aria-label="Progress">
                    <li class="is-current" data-step-dot="1"><span>1</span> Your project</li>
                    <li data-step-dot="2"><span>2</span> Your details</li>
                </ol>

                <!-- Step 1 -->
                <fieldset class="fh-quote__step" data-step="1">
                    <legend class="fh-quote__label">What do you need? <span class="text-danger">*</span></legend>
                    <div class="fh-quote__choices">
                        <?php foreach (array_merge($services, ['Something else']) as $i => $svc): ?>
                            <label class="fh-choice">
                                <input type="radio" name="category" value="<?= e($svc) ?>" required>
                                <span><?= e($svc) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="fh-quote__error" data-error-for="category" hidden>Please choose what you need.</div>

                    <div class="row g-3 mt-1">
                        <?php if ($budgets): ?>
                            <div class="col-md-6">
                                <label class="fh-quote__label" for="q_budget">Budget</label>
                                <select id="q_budget" name="budget" class="form-select">
                                    <?php foreach ($budgets as $b): ?><option value="<?= e($b) ?>"><?= e($b) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <?php if ($timelines): ?>
                            <div class="col-md-6">
                                <label class="fh-quote__label" for="q_timeline">Timeline</label>
                                <select id="q_timeline" name="timeline" class="form-select">
                                    <?php foreach ($timelines as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="fh-quote__nav">
                        <span></span>
                        <button type="button" class="fh-btn fh-btn--primary border-0" data-step-next>Next <i class="bi bi-arrow-right"></i></button>
                    </div>
                </fieldset>

                <!-- Step 2 -->
                <fieldset class="fh-quote__step" data-step="2">
                    <legend class="visually-hidden">Your details</legend>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="fh-quote__label" for="q_name">Your name or company <span class="text-danger">*</span></label>
                            <input type="text" id="q_name" name="name" class="form-control" autocomplete="organization" maxlength="150" required>
                        </div>
                        <div class="col-md-6">
                            <label class="fh-quote__label" for="q_email">Email <span class="text-danger">*</span></label>
                            <input type="email" id="q_email" name="email" class="form-control" autocomplete="email" maxlength="200" required>
                        </div>
                        <div class="col-md-6">
                            <label class="fh-quote__label" for="q_phone">Phone <span class="text-danger">*</span></label>
                            <input type="tel" id="q_phone" name="phone" class="form-control" autocomplete="tel" maxlength="40" placeholder="+234 …" required>
                        </div>
                        <div class="col-12">
                            <label class="fh-quote__label" for="q_message">Tell us about the project <span class="text-danger">*</span></label>
                            <textarea id="q_message" name="message" rows="4" class="form-control" maxlength="5000" required
                                placeholder="What are you building, who is it for, and what does success look like?"></textarea>
                        </div>
                    </div>

                    <div class="fh-quote__nav">
                        <button type="button" class="btn btn-link text-muted px-0" data-step-back><i class="bi bi-arrow-left"></i> Back</button>
                        <button type="submit" name="sendEnquiry" value="1" class="fh-btn fh-btn--primary border-0">Send request <i class="bi bi-send"></i></button>
                    </div>
                </fieldset>
            </form>
        </div>
    </div>
</div>

<script nonce="<?= csp_nonce() ?>">
// Two-step behaviour for the quote form
(function () {
    var form = document.querySelector('[data-quote-form]');
    if (!form) return;
    form.classList.add('is-stepped');

    function show(step) {
        form.querySelectorAll('[data-step]').forEach(function (fs) { fs.hidden = fs.getAttribute('data-step') !== String(step); });
        form.querySelectorAll('[data-step-dot]').forEach(function (dot) {
            var n = +dot.getAttribute('data-step-dot');
            dot.classList.toggle('is-current', n === step);
            dot.classList.toggle('is-done', n < step);
        });
        var first = form.querySelector('[data-step="' + step + '"] input:not([type=hidden]), [data-step="' + step + '"] textarea');
        if (first && step === 2) first.focus();
    }

    form.querySelector('[data-step-next]').addEventListener('click', function () {
        var chosen = form.querySelector('input[name="category"]:checked');
        form.querySelector('[data-error-for="category"]').hidden = !!chosen;
        if (chosen) show(2);
    });
    form.querySelector('[data-step-back]').addEventListener('click', function () { show(1); });
    form.addEventListener('change', function (e) {
        if (e.target.name === 'category') form.querySelector('[data-error-for="category"]').hidden = true;
    });

    // Highlight missing fields instead of submitting an incomplete form
    form.addEventListener('submit', function (e) {
        if (!form.querySelector('input[name="category"]:checked')) { e.preventDefault(); show(1); form.querySelector('[data-error-for="category"]').hidden = false; return; }
        var invalid = Array.prototype.filter.call(form.querySelectorAll('[data-step="2"] [required]'), function (f) { return !f.checkValidity(); });
        invalid.forEach(function (f) { f.classList.add('is-invalid'); });
        if (invalid.length) { e.preventDefault(); invalid[0].focus(); }
    });
    form.addEventListener('input', function (e) { if (e.target.classList.contains('is-invalid') && e.target.checkValidity()) e.target.classList.remove('is-invalid'); });

    // Start at step 1 each time the form opens
    document.getElementById('getQuote').addEventListener('show.bs.modal', function () { show(1); });
    show(1);
})();
</script>
