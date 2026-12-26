<section id="membership-expiries">
    <h3>{lang 'Memberships expiring in the next 7 days'}</h3>
    {if empty($upcoming_expiries)}
        <p>{lang 'No upcoming expiries for active members.'}</p>
    {else}
        <ul>
            {each $plan in $upcoming_expiries}
                <li>{% escape($plan->name) %}: <strong>{% (int)$plan->total %}</strong></li>
            {/each}
        </ul>
        <p>{lang 'These counts include manual assignments. Check renewals and cancellations before contacting members.'}</p>
    {/if}
</section>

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
