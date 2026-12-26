<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Privacy policy | VPS Global School, Noida', 'desc' => 'How VPS Global School collects, uses and protects the details you share on this website.', 'path' => 'privacy.php', 'nav' => '', 'h1' => 'Privacy Policy', 'sub' => 'How we collect, use and protect the information you share.'];
require __DIR__ . '/includes/policy-open.php';
?>
<h2>PRIVACY POLICY</h2>
<ol>
  <li>School recognizes the importance of maintaining your privacy. We value your privacy and appreciate your trust in us. This Policy describes how we treat user information we collect on school official website, other online and offline sources.</li>
  <li>This Privacy Policy applies to current and former visitors to our website and to our online customers. By visiting and/or using our website, you agree to this Privacy Policy.</li>
  <li>Information we collect:
    <ul>
      <li>Contact information: We might collect your name, email, mobile number, phone number, street, city, state, pin code, country and ip address.</li>
      <li>Information you post: We collect information you post in a public space on our website or on a third-party social media site belonging to school.</li>
      <li>Demographic information: We may collect demographic information about you or any other information provided by you during the use of our website. We might collect this as a part of a survey also.</li>
      <li>Other information: If you use our website, we may collect information about your IP address and the browser you&rsquo;re using. We might look at what site you came from, duration of time spent on our website, pages accessed or what site you visit when you leave us. We might also collect the type of mobile device you are using, or the version of the operating system your computer or device is running.</li>
      <li>We collect information in different ways: We collect information directly from you when you fill any online application or request/inquiry forms that we include in our website or social media handles. We also collect information if you post a comment on our websites or ask us a question through phone or email.</li>
      <li>We collect information from you passively: We use tracking tools like Google Analytics, Google Webmaster, browser cookies and web beacons for collecting information about your usage of our website.</li>
      <li>We get information about you from third parties: For example, if you use an integrated social media feature on our websites. The third-party social media site will give us certain information about you. This could include your name and email address.</li>
    </ul>
  </li>
  <li>Use of your personal information: We use information to contact you. We might use the information you provide to contact you for promotional purposes.
    <ul>
      <li>We use information to respond to your requests or questions. We might use your information to confirm your application, if you have applied for any of our courses online. We use information to improve our admission services. We might use your information to customize your experience with us. This could include displaying content based upon your preferences.</li>
      <li>We use information to send you transactional communications. We might send you relevant emails or SMS.</li>
      <li>We use information for security purposes. We may use information to protect our organization, our human resources, or our websites.</li>
      <li>We use information for our marketing purposes.</li>
      <li>We use information as otherwise permitted by law.</li>
    </ul>
  </li>
  <li>Email Opt-Out: You can opt out of receiving our marketing emails. To stop receiving our promotional emails, please email <a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a>. It may take about ten days to process your request.</li>
  <li>Third party sites: If you click on one of the links to third party websites, you may be taken to websites we do not control. This policy does not apply to the privacy practices of those websites. Read the privacy policy of other websites carefully. We are not responsible for these third-party sites.</li>
  <li>Jurisdiction: If you choose to visit the website, your visit and any dispute over privacy is subject to this Policy and the website&rsquo;s terms of use. In addition to the foregoing, any disputes arising under this Policy shall be governed by the laws of India.</li>
  <li>Grievance or queries: If you have any questions about this Policy or other privacy concerns, you can also email us at <a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a>. Updates to this policy &mdash; This Privacy Policy was last updated on 01-01-2022. From time to time we may change our privacy practices. We will notify you of any material changes to this policy as required by law. We will also post an updated copy on our website. Please check our site periodically for updates.</li>
</ol>
<?php require __DIR__ . '/includes/policy-close.php'; ?>
