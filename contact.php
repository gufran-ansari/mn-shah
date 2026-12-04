<?php
$page = [
    'title'        => "Contact",
    'wf_page'      => '69b107be6d2f9e0421a75ebe',
    'route'        => '/contact/',
    'nav_animated' => false,
];
require __DIR__ . '/includes/head.php';
?>
<?php if (isset($_GET['sent'])): ?><style>#email-form{display:none}.w-form-done{display:block}</style><?php elseif (isset($_GET['error'])): ?><style>.w-form-fail{display:block}</style><?php endif; ?>
</head>
<body><div class="page-wrapper"><div class="global-styles w-embed"><style>

/* Make text look crisper and more legible in all browsers */
body {
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  font-smoothing: antialiased;
  text-rendering: optimizeLegibility;
}

/* Focus state style for keyboard navigation for the focusable elements */
*[tabindex]:focus-visible,
  input[type="file"]:focus-visible {
   outline: 0.125rem solid #4d65ff;
   outline-offset: 0.125rem;
}

/* Set color style to inherit */
.inherit-color * {
    color: inherit;
}

/* Get rid of top margin on first element in any rich text element */
.w-richtext > :not(div):first-child, .w-richtext > div:first-child > :first-child {
  margin-top: 0 !important;
}

/* Get rid of bottom margin on last element in any rich text element */
.w-richtext>:last-child, .w-richtext ol li:last-child, .w-richtext ul li:last-child {
	margin-bottom: 0 !important;
}


/* Make sure containers never lose their center alignment */
.container-medium,.container-small, .container-large {
	margin-right: auto !important;
  margin-left: auto !important;
}

/* 
Make the following elements inherit typography styles from the parent and not have hardcoded values. 
Important: You will not be able to style for example "All Links" in Designer with this CSS applied.
Uncomment this CSS to use it in the project. Leave this message for future hand-off.
*/
/*
a,
.w-input,
.w-select,
.w-tab-link,
.w-nav-link,
.w-dropdown-btn,
.w-dropdown-toggle,
.w-dropdown-link {
  color: inherit;
  text-decoration: inherit;
  font-size: inherit;
}
*/

/* Apply "..." after 3 lines of text */
.text-style-3lines {
	display: -webkit-box;
	overflow: hidden;
	-webkit-line-clamp: 3;
	-webkit-box-orient: vertical;
}

/* Apply "..." after 2 lines of text */
.text-style-2lines {
	display: -webkit-box;
	overflow: hidden;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
}

/* These classes are never overwritten */
.hide {
  display: none !important;
}

@media screen and (max-width: 991px) {
    .hide, .hide-tablet {
        display: none !important;
    }
}
  @media screen and (max-width: 767px) {
    .hide-mobile-landscape{
      display: none !important;
    }
}
  @media screen and (max-width: 479px) {
    .hide-mobile{
      display: none !important;
    }
}
 
.margin-0 {
  margin: 0rem !important;
}
  
.padding-0 {
  padding: 0rem !important;
}

.spacing-clean {
padding: 0rem !important;
margin: 0rem !important;
}

.margin-top {
  margin-right: 0rem !important;
  margin-bottom: 0rem !important;
  margin-left: 0rem !important;
}

.padding-top {
  padding-right: 0rem !important;
  padding-bottom: 0rem !important;
  padding-left: 0rem !important;
}
  
.margin-right {
  margin-top: 0rem !important;
  margin-bottom: 0rem !important;
  margin-left: 0rem !important;
}

.padding-right {
  padding-top: 0rem !important;
  padding-bottom: 0rem !important;
  padding-left: 0rem !important;
}

.margin-bottom {
  margin-top: 0rem !important;
  margin-right: 0rem !important;
  margin-left: 0rem !important;
}

.padding-bottom {
  padding-top: 0rem !important;
  padding-right: 0rem !important;
  padding-left: 0rem !important;
}

.margin-left {
  margin-top: 0rem !important;
  margin-right: 0rem !important;
  margin-bottom: 0rem !important;
}
  
.padding-left {
  padding-top: 0rem !important;
  padding-right: 0rem !important;
  padding-bottom: 0rem !important;
}
  
.margin-horizontal {
  margin-top: 0rem !important;
  margin-bottom: 0rem !important;
}

.padding-horizontal {
  padding-top: 0rem !important;
  padding-bottom: 0rem !important;
}

.margin-vertical {
  margin-right: 0rem !important;
  margin-left: 0rem !important;
}
  
.padding-vertical {
  padding-right: 0rem !important;
  padding-left: 0rem !important;
}

</style></div><?php require __DIR__ . '/includes/nav.php'; ?><main class="main-wrapper"><div data-wf--section-hero--variant="base" class="hero-section"><section class="section"><div class="padding-global"><div class="container-large"><div class="hero-wrp"><div class="hero_content"><div class="pill-wrap"><div data-w-id="f5026a43-66e3-7145-5009-10e8543ca114" class="text-color-color4"><div class="text-size-small">CONTACT US</div></div><h1 data-w-id="f5026a43-66e3-7145-5009-10e8543ca117" class="heading-style-h2">Get in Touch with Our Experts</h1></div><div data-w-id="1ef46c8c-9d15-46f4-5249-04ba03f898cb" class="hero_content-summary"><p>Whether you require assistance with audit, taxation, GST compliance or corporate advisory, our team is ready to guide you with clarity and professionalism.<br/>‍<br/>Reach out to schedule a consultation or discuss your requirements with us directly.</p></div></div><div data-w-id="f5026a43-66e3-7145-5009-10e8543ca11b" class="hero-cta-wrp"><a data-wf--cta---primary--variant="primary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="#" class="primary-cta w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f w-inline-block"><div>Schedule Consultation</div><div class="cta-icon w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div></div></div></div></section><section class="section"><div class="padding-section-medium padding-bottom"><img loading="lazy" src="/assets/images/69cf2533af059784e253ae33_1.png" alt="" sizes="(max-width: 2160px) 100vw, 2160px" srcset="/assets/images/69cf2533af059784e253ae33_1-p-500.png 500w, /assets/images/69cf2533af059784e253ae33_1-p-800.png 800w, /assets/images/69cf2533af059784e253ae33_1-p-1080.png 1080w, /assets/images/69cf2533af059784e253ae33_1.png 1440w" class="banner-image grow-in-15"/></div></section></div><div class="sticky-wrap"><div id="form" class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="consultation_wrap"><div class="hero_content"><div class="pill-wrap slide-bottom-15"><div class="text-color-color4"><div class="text-size-small">CONSULTATION REQUEST</div></div><h1 class="heading-style-h2">Schedule a Consultation</h1></div><div class="hero_content-summary"><p class="text-color-grey slide-bottom-15">Whether you require assistance with audit, taxation, GST compliance or corporate advisory, our team is ready to guide you with clarity and professionalism.<br/><br/><span class="text-color-343434">Reach out to schedule a consultation or discuss your requirements with us directly.</span></p></div></div><div class="z-index-1"><div class="slide-bottom-15"><div class="hero_content-form w-form"><form id="email-form" name="email-form" data-name="Email Form" method="post" action="/forms/contact.php" data-ajax-form class="hero_content-form-flex" data-wf-page-id="69b107be6d2f9e0421a75ebe" data-wf-element-id="6d998463-72b3-a60c-1418-762f56de0194"><?= form_hidden_fields() ?><div class="hero_content-form-row"><p class="text-size-regular text-color-grey text-weight-medium">Full Name*</p><input class="hero_content-form-input w-input" maxlength="256" name="Full-Name" data-name="Full Name" placeholder="" type="text" id="Full-Name" required=""/></div><div class="hero_content-form-row"><p class="text-size-regular text-color-grey text-weight-medium">Company Name</p><input class="hero_content-form-input w-input" maxlength="256" name="Company-Name" data-name="Company Name" placeholder="" type="text" id="Company-Name"/></div><div class="hero_content-form-row"><p class="text-size-regular text-color-grey text-weight-medium">Email Address*</p><input class="hero_content-form-input w-input" maxlength="256" name="Email-Address" data-name="Email Address" placeholder="" type="email" id="Email-Address" required=""/></div><div class="hero_content-form-row"><p class="text-size-regular text-color-grey text-weight-medium">Phone Number*</p><input class="hero_content-form-input w-input" maxlength="256" name="Phone" data-name="Phone" placeholder="" type="tel" id="Phone" required=""/></div><div class="z-index-1"><div class="hero_content-form-row"><p class="text-size-regular text-color-grey text-weight-medium">Service Required</p><div data-hover="false" data-delay="0" fs-selectcustom-hideinitial="true" fs-selectcustom-element="dropdown" class="hero_content-form-input is-drop w-dropdown"><div class="hero_content-form-input is-drop w-dropdown-toggle"><div class="icon-2 w-icon-dropdown-toggle"></div><div class="hero_content-form-input">Dropdown</div></div><nav class="dropdown-list-2 w-dropdown-list"><a href="#" class="drop-link w-dropdown-link">Link 1</a><select id="Services" name="Services" data-name="Services" class="hide w-select"><option value=""></option><option value="Audit &amp; Assurance Services">Audit &amp; Assurance Services</option><option value="Corporate Tax">Corporate Tax</option><option value="TDS Advisory &amp; Compliance Services">TDS Advisory &amp; Compliance Services</option><option value="Individuals, Firms &amp; Trusts">Individuals, Firms &amp; Trusts</option><option value="Indirect Tax &amp; GST Services">Indirect Tax &amp; GST Services</option><option value="ROC &amp; Company Secretarial Services">ROC &amp; Company Secretarial Services</option><option value="SEBI &amp; Capital Markets Advisory">SEBI &amp; Capital Markets Advisory</option><option value="RBI &amp; FEMA Advisory Services">RBI &amp; FEMA Advisory Services</option><option value="Mergers &amp; Acquisitions (M&amp;A) Advisory">Mergers &amp; Acquisitions (M&amp;A) Advisory</option><option value="Specialized Advisory &amp; Business Support">Specialized Advisory &amp; Business Support</option><option value="Strategic Advisory &amp; Mentorship">Strategic Advisory &amp; Mentorship</option><option value="Valuation Advisory Services">Valuation Advisory Services</option><option value="Governance, Risk &amp; Compliance (GRC)">Governance, Risk &amp; Compliance (GRC)</option><option value="Virtual CFO &amp; Strategic Finance">Virtual CFO &amp; Strategic Finance</option></select></nav></div></div></div><div class="hero_content-form-row"><p class="text-size-regular text-color-grey text-weight-medium">Message</p><textarea placeholder="" maxlength="5000" id="Message" name="Message" data-name="Message" class="hero_content-form-input is-text-area w-input"></textarea></div><input type="submit" data-wait="Please wait..." class="primary-cta is-center w-button" value="Schedule a Consultation"/></form><div class="w-form-done"><div>Thank you! Your submission has been received!</div></div><div class="w-form-fail"><div>Oops! Something went wrong while submitting the form.</div></div></div></div></div></div></div></div></div></div><div class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div><div class="hero_content"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small slide-bottom-15">CONTACT INFORMATION</div></div><h2 class="heading-style-h2 slide-bottom-15">Reach Us Directly or Visit Our Office</h2></div><div class="hero_content-summary"><p class="text-color-grey text-align-left slide-bottom-15">You may contact us using the details below during business hours, or schedule an in-person consultation at our office.<br/>We recommend booking an appointment in advance to ensure dedicated time with our advisors.</p></div></div><div class="contact-map_information"><div class="contact-map_information-flex"><div class="contact-map_information-item slide-bottom-15"><div class="contact-map_item"><img src="/assets/images/69cf26139b62a57283528972_location_on_FILL1_wght400_GRAD0_opsz48-1-1.png" loading="lazy" alt="" class="contact-map_item-icon"/><div class="text-size-regular text-color-grey">Location</div></div><p class="text-size-medium text-weight-medium">201, Pinnacle Business Park, Corporate Road, Ahmedabad - 380015</p></div><a href="tel:+9107929705151" class="contact-map_information-item w-inline-block slide-bottom-15"><div class="contact-map_item"><img src="/assets/images/69cf281022e69ec6cc4fd7a6_call_FILL1_wght400_GRAD0_opsz48-2.png" loading="lazy" alt="" class="contact-map_item-icon"/><div class="text-size-regular text-color-grey">Phone number</div></div><div class="text-color-0d0d0d"><p class="text-size-medium text-weight-medium">+91 079 2970 5151 / 52</p></div></a><a href="mailto:office@mnshahca.com" class="contact-map_information-item w-inline-block slide-bottom-15"><div class="contact-map_item"><img src="/assets/images/69cf2810d3a7b2f6d09d00eb_mail_FILL1_wght400_GRAD0_opsz48-2-1.png" loading="lazy" alt="" class="contact-map_item-icon"/><div class="text-size-regular text-color-grey">Email Address</div></div><div class="text-color-0d0d0d"><p class="text-size-medium text-weight-medium">office@mnshahca.com</p></div></a></div></div><div class="mapembed w-embed w-iframe"><iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d14689.807561363099!2d72.5056474!3d23.0071745!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x9bc1650407276d46!2sMAHENDRA+N.+SHAH+%26+CO.!5e0!3m2!1sen!2sin!4v1552991724790" width="100%" height="400" frameborder="0" style="border:1px #ccc solid;" allowfullscreen=""></iframe></div></div></div></div></div></div><div><div class="padding-global"><div class="container-large"><div class="padding-section-medium"><div class="consultation_wrap is-remove"><div class="hero_content slide-bottom-15"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small">Build Your Career with Us</div></div><h1 class="heading-style-h2">Build Your Career with Us</h1></div></div><div class="div-block-14 slide-bottom-15"><p class="text-size-regular">We welcome dedicated professionals who are committed to integrity, precision and continuous learning.<br/><br/>If you are interested in working with M N Shah &amp; Co., please review our current openings or submit your resume for consideration.</p><div class="div-block-15"><a data-wf--cta---primary--variant="primary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="https://www.linkedin.com/company/mahendranshahandco/jobs/" target="_blank" class="primary-cta w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f w-inline-block"><div>View Current Openings</div><div class="cta-icon w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div></div></div></div></div></div></div><?php require __DIR__ . '/includes/footer.php'; ?></div></main></div><script src="/assets/js/jquery-3.5.1.min.dc5e7f18c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.36b8fb49256177c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.5aaf8a1a22b05d61.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.b1f2403021edb137.js" type="text/javascript"></script><script src="/assets/js/webflow.f42c7c36.029a80581e8ad988.js" type="text/javascript"></script><script src="/assets/js/lenis.min.js"></script>
<!-- [Attributes by Finsweet] Disable scrolling -->
<script defer src="/assets/js/scrolldisable.js"></script>

<script>
  const lenis = new Lenis({
    autoRaf: true,
  });
</script><!-- [Attributes by Finsweet] Custom Form Select -->
<script defer src="/assets/js/selectcustom.js"></script><script src="/assets/js/contact-form.js"></script>
</body>
</html>
