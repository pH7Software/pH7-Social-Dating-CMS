<div id="membership-plans" class="table-responsive" role="region" aria-label="{lang 'Memberships List'}" tabindex="0">
    <table class="table table-striped">
        <tr>
            <th>{lang 'Group ID#'}</th>
            <th>{lang 'Name'}</th>
            <th>{lang 'Price (%0%)', $config->values['module.setting']['currency_code']}</th>
            <th>{lang 'Expiration'}</th>
            <th>{lang 'Active'}</th>
            <th>{lang 'Action'}</th>
        </tr>

        {each $membership in $memberships}
            <tr>
                <td>{% $membership->groupId %}</td>
                <td>{% escape($membership->name) %}</td>
                <td>{% $membership->price %}</td>
                <td>
                    {if $membership->expirationDays == 0}
                        {lang 'Never'}
                    {else}
                        {% $membership->expirationDays %}
                    {/if}
                </td>
                <td>{if $membership->enable == 1} <span class="green1">{lang 'Enable'}</span> {else} <span class="red">{lang 'Disable'}</span> {/if}</td>
                <td>
                    <a href="{{ $design->url('payment', 'admin', 'editmembership', $membership->groupId) }}">{lang 'Edit'}</a> |
                    {if !GroupId::undeletable($membership->groupId)}
                        {{ $design->popupLinkConfirm(t('Delete (Irreversible!)'), 'payment', 'admin', 'deletemembership', $membership->groupId) }}
                    {else}
                        <span class="gray">{lang 'Not deletable'}</span>
                    {/if}
                </td>
            </tr>
        {/each}
    </table>
</div>

<div class="s_tMarg">
    <hr />
    <p class="text-center">
        <a class="btn btn-default btn-sm"  href="{{ $design->url('payment', 'admin', 'addmembership') }}">
            {lang 'Add new Membership'}
        </a>
    </p>
    <section id="membership-expiries" class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">{lang 'Memberships expiring in the next 7 days'}</h3>
        </div>
        <div class="panel-body">
            {if empty($upcoming_expiries)}
                <p>{lang 'No upcoming expiries for active members.'}</p>
            {else}
                <ul class="list-unstyled">
                    {each $plan in $upcoming_expiries}
                        <li>
                            {% escape($plan->name) %}: <strong>{% (int)$plan->total %}</strong>
                            {if $checkout_available}
                                <small>{lang 'With a matching live PayPal payment: %0%', (int)$plan->matched}</small>
                            {/if}
                            <a aria-label="{lang 'Review accounts for %0%', escape($plan->name)}"
                               href="{{ $design->url('payment', 'admin', 'membershiplist') }}?expiry_plan={% (int)$plan->groupId %}#expiry-review">
                                {lang 'Review accounts'}
                            </a>
                        </li>
                    {/each}
                </ul>
                {if $checkout_available}
                    <p>{lang 'A match means the account, plan and start time agree with a confirmed payment. Check for refunds and renewals before following up.'}</p>
                {else}
                    <p>{lang 'These counts include manual assignments. Check renewals and cancellations before contacting members.'}</p>
                {/if}
                {if !empty($expiry_plan)}
                    <div id="expiry-review">
                        <h4>{lang 'Expiring accounts on %0%', escape($expiry_plan->name)}</h4>
                        {if empty($expiring_members)}
                            <p>{lang 'No accounts to review on this page.'}</p>
                        {else}
                            <ul class="list-group">
                                {each $account in $expiring_members}
                                    <li class="list-group-item">
                                        <strong>{% escape($account->username) %} (#{% (int)$account->profileId %})</strong>
                                        <div>{lang 'Access ends at %0% (site time)', escape($account->ends_at)}</div>
                                        {if $checkout_available}
                                            <small>{if $account->matched}{lang 'Matching live PayPal payment'}{else}{lang 'No matching live PayPal payment'}{/if}</small>
                                        {/if}
                                    </li>
                                {/each}
                            </ul>
                        {/if}
                        {if $total_pages > 1}
                            {{ $design->pagination($total_pages, $current_page) }}
                        {/if}
                        <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}#membership-expiries">{lang 'Back to expiry totals'}</a>
                    </div>
                {/if}
            {/if}
        </div>
    </section>
</div>

<section id="checkout-activity" class="panel panel-default">
    <div class="panel-heading">
        <h3 class="panel-title">
            {if $checkout_days}
                {lang 'Live PayPal checkouts started in the last %0% days', $checkout_days}
            {else}
                {lang 'Live PayPal payments in the last two full months'}
            {/if}
        </h3>
    </div>
    <div class="panel-body">
        <div class="list-group">
            <a class="list-group-item{if $checkout_days == 7} active{/if}"
               href="{{ $design->url('payment', 'admin', 'membershiplist') }}#checkout-activity"
               {if $checkout_days == 7}aria-current="page"{/if}>
                {lang 'Last 7 days'}
            </a>
            <a class="list-group-item{if $checkout_days == 30} active{/if}"
               href="{{ $design->url('payment', 'admin', 'membershiplist') }}?days=30#checkout-activity"
               {if $checkout_days == 30}aria-current="page"{/if}>
                {lang 'Last 30 days and first-week payments'}
            </a>
            <a class="list-group-item{if !$checkout_days} active{/if}"
               href="{{ $design->url('payment', 'admin', 'membershiplist') }}?period=months#checkout-activity"
               {if !$checkout_days}aria-current="page"{/if}>
                {lang 'Compare two full months'}
            </a>
        </div>
        {if !$checkout_available}
            <p>{lang 'Checkout history is unavailable. Check the database upgrade status.'}</p>
        {elseif !$checkout_days}
            <p>{lang 'Live PayPal payments confirmed in %0% and %1%, before refunds and fees.', escape($checkout_months['earlier']), escape($checkout_months['later'])}</p>
            {if empty($checkout_months['rows'])}
                <p>{lang 'No confirmed payments on file for either month.'}</p>
            {else}
                {each $row in $checkout_months['rows']}
                    <h4>{% escape($row->currency) %}</h4>
                    <div class="row">
                        <div class="col-sm-6">
                            <strong>{% escape($checkout_months['earlier']) %}</strong>
                            <p>{lang 'Gross: %0%', escape((string)$row->earlier_gross)}<br />
                                {lang 'Paying members: %0%', (int)$row->earlier_payers}<br />
                                {lang 'First-time payers: %0%', (int)$row->earlier_first_payers}</p>
                        </div>
                        <div class="col-sm-6">
                            <strong>{% escape($checkout_months['later']) %}</strong>
                            <p>{lang 'Gross: %0%', escape((string)$row->later_gross)}<br />
                                {lang 'Paying members: %0%', (int)$row->later_payers}<br />
                                {lang 'First-time payers: %0%', (int)$row->later_first_payers}</p>
                        </div>
                    </div>
                    {if $row->earlier_payers > 0}
                        <p><strong>{lang '%0% of %1% members who paid in %2% paid again in %3%.', (int)$row->both_payers, (int)$row->earlier_payers, escape($checkout_months['earlier']), escape($checkout_months['later'])}</strong>
                            {lang 'They paid %0% of the second month’s %1% total.', escape((string)$row->repeat_gross), escape((string)$row->later_gross)}
                        </p>
                    {else}
                        <p>{lang 'Nobody paid in this currency in the earlier month. There is no group to compare.'}</p>
                    {/if}
                {/each}
                <p>{lang 'First-time payers made their first recorded live PayPal payment that month. A member who paid in multiple currencies that month appears in each. Do not add the counts across currencies.'}</p>
                <p>{lang 'A member can pay twice for a plan change or skip a month on a longer plan. Compare plan lengths before following up.'}</p>
                <a href="#membership-plans">{lang 'Review plan lengths'}</a>
            {/if}
        {elseif empty($checkout_activity)}
            <p>{lang 'No live PayPal checkouts recorded for this period.'}</p>
        {else}
            {each $row in $checkout_activity}
                <h4>
                    {% escape($row->currency) %} {% escape((string)$row->gross) %}
                    <small>{lang 'Gross before refunds and fees'}</small>
                </h4>
                <dl class="row">
                    <div class="col-xs-6 col-sm-3">
                        <dt>{lang 'Checkouts started'}</dt>
                        <dd>{% (int)$row->attempts %} <small>({lang 'pending: %0%', (int)$row->pending})</small></dd>
                    </div>
                    <div class="col-xs-6 col-sm-3">
                        <dt>{lang 'Confirmed'}</dt>
                        <dd>{% (int)$row->confirmed %}</dd>
                    </div>
                    <div class="col-xs-6 col-sm-3">
                        <dt>{lang 'Paying members'}</dt>
                        <dd>{% (int)$row->payers %}</dd>
                    </div>
                    <div class="col-xs-6 col-sm-3">
                        <dt>{lang 'Returning members'}</dt>
                        <dd>{% (int)$row->returning_payers %}</dd>
                    </div>
                </dl>
            {/each}
            <p>{lang 'Paying members count once per currency. Returning members also paid through PayPal before this period, in any currency. A repeat payment may be a plan change.'}</p>
            <p>{lang 'Pending includes visits that never reached PayPal.'}</p>
            <p>{lang 'If a payment appears in PayPal but access is missing, compare the transaction with your records and check notification delivery before asking anyone to pay again.'}</p>
            <p>
                <a href="https://ph7builder.com/tools/operator-review/#access" target="_blank" rel="noopener noreferrer">{lang 'Check missing access with the free pH7Builder checklist'}</a>
                {lang 'Use totals only. Keep member and payment details on your site.'}
            </p>
        {/if}
    </div>
</section>

{if $checkout_available && $checkout_days == 30}
    <section id="first-week-payments" class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">{lang 'How many new members paid in their first week?'}</h3>
        </div>
        <div class="panel-body">
            <p>{lang 'Compare two weeks of signups. We leave out the most recent week to give everyone seven days to pay.'}</p>
            <div class="row">
                {each $week in $signup_weeks}
                    <div class="col-sm-6">
                        <h4>{lang 'Week starting %0%', escape($week->week_start)}</h4>
                        {if $week->signups}
                            <p><strong>{% number_format(100 * $week->payers / $week->signups, 1) %}%</strong>
                                {lang '%0% of %1% new accounts paid through PayPal', (int)$week->payers, (int)$week->signups}
                            </p>
                        {else}
                            <p>{lang 'No signups on file.'}</p>
                        {/if}
                    </div>
                {/each}
            </div>
            {{ $earlier = $signup_weeks[0] }}
            {{ $later = $signup_weeks[1] }}
            {if !$later->signups}
                <p>
                    {lang 'If you expected signups, test registration in a private browser window.'}
                    <a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}#launch-manual-title">{lang 'Check the public signup link'}</a>
                </p>
            {elseif !$earlier->signups}
                <p>{lang 'Only one week had signups. There is no second rate to compare.'}</p>
            {else}
                {{ $target = (int)ceil($earlier->payers * $later->signups / $earlier->signups) }}
                {if $later->payers < $target}
                    <p><strong>{lang 'To reach the earlier rate, the later group needed at least %0% of %1% to pay.', $target, (int)$later->signups}</strong></p>
                {elseif !$later->payers}
                    <p>{lang 'No one paid in either group. Check whether new members see a paid plan.'}</p>
                {elseif $later->signups < $earlier->signups}
                    <p>{lang 'Fewer members signed up, but the share who paid held steady or rose. Compare where signups came from.'}</p>
                {/if}
                {if $later->payers < $target || !$later->payers}
                    <p>{lang 'Test checkout in sandbox mode on a staging site before changing prices.'}</p>
                {/if}
            {/if}
            <p>{lang 'We count each account still on file once. Only live PayPal payments confirmed in the first week qualify.'}</p>
        </div>
    </section>
{/if}
