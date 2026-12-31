<div class="owner-tools col-lg-10 offset-lg-1">
    <h1>{lang 'Tools and support for site owners'}</h1>
    <p>{lang 'The core is free. You can run your site without buying a module or a support plan.'}</p>

    {manual_include 'buyer_help.inc.tpl'}

    <div class="row">
        <div class="col-md-6">
            <h2>{lang 'Included for free'}</h2>
            {if $can_use_studio}
                <p>{lang 'Preview your signup page at phone and desktop sizes. Save a draft while visitors see your current design.'}</p>
                <p><a class="btn btn-default" href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'studio') }}">{lang 'Open Design Studio'}</a></p>
            {/if}
            <p><a href="{software_forum_url}" target="_blank" rel="noopener noreferrer">{lang 'Ask the community for free'}</a></p>
        </div>
        <div class="col-md-6">
            {manual_include 'module_options.inc.tpl'}
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-body">
            <h2>{lang 'Monthly maintainer support'}</h2>
            <p>{lang 'Benefits vary by tier. Choose priority support for a technical question or a monthly call to review your site.'}</p>
            <details class="s_bMarg">
                <summary class="fw-semibold">{lang 'Prepare a site review for free'}</summary>
                <p>{lang 'Share totals only. Keep member details private.'}</p>
                <ul>
                    <li><a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}">{lang 'What still needs attention before I invite members?'}</a></li>
                    <li><a href="{{ $design->url(PH7_ADMIN_MOD, 'main', 'stat') }}#site-statistics-title">{lang 'How many people joined in the last seven days?'}</a></li>
                    {if $is_payment_enabled}
                        <li><a href="{{ $design->url('payment', 'admin', 'membershiplist') }}#membership-expiries">{lang 'Which memberships expire in the next seven days?'}</a></li>
                    {/if}
                </ul>
            </details>
            <p>{lang 'Need help building a custom feature?'} <a href="https://ph7builder.com/services/custom-development/" target="_blank" rel="noopener noreferrer">{lang 'Hire Pierre-Henry'}</a></p>
            <p><strong>{lang 'Priority support'}</strong><br />
                {lang 'Ask a technical question or discuss a feature request directly with the maintainer.'}</p>
            <p><strong>{lang 'One-to-one review'}</strong><br />
                {lang 'Use a 45-minute monthly call to choose one change. For example, decide how to help new members get their first reply, then review the results next month.'}</p>
            <p><a class="btn btn-primary" href="https://github.com/sponsors/pH-7" target="_blank" rel="noopener noreferrer">{lang 'See monthly plans on GitHub'}</a></p>
            <p><small>{lang 'Check the price and benefits on GitHub before confirming. Plans renew monthly until you cancel. Your site keeps working if you stop.'}</small></p>
            <p><a href="https://github.com/pH-7" target="_blank" rel="noopener noreferrer">{lang 'Manage your sponsorship'}</a> {lang 'Select Sponsoring on the profile to change or cancel.'}</p>
        </div>
    </div>

    <details class="s_tMarg">
        <summary class="fw-semibold">{lang 'Make a voluntary contribution'}</summary>
        {manual_include 'donation_form.inc.tpl'}
    </details>
</div>
