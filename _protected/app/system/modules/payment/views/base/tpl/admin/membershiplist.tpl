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
                <ul class="list-inline">
                    {each $plan in $upcoming_expiries}
                        <li>{% escape($plan->name) %}: <strong>{% (int)$plan->total %}</strong></li>
                    {/each}
                </ul>
                <p>{lang 'These counts include manual assignments. Check renewals and cancellations before contacting members.'}</p>
            {/if}
        </div>
    </section>
</div>
