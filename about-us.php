<?php
$page = [
    'title'        => "About",
    'wf_page'      => '69b130c2cd53f6dbe6838efd',
    'route'        => '/about-us/',
    'nav_animated' => false,
];
require __DIR__ . '/includes/head.php';
?>
<style>
  .swiper-pagination-bullet {
    width: 30px !important;
    height: 3px !important;
    border-radius: 3rem !important;
    background: #f5f5ff;
  }
  @media (max-width: 480px) {
    .swiper-pagination-bullet {
      width: 20px !important; /* reduced width */
    }
  }
  .swiper-pagination-bullet.swiper-pagination-bullet-active {
    background: #152d53;
  }
</style>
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

</style></div><?php require __DIR__ . '/includes/nav.php'; ?><main class="main-wrapper"><div class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="a-hero-wrap"><div class="a-hero-left"><div class="a-hero-content"><div class="pill-wrap"><div class="text-color-color4"><div data-w-id="1b2303ec-f996-25be-b50d-d6c5921e178b" style="opacity:0" class="text-size-small">ABOUT US</div></div><h1 data-w-id="1b2303ec-f996-25be-b50d-d6c5921e178d" style="opacity:0" class="heading-style-h2">A Legacy of Integrity, Precision and Client Commitment</h1></div><p data-w-id="1b2303ec-f996-25be-b50d-d6c5921e178f" style="opacity:0" class="text-color-grey">For over six decades, M N Shah &amp; Co. has provided reliable audit, taxation and compliance solutions to businesses across India. We combine technical precision with practical insight to help our clients operate with confidence and clarity.</p></div><div data-w-id="1d368e54-2648-7281-916a-64d5afd186b6" style="opacity:0" class="a-hero-row"><div class="a-hero-item-wrap"><div class="a-hero-item"><div class="heading-style-h2">60+</div></div><div class="text-color-grey"><div>Years of Experience</div></div></div><div class="a-hero-item-wrap"><div class="a-hero-item"><div class="heading-style-h2">500+</div></div><div class="text-color-grey"><div>Clients Served</div></div></div></div><div data-w-id="810e77f4-515e-e675-506e-1aa482d6df00" style="opacity:0" class="a-hero-item"><div class="heading-style-h2">ICAI Registered Firm</div></div></div><img class="a-hero-right" src="/assets/images/69b13808156f7d823057dbbe_Container-92-.avif" alt="" style="opacity:0" sizes="(max-width: 950px) 100vw, 950px" data-w-id="86209b2d-5e5c-2bc3-f31c-2b69ec54bdcb" loading="lazy" srcset="/assets/images/69b13808156f7d823057dbbe_Container-92--p-500.avif 500w, /assets/images/69b13808156f7d823057dbbe_Container-92-.avif 950w"/></div></div></div></div></div><div class="section"><div class="padding-global"><div class="container-large"><div class="who-wrap is-top"><div class="pill-wrap"><h3 class="heading-style-h2 slide-bottom-15">Our Foundation &amp; Legacy</h3></div><div class="text-size-medium text-color-grey slide-bottom-15">Established in 1961, M N Shah &amp; Co. was founded by the late visionary, CA Mahendra N. Shah. A highly acclaimed academician and an outstanding professional, his intellectual rigor and ethical standards laid the bedrock of our firm. Throughout his distinguished career, he presented over 100 research papers at prestigious forums, including the ICAI and ICSI. Today, his unwavering commitment to repute and excellence remains our guiding force.</div></div></div></div></div><section class="section"><img class="banner-image grow-in-15" src="/assets/images/69b13d02f640f5cab2bcc8a7_Image-with-Play-Button.avif" alt="" sizes="(max-width: 2160px) 100vw, 2160px" loading="lazy" srcset="/assets/images/69b13d02f640f5cab2bcc8a7_Image-with-Play-Button-p-500.avif 500w, /assets/images/69b13d02f640f5cab2bcc8a7_Image-with-Play-Button-p-800.avif 800w, /assets/images/69b13d02f640f5cab2bcc8a7_Image-with-Play-Button-p-1080.avif 1080w, /assets/images/69b13d02f640f5cab2bcc8a7_Image-with-Play-Button.avif 2160w"/><div class="padding-global"><div class="container-large"><div class="div-block-18"><h2 class="heading-style-h3 text-weight-medium slide-bottom-15">A Multi-Disciplinary Ecosystem</h2><p class="text-size-medium text-color-grey slide-bottom-15">As the global business landscape has evolved, so have we. M N Shah &amp; Co. has expanded far beyond traditional accountancy, transforming into a comprehensive professional services hub. By integrating the expertise of Chartered Accountants, Company Secretaries, Cost Accountants, and Chartered Financial Analysts, we offer a 360-degree approach to business challenges.</p></div></div></div></section><div class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div id="w-node-_197b458c-6112-c4be-1b48-07d7514b0790-e6838efd" class="credentials-wrap"><div class="pill-wrap slide-bottom-15"><div class="text-color-color4"><div class="text-size-small">OUR APPROACH</div></div><h2 class="text-color-0d0d0d">Insight. Precision. Partnership.</h2></div><div class="credentials-wrap-r is-remove slide-bottom-15"><div class="text-size-regular">We are more than just service providers; we are strategic partners in your growth. At M N Shah &amp; Co., we merge our deep-rooted heritage with the ambitious aspirations of a growing firm, ensuring every client receives precise, dedicated, and forward-thinking solutions.</div></div></div></div></div></div></div><div class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="journey-grid"><div id="w-node-_2057c4f3-3cf5-16e2-a6fa-fbcc1c418614-e6838efd" class="journey-left"><div class="pill-wrap slide-bottom-15"><div class="text-color-color4"><div class="text-size-small">OUR JOURNEY</div></div><h2 class="text-color-0d0d0d">Growing with Trust and Consistency</h2></div><div class="text-color-grey slide-bottom-15">Established with a vision to provide dependable and ethical financial advisory services, the firm has grown steadily through client trust and consistent performance.</div></div><div id="w-node-dfbd8a51-21d9-1c4e-8d6e-0fcd0d918870-e6838efd" class="journey-col slide-bottom-15"><div class="journey-item is-1"><img src="/assets/images/69b14eb37ec563ddeae51a9a_fluent_form-20-regular.png" loading="lazy" alt="" class="journey_icon"/><div class="text-color-grey">Established with a focus on audit and taxation services</div></div><div class="journey-item is-1"><img src="/assets/images/69b14eb3a01c4d3838910d5a_marketeq_tax.png" loading="lazy" alt="" class="journey_icon"/><div class="text-color-grey">Expanded into GST and regulatory advisory following major reforms</div></div><div class="journey-item"><img src="/assets/images/69b14eb33198120c881e73e7_fluent_building-48-regular.png" loading="lazy" alt="" class="journey_icon"/><div class="text-color-grey">Strengthened industry expertise across SMEs, real estate and manufacturing</div></div><div class="journey-item"><img src="/assets/images/69b14eb3933685d41c1f5d4f_streamline-plump_ai-technology-spark.png" loading="lazy" alt="" class="journey_icon"/><div class="text-color-grey">Adopted technology-driven processes for improved efficiency and accuracy</div></div></div></div></div></div></div></div><div class="section_home-service"><div class="padding-global"><div class="container-large"><div class="padding-section-medium"><div class="home-service_top"><div class="slide-bottom-15"><p class="text-size-small text-color-grey">SERVICES</p><h2 class="heading-style-h2">Comprehensive Financial &amp; Compliance Solutions</h2></div><div class="home-service_right slide-bottom-15"><p class="text-size-regular text-color-grey">From routine compliance to strategic advisory, we support businesses at every stage of growth.</p></div></div><div class="home-service_grid"><div class="slide-bottom-15"><a href="/services/audit-assurances/" class="home-service_item is-2 w-inline-block"><h2 class="heading-style-h4 text-weight-medium">Audit &amp; Assurance</h2><p class="text-size-regular text-color-grey">Ensuring transparency, compliance, and stakeholder trust.</p></a></div><div class="slide-bottom-15"><a href="/services/corporate-tax/" class="home-service_item is-2 w-inline-block"><h2 class="heading-style-h4 text-weight-medium">Taxation</h2><p class="text-size-regular text-color-grey">Strategic planning, advisory, and regulatory compliance.</p></a></div><div class="slide-bottom-15"><a href="/services/specialized-advisory-business-support/" class="home-service_item is-2 w-inline-block"><h2 class="heading-style-h4 text-weight-medium">Corporate Advisory</h2><p class="text-size-regular text-color-grey">End-to-end support for Business Formation and Due Diligence.</p></a></div><div class="slide-bottom-15"><a href="/services/strategic-advisory-mentorship/" class="home-service_item is-2 w-inline-block"><h2 class="heading-style-h4 text-weight-medium">Strategic Finance</h2><p class="text-size-regular text-color-grey">Expertisein Mergers &amp; Acquisitions (M&amp;A), Business Restructuring, and Business Valuation.</p></a></div></div></div></div></div></div><div class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="leadership-wrap"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small slide-bottom-15">OUR LEADERSHIP</div></div><h2 class="text-color-0d0d0d slide-bottom-15">Experienced Professionals Guiding Every Engagement</h2><p class="text-size-regular text-color-grey slide-bottom-15">Building upon our strong foundation, the firm is today guided by the dynamic leadership of CA Chirag Shah. He is supported by a robust core leadership team of five specialized partners, each bringing deep domain expertise to head our various service departments.<br/><br/>Operating from our base in Ahmedabad, our firm&#x27;s footprint is powered by a dedicated and growing team. With a core strength of over 10 Chartered Accountants and a broader professional staff of 30–40 experts, we have the scale, agility, and bandwidth to handle complex engagements across diverse industries.</p></div><div class="div-block-19 slide-bottom-15"><div id="basic-swiper" class="swiper"><div class="swiper-wrapper"><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69eb0103c4b67b30b0e2b182_Profile-Image-11-.avif" loading="lazy" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">Late CA Mahendra N. Shah</div></div></div><div class="text-color-color4">Founding Partner (1934 – 2018)</div><div class="text-color-grey">A legendary figure in the Chartered Accountancy fraternity, with over 50 years of professional and academic contribution. His work in audit, taxation and education continues to shape the firm’s values and standards.</div></div></div></div><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69e75e675790828563ab3243_0a1ded9025dbd01240b38fbac4632bf1_Profile-Image-6-.png" loading="lazy" sizes="100vw" srcset="/assets/images/69e75e675790828563ab3243_0a1ded9025dbd01240b38fbac4632bf1_Profile-Image-6--p-500.png 500w, /assets/images/69e75e675790828563ab3243_0a1ded9025dbd01240b38fbac4632bf1_Profile-Image-6-.png 704w" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">CA Chirag M. Shah</div></div></div><div class="text-color-color4">Managing Partner</div><div class="text-color-grey">With over 35 years of experience, Chirag leads the firm with a strong focus on technical precision, corporate law expertise and professional ethics. He is also a respected contributor to professional publications and industry forums.</div></div></div></div><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69e75e68d865083799684206_Profile-Image-7-.png" loading="lazy" sizes="100vw" srcset="/assets/images/69e75e68d865083799684206_Profile-Image-7--p-500.png 500w, /assets/images/69e75e68d865083799684206_Profile-Image-7-.png 704w" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">CA Dhvanil C. Shah</div></div></div><div class="text-color-color4">Partner – Audit &amp; Assurance</div><div class="text-color-grey">Dhvanil represents the next generation of leadership, specialising in statutory audits, Ind AS implementation and corporate compliance. He works closely with businesses to ensure financial transparency and regulatory alignment.</div></div></div></div><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69e75e678baecb72c47982bf_Profile-Image-2-.png" loading="lazy" sizes="100vw" srcset="/assets/images/69e75e678baecb72c47982bf_Profile-Image-2--p-500.png 500w, /assets/images/69e75e678baecb72c47982bf_Profile-Image-2-.png 704w" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">CA Jayendra S. Pandit</div></div></div><div class="text-color-color4">Senior Partner – Direct Taxation</div><div class="text-color-grey">With over 45 years of experience, he specialises in direct taxation and advisory services across multiple sectors. His deep understanding of tax laws enables businesses to navigate complex regulatory frameworks effectively.</div></div></div></div><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69e75e678c2609b5cbf97b6a_54a3da0006e12a8035ebd8b850d1e327_Profile-Image-3-.png" loading="lazy" sizes="100vw" srcset="/assets/images/69e75e678c2609b5cbf97b6a_54a3da0006e12a8035ebd8b850d1e327_Profile-Image-3--p-500.png 500w, /assets/images/69e75e678c2609b5cbf97b6a_54a3da0006e12a8035ebd8b850d1e327_Profile-Image-3-.png 704w" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">CA Milan P. Shah</div></div></div><div class="text-color-color4">Senior Partner – Audit</div><div class="text-color-grey">With over 25 years of experience, Milan leads the firm’s audit practice with expertise in statutory audits, Ind AS and due diligence. He is known for his strong analytical approach and ability to manage complex assignments.</div></div></div></div><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69e75e675d8a00cb5aaebc1a_Profile-Image-4-.png" loading="lazy" sizes="100vw" srcset="/assets/images/69e75e675d8a00cb5aaebc1a_Profile-Image-4--p-500.png 500w, /assets/images/69e75e675d8a00cb5aaebc1a_Profile-Image-4-.png 704w" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">CA Madhukant T. Patel</div></div></div><div class="text-color-color4">Partner – Audit &amp; Compliance</div><div class="text-color-grey">With over four decades of experience, he specialises in statutory audits and company law matters. His work ensures strong governance practices and adherence to evolving regulatory requirements.</div></div></div></div><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69e75e674b42ef9ef8898ef3_728cdce591d116428275918f61172185_Profile-Image-5-.png" loading="lazy" sizes="100vw" srcset="/assets/images/69e75e674b42ef9ef8898ef3_728cdce591d116428275918f61172185_Profile-Image-5--p-500.png 500w, /assets/images/69e75e674b42ef9ef8898ef3_728cdce591d116428275918f61172185_Profile-Image-5-.png 704w" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">CA Jasmat Jidiya</div></div></div><div class="text-color-color4">Partner – Indirect Taxation</div><div class="text-color-grey">Jasmat leads the GST practice with a specialised focus on advisory, compliance and litigation. He supports businesses in managing indirect tax complexities and staying aligned with regulatory changes.</div></div></div></div><div class="swiper-slide"><div class="leadership-item"><img src="/assets/images/69eb014396a83020c891d6f9_Profile-Image-12-.avif" loading="lazy" alt="" class="leadership-image"/><div class="leadership-content"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d heading-style-h5">Chintan H. Shah</div></div></div><div class="text-color-color4">Advocate &amp; Tax Consultant</div><div class="text-color-grey">With over 25 years of experience in tax litigation, he specialises in appellate representation and strategic advisory. His expertise bridges accounting and legal interpretation for complex tax matters.</div></div></div></div></div></div></div><div class="flex-horizontal"><div id="swiper-pagination" class="div-block-20"></div><div class="hide-mobile-landscape"><div class="swiper-navigations"><div id="left-button" class="swiper-nav"><img src="/assets/images/69c26786d28dc513c570e483_Button.png" loading="lazy" alt="" class="image-main"/></div><div id="right-button" class="swiper-nav"><img src="/assets/images/69c2677276edab1eb1e77e6e_Button.png" loading="lazy" alt="" class="image-main"/></div></div></div></div></div></div></div></div></div><div class="section hide"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="values-wrap"><div id="w-node-_979b79f5-cc77-7a64-0119-504865bd21be-e6838efd" class="values-wrap-t"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small text-style-allcaps">Our Core Competencies</div></div><h2 class="text-color-0d0d0d">Comprehensive Financial &amp; Compliance Solutions</h2></div><div class="text-color-grey">Through flawless processes and innovative technology, we deliver specialized services across:</div></div><div class="about-competencies_grid"><div class="about-competencies_item"><h3 class="heading-style-h4">Audit &amp; Assurance</h3><p class="text-size-regular text-color-grey">Ensuring transparency, compliance, and stakeholder trust.</p></div><div class="about-competencies_item"><h3 class="heading-style-h4">Taxation</h3><p class="text-size-regular text-color-grey">Strategic planning, advisory, and regulatory compliance.</p></div><div class="about-competencies_item"><h3 class="heading-style-h4">Corporate Advisory</h3><p class="text-size-regular text-color-grey">End-to-end support for Business Formation and Due Diligence.</p></div><div class="about-competencies_item"><h3 class="heading-style-h4">Strategic Finance</h3><p class="text-size-regular text-color-grey">Expertisein Mergers &amp; Acquisitions (M&amp;A), Business Restructuring, and Business Valuation.</p></div></div></div></div></div></div></div><div class="section"><div class="padding-global"><div class="container-large"><div class="padding-section-medium"><h2 class="heading-style-h2 slide-bottom-15">Team Members</h2><div class="about-team_list"><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Alvina Maniar</h3></div><div><p class="text-size-large text-weight-medium">Senior Associate – Direct Tax &amp; International Compliance</p></div><div><p>Manages tax compliance, return filings and advisory for domestic and NRI clients.</p></div></div><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Hemal N. Rathod</h3></div><div><p class="text-size-large text-weight-medium">Senior Associate – Capital Markets &amp; Financial Advisory</p></div><div><p>Specialises in IPO advisory, Ind AS implementation and strategic financial planning.</p></div></div><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Chintan V. Janani</h3></div><div><p class="text-size-large text-weight-medium">Senior Associate – Audit &amp; Financial Systems</p></div><div><p>Supports statutory audits and integrates financial processes with modern ERP systems.</p></div></div><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Krupaba Parmar</h3></div><div><p class="text-size-large text-weight-medium">Senior Associate – Audit &amp; Assurance</p></div><div><p>Handles statutory audits for corporate entities with a focus on compliance and reporting accuracy.</p></div></div><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Kuldip Bharga</h3></div><div><p class="text-size-large text-weight-medium">Associate – Audit &amp; Ind AS</p></div><div><p>Assists in statutory audits and Ind AS implementation for corporate clients.</p></div></div><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Smit Shah</h3></div><div><p class="text-size-large text-weight-medium">Associate – Audit &amp; Banking Compliance</p></div><div><p>Focuses on statutory audits for private and listed companies along with concurrent bank audits.</p></div></div><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Funny Patel</h3></div><div><p class="text-size-large text-weight-medium">Associate – Indirect Tax (GST)</p></div><div><p>Manages GST compliance, return filings and audit support for diverse businesses.</p></div></div><div class="about-team_list-item slide-bottom-15"><div class="about-team_list-profile"><img src="/assets/images/69c4f0ada301227729faceea_Image.avif" loading="lazy" alt="" class="about-team_list-img"/><h3 class="heading-style-h4 text-weight-medium text-color-primary">CA Chirag Lohar</h3></div><div><p class="text-size-large text-weight-medium">Associate – Direct Tax &amp; Litigation Support</p></div><div><p>Handles income tax filings and supports clients in assessment and appellate proceedings.</p></div></div></div></div></div></div></div><div class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="values-wrap"><div id="w-node-_664199ba-01e4-8775-55ed-62c491a7c025-e6838efd" class="values-wrap-t"><div class="pill-wrap slide-bottom-15"><div class="text-color-color4"><div class="text-size-small">OUR VALUES</div></div><h2 class="text-color-0d0d0d">Principles That Define Our Work</h2></div><div class="text-color-grey slide-bottom-15">Integrity, precision and proactive advisory form the foundation of our practice. We maintain the highest professional standards while building long-term partnerships based on trust and transparency.</div></div><div class="values-grid"><div class="values-item-wrap slide-bottom-15"><div class="values-item"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Integrity</div></div></div><div class="text-color-grey">We uphold transparency, confidentiality and ethical standards in every engagement.</div></div><div class="values-divider"></div><div class="values-item"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Proactive Advisory</div></div></div><div class="text-color-grey">We anticipate regulatory developments and guide clients before challenges arise.</div></div></div><div class="values-item-wrap slide-bottom-15"><div class="values-item"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Precision</div></div></div><div class="text-color-grey">Accuracy and attention to detail form the foundation of our work.</div></div><div class="values-divider"></div><div class="values-item"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Long-Term Partnerships</div></div></div><div class="text-color-grey">We prioritize sustained relationships built on trust and measurable value.</div></div></div><img src="/assets/images/69b15ce88d5823fb0086d7e0_Image-Container.avif" loading="lazy" alt="" class="values-img slide-bottom-15"/></div></div></div></div></div></div><div class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div id="w-node-_3b9894b1-6e00-9ca3-7d9d-89aede324020-e6838efd" class="credentials-wrap"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small slide-bottom-15">CREDENTIALS</div></div><h2 class="text-color-0d0d0d slide-bottom-15">Registered. Recognized. Committed.</h2></div><div class="credentials-wrap-r slide-bottom-15"><div>M N Shah &amp; Co. is a peer reviewed Chartered Accountancy firm registered with the Institute of Chartered Accountants of India (ICAI).<br/>‍<br/>The firm is empaneled with the Comptroller and Auditor General of India (C&amp;AG) for government and public sector audits and is classified as a MEF Category II firm, reflecting its professional experience and audit capabilities</div><div class="credentials-flex"><div class="text-weight-medium"><div>105775W</div></div><div class="text-size-tiny"><div class="text-color-grey">ICAI Registration Number</div></div></div></div></div></div></div></div></div><div class="section hide"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div id="w-node-_1eac241d-b747-e048-1de8-044d20f56941-e6838efd" class="industrries_wrap"><div class="industries_left"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small">INDUSTRIES SERVED</div></div><h2 class="text-color-0d0d0d">Serving Diverse Business Sectors</h2><div class="text-color-grey">We work with businesses across real estate, manufacturing, trading, e-commerce, SMEs and professional services.<br/>Our sector-specific understanding enables us to provide relevant, practical and compliant financial solutions tailored to each industry.</div></div><div class="industries_divider"></div><div class="insustries-item-wrap"><div class="industries-item"><img src="/assets/images/69b16aff086e18261e4f9993_Frame-44-.png" loading="lazy" alt="" class="industries_icon"/><div class="text-color-color4"><div class="text-size-xmedium">Real Estate &amp; Construction</div></div></div><div class="industries-item"><img src="/assets/images/69b16b699badb5a6a747cd5a_Frame-45-.png" loading="lazy" alt="" class="industries_icon"/><div class="text-color-color4"><div class="text-size-xmedium">Manufacturing &amp; Trading</div></div></div><div class="industries-item"><img src="/assets/images/69b16b69b39ce08fc4d69b87_Frame-46-.png" loading="lazy" alt="" class="industries_icon"/><div class="text-color-color4"><div class="text-size-xmedium">E-commerce &amp; Startups</div></div></div><div class="industries-item"><img src="/assets/images/69b16b69060a949b342e0986_Frame-47-.png" loading="lazy" alt="" class="industries_icon"/><div class="text-color-color4"><div class="text-size-xmedium">SMEs &amp; Family-Owned Businesses</div></div></div><div class="industries-item"><img src="/assets/images/69b16b69071b52d9450811d5_Frame-48-.png" loading="lazy" alt="" class="industries_icon"/><div class="text-color-color4"><div class="text-size-xmedium">Professional Services</div></div></div></div></div><div class="industries_image-wrap"><img src="/assets/images/69b1686ef2100e9060ff42e0_2fa6b41b66379cba33c34fa21a461f9e_Image-Container-1-.avif" loading="lazy" alt="" class="industries_image is-1"/><img src="/assets/images/69b168ededdc8dc119b8e51f_Image-Frame-1-.avif" loading="lazy" alt="" class="industries_image"/></div></div></div></div></div></div><div class="z-index-1"><div class="z-index-2"><section class="section"><div class="padding-global"><div class="container-large"><div class="cta-wrap"><div class="cta-content"><div class="pill-wrap"><div class="text-style-allcaps"><div class="text-size-small slide-bottom">Start the Conversation</div></div><h1 class="heading-style-h2 slide-bottom">Partner with Trusted Chartered Accountants</h1></div><p class="slide-bottom">Let us help you navigate taxation, compliance and financial planning with confidence.</p></div><div class="hero-cta-wrp slide-bottom-15"><a data-wf--cta---primary--variant="primary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="/contact/#form" class="primary-cta w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f w-inline-block"><div>Schedule a Consultation</div><div class="cta-icon w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div></div></div></div></section></div><img loading="lazy" src="/assets/images/69b1311a270c0a9ef1177b71_Background-Image-3-.avif" alt="" sizes="(max-width: 2160px) 100vw, 2160px" srcset="/assets/images/69b1311a270c0a9ef1177b71_Background-Image-3--p-500.avif 500w, /assets/images/69b1311a270c0a9ef1177b71_Background-Image-3--p-800.avif 800w, /assets/images/69b1311a270c0a9ef1177b71_Background-Image-3--p-1080.avif 1080w, /assets/images/69b1311a270c0a9ef1177b71_Background-Image-3--p-1600.avif 1600w, /assets/images/69b1311a270c0a9ef1177b71_Background-Image-3--p-2000.avif 2000w, /assets/images/69b1311a270c0a9ef1177b71_Background-Image-3-.avif 2160w" class="background-image"/></div><?php require __DIR__ . '/includes/footer.php'; ?></main></div><script src="/assets/js/jquery-3.5.1.min.dc5e7f18c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.36b8fb49256177c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.5aaf8a1a22b05d61.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.b1f2403021edb137.js" type="text/javascript"></script><script src="/assets/js/webflow.aee9eee8.478fe2cfc216f26e.js" type="text/javascript"></script><script src="/assets/js/lenis.min.js"></script>
<!-- [Attributes by Finsweet] Disable scrolling -->
<script defer src="/assets/js/scrolldisable.js"></script>

<script>
  const lenis = new Lenis({
    autoRaf: true,
  });
</script><script src="/assets/js/swiper-bundle.min.js"></script>
<script>
  var mySwiper = new Swiper('#basic-swiper', {
    slidesPerView: 2,
    slidesPerGroup: 1,
    spaceBetween: 32,
    grabCursor: true,
    allowTouchMove: true,
    navigation: {
      nextEl: '#right-button',
      prevEl: '#left-button',
    },
    pagination: {
      el: '#swiper-pagination',
      clickable: true,
    },

    breakpoints: {
      0: {
        /* when window >=0px - webflow mobile landscape/portriat */ slidesPerView: 1.1,
        slidesPerGroup: 1,
        spaceBetween: 20,
      },
      480: {
        /* when window >=0px - webflow mobile landscape/portriat */ slidesPerView: 1.25,
        slidesPerGroup: 1,
        spaceBetween: 20,
      },
      767: {
        /* when window >= 767px - webflow tablet */ slidesPerView: 2,
        slidesPerGroup: 1,
        spaceBetween: 20,
      },
      992: {
        /* when window >= 988px - webflow desktop */ slidesPerView: 3,
        slidesPerGroup: 1,
        spaceBetween: 32,
      },
    },
  });
</script></body>
</html>
