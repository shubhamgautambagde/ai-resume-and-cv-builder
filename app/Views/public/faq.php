<section class="section container-narrow">
    <h1>Frequently asked questions</h1>
    <?php $faqs = [
        ['Does the tool write my resume for me?', 'No. It organizes your facts and offers wording templates you review and edit. Never accept a bullet that claims achievements, metrics or credentials you cannot substantiate.'],
        ['What does ATS-friendly mean here?', 'The default layout uses one column, standard section headings, plain text and no images in place of text, so parsing software can read contact details, headings and bullets reliably.'],
        ['How do I get a PDF?', 'Open the preview and use “Print / Save as PDF” in your browser. The print stylesheet hides buttons and navigation.'],
        ['Can I share my resume with someone?', 'Yes — create a private share link from the resume page. The link uses a random token, supports expiry and can be revoked instantly.'],
        ['What happens to my data?', 'Resumes belong to your account. You can export your data as JSON and request account deletion from the security settings. See the privacy page for details.'],
        ['Is the match score an official ATS result?', 'No. It is a local keyword-overlap indicator to guide edits; real screening depends on the employer’s proprietary system.'],
    ]; ?>
    <?php foreach ($faqs as [$q, $a]): ?>
        <div class="card mb-2">
            <h3><?= e($q) ?></h3>
            <p class="muted small"><?= e($a) ?></p>
        </div>
    <?php endforeach; ?>
</section>
