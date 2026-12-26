<div class="table-responsive" role="region" aria-label="{lang 'Memberships List'}" tabindex="0">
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

<div class="s_tMarg center">
    <hr />
    <p>
        <a class="btn btn-default btn-sm"  href="{{ $design->url('payment', 'admin', 'addmembership') }}">
            {lang 'Add new Membership'}
        </a>
    </p>
</div>

<section id="checkout-activity" class="panel panel-default">
    <div class="panel-heading">
        <h3 class="panel-title">{lang 'Live PayPal checkouts started in the last %0% days', $checkout_days}</h3>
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
        </div>
        {if !$checkout_available}
            <p>{lang 'Checkout history is unavailable. Check the database upgrade status.'}</p>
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
        {/if}
    </div>
</section>

{if $checkout_available && $checkout_days == 30}
    <section id="first-week-payments" class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">{lang 'How many new members paid in their first week?'}</h3>
        </div>
        <div class="panel-body">
            {if empty($signup_weeks)}
                <p>{lang 'Neither week has any signups to compare.'}</p>
            {else}
                <p>{lang 'Compare two weeks of signups. We leave out the most recent week to give everyone seven days to pay.'}</p>
                <div class="row">
                    {each $week in $signup_weeks}
                        <div class="col-sm-6">
                            <h4>{lang 'Week starting %0%', escape($week->week_start)}</h4>
                            <p><strong>{% number_format(100 * $week->payers / $week->signups, 1) %}%</strong>
                                {lang '%0% of %1% new accounts paid through PayPal', (int)$week->payers, (int)$week->signups}
                            </p>
                        </div>
                    {/each}
                </div>
                {if count($signup_weeks) == 1}
                    <p>{lang 'Only one week had signups. There is no second rate to compare.'}</p>
                {/if}
                <p>{lang 'We count each account still on file once. Only live PayPal payments confirmed in the first week qualify.'}</p>
                <p>{lang 'If the rate drops, check which plans new members can buy. Test the checkout in sandbox mode on a staging site.'}</p>
            {/if}
        </div>
    </section>
{/if}
