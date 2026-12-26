<table class="center">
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

<div class="s_tMarg center">
    <hr />
    <p>
        <a class="btn btn-default btn-sm"  href="{{ $design->url('payment', 'admin', 'addmembership') }}">
            {lang 'Add new Membership'}
        </a>
    </p>
</div>

<section class="panel panel-default">
    <div class="panel-heading">
        <h3 class="panel-title">{lang 'Live PayPal checkouts started in the last %0% days', $checkout_days}</h3>
    </div>
    <div class="panel-body">
        <p>
            <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}">{lang 'Last 7 days'}</a> ·
            <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}?days=30">{lang 'Last 30 days'}</a>
        </p>
        {if !$checkout_available}
            <p>{lang 'Checkout history is unavailable. Check the database upgrade status.'}</p>
        {elseif empty($checkout_activity)}
            <p>{lang 'No live PayPal checkouts recorded for this period.'}</p>
        {else}
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">{lang 'Currency'}</th>
                            <th scope="col">{lang 'Started'}</th>
                            <th scope="col">{lang 'Confirmed'}</th>
                            <th scope="col">{lang 'Pending'}</th>
                            <th scope="col">{lang 'Gross confirmed amount'}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {each $row in $checkout_activity}
                            <tr>
                                <th scope="row">{% escape($row->currency) %}</th>
                                <td>{% (int)$row->attempts %}</td>
                                <td>{% (int)$row->confirmed %}</td>
                                <td>{% (int)$row->pending %}</td>
                                <td>{% escape((string)$row->gross) %}</td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
            <p>{lang 'One member can start several checkouts. Pending includes visits that never reached PayPal. Gross amounts exclude adjustments for refunds and fees.'}</p>
            <p>{lang 'If a payment appears in PayPal but access is missing, compare the transaction with your records and check notification delivery before asking anyone to pay again.'}</p>
        {/if}
    </div>
</section>
