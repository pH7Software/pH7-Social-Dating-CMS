<section class="site-statistics panel panel-default" aria-labelledby="site-statistics-title">
    <div class="panel-heading">
        <h2 id="site-statistics-title">{lang 'Member registrations'}</h2>
        <p>{lang 'Last seven days, including today. Site time: %0%.', $report_time}</p>
    </div>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th scope="col">{lang 'Date'}</th>
                    <th scope="col">{lang 'All members'}</th>
                    <th scope="col">{lang 'Women'}</th>
                    <th scope="col">{lang 'Men'}</th>
                    <th scope="col">{lang 'Couples'}</th>
                </tr>
            </thead>
            <tbody>
                {each $aDay in $daily_registrations}
                    <tr>
                        <th scope="row"><time datetime="{% $aDay['date'] %}">{% $aDay['date'] %}</time></th>
                        <td class="registration-volume">
                            <meter aria-hidden="true" min="0" max="{registration_peak}" value="{% $aDay['all'] %}"></meter>
                            <strong>{% $aDay['all'] %}</strong>
                        </td>
                        <td>{% $aDay['female'] %}</td>
                        <td>{% $aDay['male'] %}</td>
                        <td>{% $aDay['couple'] %}</td>
                    </tr>
                {/each}
            </tbody>
            <tbody class="registration-weeks">
                <tr><th colspan="5" scope="rowgroup">{lang 'Seven-day totals excluding today'}</th></tr>
                {each $aWeek in $registration_weeks}
                    <tr>
                        <th scope="row">{lang '%0% to %1%', $aWeek['start'], $aWeek['end']}</th>
                        <td>{% $aWeek['all'] %}</td>
                        <td>{% $aWeek['female'] %}</td>
                        <td>{% $aWeek['male'] %}</td>
                        <td>{% $aWeek['couple'] %}</td>
                    </tr>
                {/each}
            </tbody>
            {if $undated_members['all']}
                <tfoot>
                    <tr>
                        <th scope="row">{lang 'No signup date (included in all time)'}</th>
                        {each $iCount in $undated_members}
                            <td>{% $iCount %}</td>
                        {/each}
                    </tr>
                </tfoot>
            {/if}
        </table>
    </div>

    {if $signup_activity['all']}
        <div class="panel-body" id="signup-activity">
            <h3>{lang 'Activity after signup'}</h3>
            <p>{lang 'Accounts created from %0% to %1%', $signup_activity['start'], $signup_activity['end']}<br />
                {lang 'Activity since %0%', $signup_activity['since']} ·
                <strong>{lang '%0% of %1%', $signup_activity['recent'], $signup_activity['all']}</strong>
            </p>
            <p>{lang 'An open tab can count as activity.'}</p>
            {if $first_week_mail}
                <h4>{lang 'Did new members hear back in their first seven days?'}</h4>
                <p id="first-week-mail">
                    {lang '%0% of %1% new accounts sent a message.', $first_week_mail['sent'], $signup_activity['all']}
                    {if $first_week_mail['sent']}
                        {lang 'Of those senders, %0% heard back from someone they contacted.', $first_week_mail['answered']}
                    {/if}
                </p>
                <p>{lang 'We count a later message from the same person within those seven days. It can be about another topic. Deleted messages can lower both counts.'}</p>
                {if !$first_week_mail['sent']}
                    <p>{lang 'Check whether a test member on the starting plan can find someone and send a message.'}</p>
                {elseif $first_week_mail['answered'] < $first_week_mail['sent']}
                    <p>{lang 'Use two test accounts to check the inbox and send a reply.'}</p>
                {/if}
            {elseif $show_member_mail}
                <a href="{{ $design->url(PH7_ADMIN_MOD, 'main', 'stat') }}#signup-activity">{lang 'Check first-week messages and replies'}</a>
            {/if}
        </div>
    {/if}

    {if $pending_activations}
        <div class="panel-body" id="pending-activations">
            <h3>{lang 'Pending account activation'}</h3>
            {each $aPendingWeek in $pending_activations}
                <div class="activation-week">
                    <p class="s_bMarg">{lang 'Members who joined from %0% to %1% and still need activation. Banned accounts are excluded.', $aPendingWeek['start'], $aPendingWeek['end']}</p>
                    {if !empty($aPendingWeek['email'])}
                        <p class="s_bMarg">
                            <strong>{lang 'Awaiting email confirmation: %0%', $aPendingWeek['email']}</strong><br />
                            {lang 'Create a test account and check your inbox and spam folder.'}
                            <a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=email">{lang 'Email settings'}</a>
                        </p>
                    {/if}
                    {if !empty($aPendingWeek['manual'])}
                        <p class="s_bMarg">
                            <strong>{lang 'Awaiting admin approval: %0%', $aPendingWeek['manual']}</strong><br />
                            <a href="{{ $design->url(PH7_ADMIN_MOD, 'user', 'browse') }}?approval_week={% $aPendingWeek['start'] %}">{lang 'Review members'}</a>
                        </p>
                    {/if}
                    {if !empty($aPendingWeek['sms'])}
                        <p class="s_bMarg">
                            <strong>{lang 'Awaiting SMS verification: %0%', $aPendingWeek['sms']}</strong><br />
                            {lang 'Check whether a test phone receives the verification code.'}
                        </p>
                    {/if}
                </div>
            {/each}
        </div>
    {/if}

    <div class="panel-body">
        <h3>{lang 'Site statistics'}</h3>
        <p>{lang 'Weeks start on Monday. Each column runs from the start of that calendar period to now.'}</p>
        <p>{lang 'Registrations count existing accounts. Latest activity counts accounts by their most recent visit, once per period. Deleted accounts and individual login events are not tracked here.'}</p>
        <p>{lang 'Records without a registration or creation date appear only in the all-time totals.'}</p>
    </div>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th scope="col">{lang 'Quick Stats'}</th>
                    <th scope="col">{lang 'Today'}</th>
                    <th scope="col">{lang 'This week'}</th>
                    <th scope="col">{lang 'This month'}</th>
                    <th scope="col">{lang 'This year'}</th>
                    <th scope="col">{lang 'All time'}</th>
                </tr>
            </thead>
            {each $aGroup in $report_groups}
                <tbody>
                    <tr><th colspan="6" scope="rowgroup">{% escape($aGroup['title']) %}</th></tr>
                    {each $aRow in $aGroup['rows']}
                        <tr class="{if $aRow['summary']}report-total{/if}">
                            <th scope="row">{% escape($aRow['label']) %}</th>
                            {each $iCount in $aRow['counts']}
                                <td>{% $iCount %}</td>
                            {/each}
                        </tr>
                    {/each}
                </tbody>
            {/each}
        </table>
    </div>
</section>
