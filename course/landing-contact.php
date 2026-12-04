<?php
$contactRegions = [
    'SG' => ['Singapore', '+65 8912 9929', 'enquiry@smartwills.com.sg', '1 North Bridge Road, #06-16 High Street Centre, Singapore 179094'],
    'MY' => ['Malaysia', '+60 12-664 4929', 'enquiry@smartwills.com.my', 'B-2-19, Blok Bougainvilla, 10 Boulevard, Sprint Highway, PJU6A, 47400 Petaling Jaya, Selangor, Malaysia'],
];
?>
<section class="landing-section landing-contact" id="contact" aria-labelledby="contact-title">
    <div class="contact-intro">
        <h1 id="contact-title">Get In Touch</h1>
        <p>Have a question about our programmes, fees or certification? We’re here to help.</p>
    </div>
    <div class="contact-region-picker" role="group" aria-label="Contact region" hidden>
        <?php foreach ($contactRegions as $code => [$country]): ?>
            <button type="button" data-contact-region="<?= $code ?>" aria-controls="contact-<?= $code ?>" aria-pressed="<?= $code === 'SG' ? 'true' : 'false' ?>"><?= $code ?> <?= $country ?></button>
        <?php endforeach; ?>
    </div>
    <?php foreach ($contactRegions as $code => [$country, $phone, $email, $address]): ?>
        <div class="contact-cards" id="contact-<?= $code ?>" data-contact-panel="<?= $code ?>" data-email="<?= $email ?>" role="group" aria-label="<?= $country ?> contact details">
            <article class="contact-card">
                <span class="contact-icon" aria-hidden="true">☎</span>
                <h3>Contact Us</h3>
                <p><?= $country ?> <?= $code === 'SG' ? 'hotline' : 'customer service' ?></p>
                <a href="tel:<?= preg_replace('/[^+\d]/', '', $phone) ?>"><?= $phone ?></a>
            </article>
            <article class="contact-card">
                <span class="contact-icon" aria-hidden="true">✉</span>
                <h3>Email Us</h3>
                <p>Programme enquiries</p>
                <a href="mailto:<?= $email ?>"><?= $email ?></a>
            </article>
            <article class="contact-card">
                <span class="contact-icon" aria-hidden="true">⌖</span>
                <h3>Our Address</h3>
                <p><?= $country ?> <?= $code === 'SG' ? 'office' : 'training centre' ?></p>
                <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($address) ?>"><?= $address ?></a>
            </article>
        </div>
    <!-- IGNORE 
    <?php endforeach; ?>
    <form class="contact-form" aria-labelledby="contact-form-title" hidden>
        <div class="contact-intro">
            <h3 id="contact-form-title">Send Us a Direct Message</h3>
            <p>Fill in your details to prepare a message in your email app.</p>
        </div>
        <div class="contact-form-grid">
            <label>Full Name *<input name="name" autocomplete="name" maxlength="100" required></label>
            <label>Email Address *<input type="email" name="email" autocomplete="email" maxlength="254" required></label>
            <label>Phone Number<input type="tel" name="phone" autocomplete="tel" maxlength="40"></label>
            <label>Target Region
                <select name="region">
                    <?php foreach ($contactRegions as $code => [$country]): ?>
                        <option value="<?= $code ?>"><?= $country ?> (<?= $code ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="contact-wide">Subject / Interest
                <select name="subject">
                    <option>Certified SmartPlanner programme</option>
                    <option>Enrolment and fees</option>
                    <option>Other enquiry</option>
                </select>
            </label>
            <label class="contact-wide">Your Message *<textarea name="message" rows="4" maxlength="1500" required></textarea></label>
        </div>
        <div class="contact-submit"><button type="submit">Open Email Draft <span aria-hidden="true">→</span></button></div>
    </form>
    -->
</section>
