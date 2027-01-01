<div class="owner-tools col-lg-10 offset-lg-1">
    <h1>{lang 'Tools and support for site owners'}</h1>
    <p>{lang 'Start with the free checks below. Add a module only when you know which task it will help you with.'}</p>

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

    <section id="site-review" class="panel panel-default" aria-labelledby="site-review-heading">
        <div class="panel-body">
            <h2 id="site-review-heading">{lang 'Check your site'}</h2>
            <p>{lang 'Pick one check today. Record the total and compare it next week after making one change.'}</p>
            <ul>
                <li><a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}">{lang 'What still needs attention before I invite members?'}</a></li>
                <li><a href="{{ $design->url(PH7_ADMIN_MOD, 'main', 'stat') }}#site-statistics-title">{lang 'How many people joined in the last seven days?'}</a></li>
                {if $is_payment_enabled}
                    <li><a href="{{ $design->url('payment', 'admin', 'membershiplist') }}#membership-expiries">{lang 'Which memberships expire in the next seven days?'}</a></li>
                {/if}
            </ul>
        </div>
    </section>

    <details id="contribution" class="s_tMarg">
        <summary class="fw-semibold">{lang 'Make a voluntary contribution'}</summary>
        {manual_include 'donation_form.inc.tpl'}
    </details>
</div>
