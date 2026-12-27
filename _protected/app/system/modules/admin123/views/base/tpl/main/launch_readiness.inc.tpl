<section class="launch-readiness panel panel-default" aria-labelledby="launch-readiness-heading">
    <div class="panel-heading">
        <h2 id="launch-readiness-heading">
            <a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}">{lang 'Launch readiness'}</a>
            {if $launch_needs_attention}
                <span class="label label-danger">{lang 'Server checks need attention'}</span>
            {elseif !$cron_runs_to_review && !$email_needs_review}
                <span class="label label-success">{lang 'Server checks passed'}</span>
            {/if}
        </h2>
    </div>

    <div class="panel-body center">
        <p>{lang 'Resolve these essential technical checks before inviting members or accepting payments.'}</p>

        <progress aria-labelledby="launch-readiness-progress" value="{launch_readiness_completed}" max="{launch_readiness_total}">
            {launch_readiness_completed}/{launch_readiness_total}
        </progress>
        <p id="launch-readiness-progress" class="bold">
            {lang '%0% of %1% setup checks complete.', $launch_readiness_completed, $launch_readiness_total}
        </p>

        <ul class="launch-readiness-list">
            {each $aCheck in $launch_readiness_checks}
                <li class="alert {if $aCheck['is_complete']}alert-success{else}alert-warning{/if}">
                    <strong>
                        {if $aCheck['is_complete']}{lang 'Ready'}{else}{lang 'Action needed'}{/if}:
                    </strong>
                    {% escape($aCheck['label']) %}
                    {if !$aCheck['is_complete']}
                        <a href="{% $str->escapeAttribute($aCheck['action_url']) %}">
                            {% escape($aCheck['action_label']) %}
                        </a>
                    {/if}
                </li>
            {/each}
        </ul>

        {if $cron_runs_to_review}
            <p class="alert alert-warning">
                <strong>{lang 'Review scheduled jobs'}</strong><br />
                {lang 'Check the latest run for %0%.', escape($cron_runs_to_review)}
                <a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}">{lang 'Check start and finish records'}</a>
            </p>
        {/if}

        {if $email_needs_review}
            <p class="alert alert-warning">
                <strong>{lang 'Email transport'}</strong><br />
                {lang 'Check your mail configuration before members try to register or reset a password.'}<br />
                <a class="alert-link" href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}">{lang 'Check email setup'}</a>
            </p>
        {/if}

        <p>
            {lang 'These checks describe configured settings and cannot verify public access or operational readiness.'}
            {lang 'Email delivery, payments, backups, moderation, accessibility, and legal requirements need separate review.'}
            <a href="{% $str->escapeAttribute($launch_checklist_url) %}" target="_blank" rel="noopener">
                {lang 'Complete the full launch checklist'}
            </a>.
        </p>
    </div>
</section>
