{* Before launch, replace this starter notice with the operator's disclosures. See docs/LAUNCH_CHECKLIST.md. *}
<p>For questions about your personal data on {site_name}, email <a href="mailto:{admin_email}">{admin_email}</a>.</p>

<h2>What you share</h2>
<p>We use your registration details to create and secure your account. Your profile, preferences and photos help people find you. Check who can see your information before posting. Details such as who you want to meet can reveal sensitive information about you.</p>
<p>Messages go to the people you choose. If you report abuse, moderators may need to review the reported content. When you buy a membership, we use payment records to manage your access and resolve billing questions.</p>

<h2>Cookies and analytics</h2>
<p>Essential cookies support sign-in, security and site preferences. If optional analytics are available, you can allow or reject them in Cookie settings at the bottom of the page. You can change your mind there at any time. After you reject analytics, new pages will no longer load the optional analytics code.</p>

<h2>Your choices and rights</h2>
{if $is_user_auth}
    <ul>
        <li><a href="{{ $design->url('user','setting','edit') }}">{lang 'Edit Profile'}</a></li>
        <li><a href="{{ $design->url('user','setting','privacy') }}">{lang 'Privacy Settings'}</a></li>
        <li><a href="{{ $design->url('user','setting','notification') }}">{lang 'Notifications'}</a></li>
    </ul>
{/if}
<p>To request a copy of your data, correct or erase it, restrict its use, object to processing or request a portable copy, email <a href="mailto:{admin_email}">{admin_email}</a>. Which rights apply depends on how we use your information and the law that applies to you. Please do not send your password.</p>
<p>Where we rely on consent, you can withdraw it at any time. You can object to direct marketing at any time. You can also lodge a complaint with a data protection authority.</p>
