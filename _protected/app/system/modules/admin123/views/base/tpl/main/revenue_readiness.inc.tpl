<div class="panel panel-default s_bMarg">
    <div class="panel-heading bold">{lang 'Paid membership readiness (optional)'}</div>
    <div class="panel-body">
        {if !$payment_readiness}
            <p class="info_msg">{lang 'Payment setup could not be checked. Review the payment configuration and database connection.'}</p>
        {elseif !$payment_readiness['payment_module']}
            <a href="{{ $design->url(PH7_ADMIN_MOD, 'module', 'disable') }}">
                {lang 'Enable the payment module'}
            </a>
        {else}
            {if $payment_readiness['mode_notice']}
                <p class="alert {if $payment_readiness['payment_gateway']}alert-info{else}alert-warning{/if}">{% escape($payment_readiness['mode_notice']) %}</p>
            {/if}
            {if $payment_readiness['signup_notice']}
                <p class="alert alert-warning">
                    {% escape($payment_readiness['signup_notice']) %}
                    <a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=registration">{lang 'Default Membership Group'}</a>
                </p>
            {/if}
            <p>
                {lang '%0% of %1% payment settings are in place.', $payment_readiness['ready_count'], $payment_readiness['total_count']}
            </p>

            <div
                class="progress"
                role="progressbar"
                aria-label="{lang 'Paid membership readiness'}"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{% $payment_readiness['percentage'] %}"
            >
                <div
                    class="progress-bar"
                    style="width: {% $payment_readiness['percentage'] %}%"
                >
                    {% $payment_readiness['percentage'] %}%
                </div>
            </div>

            <ul class="list-group">
                <li class="list-group-item">
                    <span class="label label-success">{lang 'Ready'}</span>
                    {lang 'Payment module'}
                </li>
                <li class="list-group-item">
                    {if $payment_readiness['paid_membership']}
                        <span class="label label-success">{lang 'Ready'}</span>
                        {lang 'Paid membership'}
                    {else}
                        <span class="label label-warning">{lang 'Needs attention'}</span>
                        <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}">
                            {lang 'Enable at least one paid membership'}
                        </a>
                    {/if}
                </li>
                <li class="list-group-item">
                    {if $payment_readiness['payment_gateway']}
                        <span class="label label-success">{lang 'Ready'}</span>
                        {lang 'Payment gateway'}
                    {else}
                        <span class="label label-warning">{lang 'Needs attention'}</span>
                        <a href="{{ $design->url('payment', 'admin', 'config') }}">
                            {lang 'Check the gateway and its payment mode'}
                        </a>
                    {/if}
                </li>
            </ul>
            {if $payment_readiness['paid_membership']}
                <p>
                    <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}#membership-expiries">
                        {lang 'Review upcoming expiries by plan'}
                    </a>
                    {lang 'Check confirmed payments and automatic renewals before contacting anyone.'}
                </p>
            {/if}
            {if $payment_readiness['show_signup_report']}
                <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}?days=30#first-week-payments">
                    {lang 'Compare first-week PayPal payments from new members'}
                </a>
            {/if}
        {/if}
    </div>
</div>
