<div class="col-md-8 col-md-offset-2 offset-md-2">
    <h1>{lang 'Monthly support for site owners'}</h1>
    <p>{lang 'Sponsorship is optional. Your site and all free features keep working if you cancel.'}</p>
    <p><a href="{software_forum_url}" target="_blank" rel="noopener noreferrer">{lang 'Ask the community for free'}</a></p>

    <div class="panel panel-default">
        <div class="panel-body">
            <h2>{lang 'Compare monthly sponsorship tiers'}</h2>
            <p>{lang 'Benefits vary by tier. Choose a tier that lists the help you need.'}</p>
            <p><strong>{lang 'Priority support'}</strong><br />
                {lang 'Ask a technical question or discuss a feature request directly with the maintainer.'}</p>
            <p><strong>{lang 'One-to-one review'}</strong><br />
                {lang 'Use a 45-minute monthly call to choose one change. For example, decide how to help new members get their first reply, then review the results next month.'}</p>
            <p><a class="btn btn-primary text-wrap" href="https://github.com/sponsors/pH-7" target="_blank" rel="noopener noreferrer">{lang 'See monthly plans on GitHub'}</a></p>
            <p><small>{lang 'Choose Monthly and check the price and benefits on GitHub before confirming. Plans renew monthly until you cancel.'}</small></p>
            <p><a href="https://github.com/pH-7" target="_blank" rel="noopener noreferrer">{lang 'Manage your sponsorship'}</a> {lang 'Select Sponsoring on the profile to change or cancel.'}</p>
        </div>
    </div>

    <details class="s_tMarg">
        <summary>{lang 'Prepare for a review on your site'}</summary>
        <p>{lang 'Pick one question. Use totals only and keep member details private.'}</p>
        <ul>
            <li><a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}">{lang 'What still needs attention before I invite members?'}</a></li>
            <li><a href="{{ $design->url(PH7_ADMIN_MOD, 'main', 'stat') }}#site-statistics-title">{lang 'How many people joined in the last seven days?'}</a></li>
            {if $is_payment_enabled}
                <li><a href="{{ $design->url('payment', 'admin', 'membershiplist') }}#membership-expiries">{lang 'Which memberships expire in the next seven days?'}</a></li>
            {/if}
        </ul>
    </details>

    <details class="s_tMarg">
        <summary>{lang 'Browse extensions or contribute with PayPal'}</summary>
        {manual_include 'support_actions.inc.tpl'}
    </details>
</div>
